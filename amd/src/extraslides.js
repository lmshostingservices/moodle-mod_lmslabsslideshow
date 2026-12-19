// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Video and poster slides on the activity settings form: add, edit and delete.
 *
 * @module     mod_lmslabsslideshow/extraslides
 * @copyright  2025 National Corporate Training Pty Ltd (https://nct.net.au/) <believe@nct.net.au>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';
import {getString, getStrings} from 'core/str';

const COMPONENT = 'mod_lmslabsslideshow';
const MAX_POSTER_BYTES = 10 * 1024 * 1024;
const PRESET_MINWATCH = ['0', '-1', '30', '60', '120', '300'];

/** @type {Number} Course module id. */
let cmid = 0;
/** @type {Number} Extra slide being edited, 0 when adding. */
let editingId = 0;

const byId = (id) => document.getElementById(id);

/**
 * Save or delete through the plugin's web services.
 *
 * @param {String} methodname Web service function
 * @param {Object} args Arguments
 * @returns {Promise}
 */
const call = (methodname, args) => Ajax.call([{methodname: methodname, args: args}])[0];

/**
 * Show a status message under a panel.
 *
 * @param {String} type video or poster
 * @param {String} message Text
 * @param {Boolean} isError Whether it is an error
 */
const setStatus = (type, message, isError) => {
    const el = byId('ss-' + type + '-status');
    if (!el) {
        return;
    }
    const box = document.createElement('div');
    box.className = 'alert mt-2 mb-0 py-2 ' + (isError ? 'alert-danger' : 'alert-success');
    box.textContent = message;
    el.replaceChildren(box);
};

/**
 * Show a status message from a language string.
 *
 * @param {String} type video or poster
 * @param {String} key String name
 * @param {Boolean} isError Whether it is an error
 */
const setStatusString = async(type, key, isError) => {
    setStatus(type, await getString(key, COMPONENT), isError);
};

/**
 * Show the URL label and example to match the video source.
 */
const updateVideoSourceUI = () => {
    const src = byId('ss-video-source').value === 'youtube' ? 'youtube' : 'url';
    const lbl = byId('ss-video-url-label');
    const inp = byId('ss-video-url');
    lbl.textContent = lbl.dataset[src];
    inp.placeholder = inp.dataset[src];
};

/**
 * Show the seconds box only for a custom watch time.
 */
const updateMinwatchUI = () => {
    byId('ss-video-minwatch-custom').classList.toggle('d-none', byId('ss-video-minwatch').value !== 'custom');
};

/**
 * Switch a panel between add and edit wording.
 *
 * @param {String} type video or poster
 * @param {Boolean} editing Whether a slide is being edited
 */
const setPanelMode = (type, editing) => {
    const panel = byId('ss-add-' + type + '-panel');
    const mode = editing ? 'edit' : 'add';
    const title = panel.querySelector('.ss-panel-title');
    const btn = panel.querySelector('.ss-save-btn');
    title.textContent = title.dataset[mode];
    btn.textContent = btn.dataset[mode];
    panel.querySelector('.ss-position-row').classList.toggle('d-none', editing);
};

/**
 * Open one panel and close the other.
 *
 * @param {String} type video or poster
 */
const showPanel = (type) => {
    ['video', 'poster'].forEach((t) => byId('ss-add-' + t + '-panel').classList.toggle('d-none', t !== type));
};

/**
 * Close a panel and leave edit mode.
 *
 * @param {String} type video or poster
 */
const hidePanel = (type) => {
    byId('ss-add-' + type + '-panel').classList.add('d-none');
    if (editingId) {
        editingId = 0;
        setPanelMode(type, false);
    }
};

/**
 * Open a panel filled in with an existing slide.
 *
 * @param {HTMLElement} btn The Edit button, carrying the slide's data
 */
const editSlide = (btn) => {
    const type = btn.dataset.type === 'poster' ? 'poster' : 'video';
    editingId = parseInt(btn.dataset.id, 10);
    showPanel(type);
    setPanelMode(type, true);
    if (type === 'video') {
        byId('ss-video-source').value = btn.dataset.src || 'youtube';
        updateVideoSourceUI();
        byId('ss-video-url').value = btn.dataset.url || '';
        byId('ss-video-title').value = btn.dataset.title || '';
        const mw = parseInt(btn.dataset.mw || '0', 10);
        const select = byId('ss-video-minwatch');
        if (PRESET_MINWATCH.indexOf(String(mw)) !== -1) {
            select.value = String(mw);
        } else if (mw > 0) {
            select.value = 'custom';
            byId('ss-video-minwatch-custom').value = mw;
        } else {
            select.value = '0';
        }
        updateMinwatchUI();
    } else {
        byId('ss-poster-title').value = btn.dataset.title || '';
    }
};

/**
 * Read a file as base64, without the data URL prefix.
 *
 * @param {File} file The file
 * @returns {Promise<String>}
 */
const readBase64 = (file) => new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onload = () => resolve(String(reader.result).split(',')[1]);
    reader.onerror = reject;
    reader.readAsDataURL(file);
});

/**
 * Save the slide in a panel, then reload the form to show it.
 *
 * @param {String} type video or poster
 * @param {HTMLButtonElement} btn The save button
 */
const saveSlide = async(type, btn) => {
    const args = {
        cmid: cmid,
        id: editingId,
        slidetype: type,
        title: '',
        videosource: '',
        videourl: '',
        videominwatch: 0,
        position: -1,
        imagebase64: '',
        imagefilename: '',
    };
    if (type === 'video') {
        args.videosource = byId('ss-video-source').value;
        args.videourl = byId('ss-video-url').value.trim();
        args.title = byId('ss-video-title').value.trim();
        const mwv = byId('ss-video-minwatch').value;
        args.videominwatch = mwv === 'custom'
            ? (parseInt(byId('ss-video-minwatch-custom').value, 10) || 0)
            : parseInt(mwv, 10);
        args.position = parseInt(byId('ss-video-position').value, 10);
        if (!args.videourl) {
            await setStatusString(type, 'extraslide_needurl', true);
            return;
        }
    } else {
        const file = byId('ss-poster-file').files[0];
        args.title = byId('ss-poster-title').value.trim();
        args.position = parseInt(byId('ss-poster-position').value, 10);
        if (!file && !editingId) {
            await setStatusString(type, 'extraslide_needimage', true);
            return;
        }
        if (file && file.size > MAX_POSTER_BYTES) {
            await setStatusString(type, 'extraslide_toolarge', true);
            return;
        }
        if (file) {
            args.imagebase64 = await readBase64(file);
            args.imagefilename = file.name;
        }
    }

    btn.disabled = true;
    await setStatusString(type, 'extraslide_saving', false);
    try {
        const result = await call('mod_lmslabsslideshow_save_extra_slide', args);
        if (result.success) {
            await setStatusString(type, 'extraslide_saved', false);
            window.location.reload();
            return;
        }
        setStatus(type, result.message || await getString('error'), true);
    } catch (e) {
        setStatus(type, e.message || await getString('error'), true);
    }
    btn.disabled = false;
};

/**
 * Ask, then delete a video or poster slide.
 *
 * @param {HTMLElement} btn The Delete button
 */
const deleteSlide = async(btn) => {
    const id = parseInt(btn.dataset.id, 10);
    const [title, question, yes, no] = await getStrings([
        {key: 'delete'},
        {key: 'extraslide_delete_confirm', component: COMPONENT},
        {key: 'delete'},
        {key: 'cancel'},
    ]);
    Notification.confirm(title, question, yes, no, async() => {
        try {
            const result = await call('mod_lmslabsslideshow_delete_extra_slide', {cmid: cmid, id: id});
            if (result.success) {
                window.location.reload();
            } else {
                Notification.alert(title, result.message || await getString('error'));
            }
        } catch (e) {
            Notification.exception(e);
        }
    });
};

/**
 * Start the video and poster slides manager.
 */
export const init = () => {
    const manager = byId('ss-extra-manager');
    if (!manager) {
        return;
    }
    cmid = parseInt(manager.dataset.cmid, 10);

    byId('ss-video-source').addEventListener('change', updateVideoSourceUI);
    byId('ss-video-minwatch').addEventListener('change', updateMinwatchUI);
    byId('ss-poster-file').addEventListener('change', (e) => {
        const wrap = byId('ss-poster-preview-wrap');
        const file = e.target.files && e.target.files[0];
        if (!file) {
            wrap.classList.add('d-none');
            return;
        }
        const reader = new FileReader();
        reader.onload = () => {
            const img = document.createElement('img');
            img.className = 'ss-poster-preview-img';
            img.alt = wrap.dataset.alt;
            img.src = reader.result;
            wrap.replaceChildren(img);
            wrap.classList.remove('d-none');
        };
        reader.readAsDataURL(file);
    });

    // One listener for the manager and for the Edit and Delete buttons in the slide order list.
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-action^="ss-"]');
        if (!btn) {
            return;
        }
        const action = btn.dataset.action;
        if (action === 'ss-show-panel') {
            e.preventDefault();
            if (editingId) {
                hidePanel(btn.dataset.type === 'video' ? 'poster' : 'video');
                editingId = 0;
            }
            setPanelMode(btn.dataset.type, false);
            showPanel(btn.dataset.type);
        } else if (action === 'ss-hide-panel') {
            e.preventDefault();
            hidePanel(btn.dataset.type);
        } else if (action === 'ss-save') {
            e.preventDefault();
            saveSlide(btn.dataset.type, btn);
        } else if (action === 'ss-edit') {
            e.preventDefault();
            editSlide(btn);
        } else if (action === 'ss-delete') {
            e.preventDefault();
            deleteSlide(btn);
        }
    });
};
