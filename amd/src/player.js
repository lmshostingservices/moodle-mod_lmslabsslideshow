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
 * Slideshow player: carousel navigation, voiceover playback, video watch rules,
 * and the teacher's voiceover panel.
 *
 * @module     mod_lmslabsslideshow/player
 * @copyright  2025 National Corporate Training Pty Ltd (https://nct.net.au/) <believe@nct.net.au>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import {getString, getStrings} from 'core/str';

const CAROUSEL_ID = 'nct-lmslabsslideshow-carousel';

const PLAY_ICON = '<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">' +
    '<path d="M8 5v14l11-7z"/></svg>';
const PAUSE_ICON = '<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">' +
    '<path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>';
const MIC_PATHS = '<path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/>' +
    '<path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="23"/>' +
    '<line x1="8" y1="23" x2="16" y2="23"/>';
const MIC_ICON = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" ' +
    'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + MIC_PATHS + '</svg>';
const MIC_OFF_ICON = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" ' +
    'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + MIC_PATHS +
    '<line x1="1" y1="1" x2="23" y2="23"/></svg>';

const STRING_KEYS = [
    'vo_generating', 'vo_pending', 'vo_ready', 'vo_error', 'vo_failed', 'vo_retry', 'vo_regenerate',
    'vo_skipped', 'vo_skippedtitle', 'vo_skiptitle', 'vo_reloadhint', 'vo_reloadpage', 'vo_play', 'vo_pause',
];

/** @type {Object<string, string>} Loaded language strings. */
let str = {};

/**
 * Call one of this plugin's web services.
 *
 * @param {String} methodname Web service function name
 * @param {Object} args Arguments
 * @returns {Promise}
 */
const call = (methodname, args) => Ajax.call([{methodname: methodname, args: args}])[0];

/**
 * Enable or disable a navigation button.
 *
 * @param {HTMLElement|null} btn The button
 * @param {Boolean} enabled Whether it can be used
 */
const setBtnState = (btn, enabled) => {
    if (!btn) {
        return;
    }
    if (enabled) {
        btn.classList.add('next-slide-available');
        btn.removeAttribute('disabled');
        btn.removeAttribute('aria-disabled');
    } else {
        btn.classList.remove('next-slide-available');
        btn.setAttribute('disabled', '');
        btn.setAttribute('aria-disabled', 'true');
    }
};

/**
 * Show a status badge in an element.
 *
 * @param {HTMLElement|null} el Where the badge goes
 * @param {String} cls Badge modifier class
 * @param {String} label Badge text
 */
const setBadge = (el, cls, label) => {
    if (!el) {
        return;
    }
    const badge = document.createElement('span');
    badge.className = 'lmslabsslideshow-vo-badge ' + cls;
    badge.textContent = label;
    el.replaceChildren(badge);
};

/**
 * Play a short chime when the last slide is finished.
 */
const playSuccessSound = () => {
    try {
        const AC = window.AudioContext || window.webkitAudioContext;
        if (!AC) {
            return;
        }
        const ctx = new AC();
        [523.25, 659.25, 783.99, 1046.50].forEach((freq, i) => {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.value = freq;
            gain.gain.setValueAtTime(0.15, ctx.currentTime + i * 0.12);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + i * 0.12 + 0.4);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(ctx.currentTime + i * 0.12);
            osc.stop(ctx.currentTime + i * 0.12 + 0.4);
        });
    } catch (e) {
        // Sound is optional: ignore browsers without Web Audio.
    }
};

let celebrationFired = false;

/**
 * Short confetti animation when the last slide is finished.
 */
const launchConfetti = () => {
    if (celebrationFired) {
        return;
    }
    celebrationFired = true;
    const canvas = document.createElement('canvas');
    canvas.className = 'lmslabsslideshow-confetti';
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;
    document.body.appendChild(canvas);
    const ctx2d = canvas.getContext('2d');
    const colors = ['#22c55e', '#3b82f6', '#f59e0b', '#ef4444', '#a855f7', '#ec4899', '#06b6d4'];
    const particles = [];
    for (let p = 0; p < 150; p++) {
        particles.push({
            x: Math.random() * canvas.width,
            y: Math.random() * canvas.height * -1,
            w: Math.random() * 8 + 4,
            h: Math.random() * 6 + 2,
            color: colors[Math.floor(Math.random() * colors.length)],
            vx: (Math.random() - 0.5) * 4,
            vy: Math.random() * 3 + 2,
            rot: Math.random() * 360,
            rotSpeed: (Math.random() - 0.5) * 10,
            opacity: 1
        });
    }
    const startTime = Date.now();
    const animate = () => {
        const elapsed = Date.now() - startTime;
        if (elapsed > 4000) {
            canvas.remove();
            return;
        }
        ctx2d.clearRect(0, 0, canvas.width, canvas.height);
        const fadeStart = 3000;
        particles.forEach((pt) => {
            pt.x += pt.vx;
            pt.y += pt.vy;
            pt.vy += 0.05;
            pt.rot += pt.rotSpeed;
            pt.opacity = elapsed > fadeStart ? 1 - (elapsed - fadeStart) / 1000 : 1;
            if (pt.opacity <= 0) {
                return;
            }
            ctx2d.save();
            ctx2d.translate(pt.x, pt.y);
            ctx2d.rotate(pt.rot * Math.PI / 180);
            ctx2d.globalAlpha = pt.opacity;
            ctx2d.fillStyle = pt.color;
            ctx2d.fillRect(-pt.w / 2, -pt.h / 2, pt.w, pt.h);
            ctx2d.restore();
        });
        window.requestAnimationFrame(animate);
    };
    animate();
};

/**
 * The teacher's voiceover panel above the player.
 *
 * @param {HTMLElement} panel The panel element
 */
const initTeacherPanel = (panel) => {
    const cmid = parseInt(panel.dataset.cmid, 10);
    const q = (selector) => panel.querySelector(selector);
    const slideStatus = (idx) => document.getElementById('lmslabsslideshow-vo-slide-status-' + idx);

    const updateSlideStatus = (idx, status, text) => {
        let cls = 'lmslabsslideshow-vo-badge-pending';
        let label = status === 'generating' ? str.vo_generating : str.vo_pending;
        if (status === 'ready') {
            cls = 'lmslabsslideshow-vo-badge-ready';
            label = str.vo_ready;
        } else if (status === 'error') {
            cls = 'lmslabsslideshow-vo-badge-error';
            label = str.vo_error;
        }
        setBadge(slideStatus(idx), cls, text || label);
    };

    let reloadHintShown = false;
    const showReloadHint = () => {
        const desc = document.getElementById('lmslabsslideshow-vo-panel-desc');
        if (reloadHintShown || !desc) {
            return;
        }
        reloadHintShown = true;
        const hint = document.createElement('div');
        hint.className = 'lmslabsslideshow-vo-reload-hint';
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn btn-sm btn-outline-success';
        btn.textContent = str.vo_reloadhint;
        btn.addEventListener('click', () => window.location.reload());
        hint.appendChild(btn);
        desc.parentNode.insertBefore(hint, desc.nextSibling);
    };

    const generateSlide = async(filename, idx, customtext) => {
        const btn = q('.lmslabsslideshow-vo-slide-gen-btn[data-slide-index="' + idx + '"]');
        if (btn) {
            btn.disabled = true;
            btn.textContent = str.vo_generating;
        }
        updateSlideStatus(idx, 'generating');
        try {
            const d = await call('mod_lmslabsslideshow_generate_voiceover', {
                cmid: cmid,
                filename: filename,
                customtext: (customtext || '').trim(),
            });
            if (d.success) {
                updateSlideStatus(idx, 'ready');
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = str.vo_regenerate;
                }
                if (d.ocrtext) {
                    const ta = q('.lmslabsslideshow-vo-slide-textarea[data-slide-index="' + idx + '"]');
                    if (ta && !ta.value.trim()) {
                        ta.value = d.ocrtext;
                    }
                }
                showReloadHint();
            } else {
                updateSlideStatus(idx, 'error', d.error || str.vo_failed);
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = str.vo_retry;
                }
            }
            return d;
        } catch (err) {
            updateSlideStatus(idx, 'error', str.vo_error);
            if (btn) {
                btn.disabled = false;
                btn.textContent = str.vo_retry;
            }
            return {success: false, error: err.message};
        }
    };

    // Per-slide "skip voiceover" toggles.
    panel.querySelectorAll('.lmslabsslideshow-vo-toggle-btn').forEach((btn) => {
        btn.addEventListener('click', async() => {
            const idx = btn.dataset.slideIndex;
            const newDisabled = btn.dataset.disabled === '1' ? 0 : 1;
            btn.disabled = true;
            let d;
            try {
                d = await call('mod_lmslabsslideshow_toggle_voiceover_disabled', {
                    cmid: cmid,
                    filename: btn.dataset.filename,
                    disabled: newDisabled,
                });
            } catch (e) {
                btn.disabled = false;
                return;
            }
            btn.disabled = false;
            const row = q('.lmslabsslideshow-vo-slide-row[data-slide-index="' + idx + '"]');
            const genBtn = q('.lmslabsslideshow-vo-slide-gen-btn[data-slide-index="' + idx + '"]');
            const ta = q('.lmslabsslideshow-vo-slide-textarea[data-slide-index="' + idx + '"]');
            const off = !!d.disabled;
            btn.dataset.disabled = off ? '1' : '0';
            btn.classList.toggle('is-disabled', off);
            btn.title = off ? str.vo_skippedtitle : str.vo_skiptitle;
            btn.setAttribute('aria-label', btn.title);
            btn.innerHTML = off ? MIC_OFF_ICON : MIC_ICON;
            if (row) {
                row.classList.toggle('vo-disabled', off);
                row.dataset.voDisabled = off ? '1' : '0';
            }
            if (genBtn) {
                genBtn.disabled = off;
            }
            if (ta) {
                ta.disabled = off;
            }
            if (off) {
                setBadge(slideStatus(idx), 'lmslabsslideshow-vo-badge-disabled', str.vo_skipped);
            } else {
                setBadge(slideStatus(idx), 'lmslabsslideshow-vo-badge-pending', str.vo_pending);
            }
        });
    });

    // Per-slide generate buttons.
    panel.querySelectorAll('.lmslabsslideshow-vo-slide-gen-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const idx = btn.dataset.slideIndex;
            const ta = q('.lmslabsslideshow-vo-slide-textarea[data-slide-index="' + idx + '"]');
            generateSlide(btn.dataset.filename, idx, ta ? ta.value : '');
        });
    });

    // Voiceover text: save on blur or with the Save text button.
    panel.querySelectorAll('.lmslabsslideshow-vo-slide-textarea').forEach((ta) => {
        let origVal = ta.value;
        const saveBtn = q('.lmslabsslideshow-vo-save-text-btn[data-slide-index="' + ta.dataset.slideIndex + '"]');
        const save = async() => {
            try {
                await call('mod_lmslabsslideshow_save_slide_text', {
                    cmid: cmid,
                    filename: ta.dataset.filename,
                    customtext: ta.value,
                });
                origVal = ta.value;
                if (saveBtn) {
                    saveBtn.classList.add('d-none');
                }
            } catch (e) {
                // Not saved: the save button stays visible so the teacher can try again.
            }
        };
        ta.addEventListener('input', () => {
            if (saveBtn) {
                saveBtn.classList.toggle('d-none', ta.value === origVal);
            }
        });
        ta.addEventListener('blur', () => {
            if (ta.value !== origVal) {
                save();
            }
        });
        if (saveBtn) {
            saveBtn.addEventListener('click', save);
        }
    });

    // Slide thumbnail hover-to-expand preview.
    panel.querySelectorAll('.lmslabsslideshow-vo-slide-thumb-wrap').forEach((wrap) => {
        const expanded = wrap.querySelector('.lmslabsslideshow-vo-slide-thumb-expanded');
        if (!expanded) {
            return;
        }
        wrap.addEventListener('mouseenter', () => {
            const rect = wrap.getBoundingClientRect();
            let top = rect.top;
            let left = rect.right + 12;
            if (left + 620 > window.innerWidth) {
                left = Math.max(10, rect.left - 620);
            }
            if (top + 460 > window.innerHeight) {
                top = window.innerHeight - 460;
            }
            top = Math.max(10, top);
            expanded.style.top = top + 'px';
            expanded.style.left = left + 'px';
            expanded.style.display = 'block';
        });
        wrap.addEventListener('mouseleave', () => {
            expanded.style.display = 'none';
        });
    });

    // Generate all: one slide at a time from the browser.
    const genAllBtn = document.getElementById('lmslabsslideshow-generate-all-vo-btn');
    if (!genAllBtn) {
        return;
    }
    let finished = false;
    genAllBtn.addEventListener('click', async() => {
        if (finished) {
            window.location.reload();
            return;
        }
        genAllBtn.disabled = true;
        const progressWrap = document.getElementById('lmslabsslideshow-vo-gen-progress');
        const progressBar = document.getElementById('lmslabsslideshow-vo-gen-bar');
        const progressText = document.getElementById('lmslabsslideshow-vo-gen-text');
        if (progressWrap) {
            progressWrap.classList.remove('d-none');
            progressWrap.classList.add('d-flex');
        }
        if (progressBar) {
            progressBar.style.animation = 'none';
            progressBar.style.width = '0%';
        }

        const rows = Array.from(panel.querySelectorAll('.lmslabsslideshow-vo-slide-row'));
        const total = rows.length;
        let generated = 0;
        let errors = 0;
        for (let i = 0; i < total; i++) {
            const row = rows[i];
            const ta = row.querySelector('.lmslabsslideshow-vo-slide-textarea');
            if (progressText) {
                progressText.textContent = await getString('vo_slideprogress', 'mod_lmslabsslideshow',
                    {current: i + 1, total: total});
            }
            if (progressBar) {
                progressBar.style.width = Math.round((i / total) * 100) + '%';
            }
            const d = await generateSlide(row.dataset.filename, row.dataset.slideIndex, ta ? ta.value : '');
            if (d && d.success) {
                generated++;
            } else {
                errors++;
            }
            if (progressBar) {
                progressBar.style.width = Math.round(((i + 1) / total) * 100) + '%';
            }
        }
        if (progressBar) {
            progressBar.style.width = '100%';
        }
        if (progressText) {
            progressText.textContent = await getString('vo_alldone', 'mod_lmslabsslideshow',
                {generated: generated, errors: errors});
        }
        const panelStatus = document.getElementById('lmslabsslideshow-vo-panel-status');
        if (generated > 0) {
            setBadge(panelStatus, 'lmslabsslideshow-vo-badge-ready',
                await getString('vo_readycount', 'mod_lmslabsslideshow', {ready: generated, total: total}));
        } else if (errors > 0) {
            setBadge(panelStatus, 'lmslabsslideshow-vo-badge-error',
                await getString('vo_errorcount', 'mod_lmslabsslideshow', errors));
        }
        genAllBtn.textContent = str.vo_reloadpage;
        genAllBtn.disabled = false;
        finished = true;
    });
};

/**
 * The learner-facing carousel.
 *
 * @param {HTMLElement} el The carousel element
 */
const initCarousel = (el) => {
    const items = Array.from(el.querySelectorAll('.carousel-item'));
    if (!items.length) {
        return;
    }

    const actives = Array.from(el.querySelectorAll('.carousel-item.active'));
    if (actives.length === 0) {
        items[0].classList.add('active');
    } else if (actives.length > 1) {
        actives.slice(1).forEach((n) => n.classList.remove('active'));
    }

    const prevBtn = document.querySelector('[data-action="lmslabsslideshow-prev"]');
    const nextBtn = document.querySelector('[data-action="lmslabsslideshow-next"]');

    const requireVO = el.dataset.requirevoiceover === '1';
    const voiceoverFinished = {};
    const videoWatched = {};
    const ytListeningStarted = {};

    const idx = () => {
        const cur = el.querySelector('.carousel-item.active');
        return cur ? items.indexOf(cur) : -1;
    };

    const updateCounter = (i) => {
        const currentEl = document.querySelector('.lmslabsslideshow-pagination-counter .current-slide');
        if (currentEl && typeof i === 'number') {
            currentEl.textContent = String(i + 1);
        }
    };

    const slideHasVoiceover = (i) => items[i] && items[i].dataset.hasVoiceover === '1';

    const getSlideVideoMinwatch = (slideEl) => {
        if (!slideEl || !slideEl.classList.contains('slide-video')) {
            return 0;
        }
        return parseInt(slideEl.dataset.videominwatch || '0', 10);
    };

    const isNextAllowed = (i) => {
        if (items[i] && getSlideVideoMinwatch(items[i]) !== 0 && !videoWatched[i]) {
            return false;
        }
        if (!requireVO || !slideHasVoiceover(i)) {
            return true;
        }
        return !!voiceoverFinished[i];
    };

    const updateControls = (i) => {
        setBtnState(prevBtn, i > 0);
        setBtnState(nextBtn, i < items.length - 1 && isNextAllowed(i));
    };

    const onVideoWatchComplete = (i) => {
        if (videoWatched[i]) {
            return;
        }
        videoWatched[i] = true;
        const bar = document.getElementById('video-watch-bar-' + i);
        if (bar) {
            bar.classList.add('ss-watch-satisfied');
            setTimeout(() => bar.classList.add('d-none'), 1500);
        }
        if (idx() === i) {
            updateControls(i);
        }
    };

    const activateVideoSlide = (slideEl, i) => {
        if (getSlideVideoMinwatch(slideEl) === 0 || videoWatched[i]) {
            return;
        }
        const bar = document.getElementById('video-watch-bar-' + i);
        if (bar) {
            bar.classList.remove('d-none');
        }
        if (slideEl.dataset.videosource === 'youtube' && !ytListeningStarted[i]) {
            ytListeningStarted[i] = true;
            setTimeout(() => {
                const iframe = document.getElementById('yt-player-' + i);
                if (iframe && iframe.contentWindow) {
                    try {
                        iframe.contentWindow.postMessage('{"event":"listening","id":1}', '*');
                    } catch (ex) {
                        // The player is not ready yet.
                    }
                }
            }, 800);
        }
    };

    const celebrateIfLast = (i, slideEl) => {
        if (i === items.length - 1 && (!slideEl ||
                (slideEl.dataset.hasVoiceover !== '1' && !slideEl.classList.contains('slide-video')))) {
            playSuccessSound();
            launchConfetti();
        }
    };

    const stopOtherAudio = (audio) => {
        document.querySelectorAll('.lmslabsslideshow-audio').forEach((a) => {
            if (a !== audio) {
                a.pause();
                a.currentTime = 0;
                const si = a.closest('.carousel-item');
                const pb = si ? si.querySelector('.lmslabsslideshow-vo-play') : null;
                if (pb) {
                    pb.innerHTML = PLAY_ICON;
                    pb.setAttribute('aria-label', str.vo_play);
                }
            }
        });
    };

    const setPlaying = (playBtn, playing) => {
        playBtn.innerHTML = playing ? PAUSE_ICON : PLAY_ICON;
        playBtn.setAttribute('aria-label', playing ? str.vo_pause : str.vo_play);
    };

    const setupVoiceoverForSlide = (slideItem) => {
        const audio = slideItem.querySelector('.lmslabsslideshow-audio');
        const playBtn = slideItem.querySelector('.lmslabsslideshow-vo-play');
        const progressBar = slideItem.querySelector('.lmslabsslideshow-vo-progress-bar');
        const slideIdx = parseInt(slideItem.dataset.slideIndex, 10);
        if (!audio || !playBtn) {
            return;
        }
        playBtn.addEventListener('click', () => {
            if (audio.paused) {
                stopOtherAudio(audio);
                audio.play().catch(() => {
                    // Playback refused by the browser.
                });
                setPlaying(playBtn, true);
            } else {
                audio.pause();
                setPlaying(playBtn, false);
            }
        });
        audio.addEventListener('timeupdate', () => {
            if (progressBar && audio.duration) {
                progressBar.style.width = ((audio.currentTime / audio.duration) * 100) + '%';
            }
        });
        audio.addEventListener('ended', () => {
            setPlaying(playBtn, false);
            if (progressBar) {
                progressBar.style.width = '100%';
            }
            voiceoverFinished[slideIdx] = true;
            updateControls(idx());
            if (slideIdx === items.length - 1) {
                playSuccessSound();
                launchConfetti();
            }
        });
        audio.addEventListener('error', () => {
            voiceoverFinished[slideIdx] = true;
            updateControls(idx());
        });
    };

    items.forEach((item) => {
        if (item.dataset.hasVoiceover === '1') {
            setupVoiceoverForSlide(item);
        }
    });

    // Video watch rules: YouTube player messages.
    window.addEventListener('message', (e) => {
        let data;
        try {
            data = (typeof e.data === 'string') ? JSON.parse(e.data) : e.data;
        } catch (ex) {
            return;
        }
        if (!data || !data.event) {
            return;
        }
        el.querySelectorAll('iframe.lmslabsslideshow-video-frame').forEach((frame) => {
            if (e.source !== frame.contentWindow) {
                return;
            }
            const ii = parseInt(frame.dataset.slideIndex, 10);
            if (isNaN(ii)) {
                return;
            }
            const req = getSlideVideoMinwatch(items[ii]);
            if (req === 0) {
                return;
            }
            if (data.event === 'onStateChange' && String(data.info) === '0') {
                onVideoWatchComplete(ii);
            }
            if (data.event === 'infoDelivery' && data.info && typeof data.info.currentTime !== 'undefined') {
                if (req > 0 && parseFloat(data.info.currentTime) >= req) {
                    onVideoWatchComplete(ii);
                }
            }
        });
    });

    // Video watch rules: uploaded or linked video files.
    el.querySelectorAll('.lmslabsslideshow-video-element').forEach((video) => {
        const ii = parseInt(video.dataset.slideIndex, 10);
        if (isNaN(ii)) {
            return;
        }
        const req = getSlideVideoMinwatch(items[ii]);
        if (req === 0) {
            return;
        }
        video.addEventListener('timeupdate', () => {
            if (!videoWatched[ii] && req > 0 && video.currentTime >= req) {
                onVideoWatchComplete(ii);
            }
        });
        video.addEventListener('ended', () => onVideoWatchComplete(ii));
    });

    const autoPlayVoiceover = (slideItem) => {
        if (!slideItem || slideItem.dataset.hasVoiceover !== '1') {
            return;
        }
        const audio = slideItem.querySelector('.lmslabsslideshow-audio');
        const playBtn = slideItem.querySelector('.lmslabsslideshow-vo-play');
        if (!audio || !playBtn) {
            return;
        }
        stopOtherAudio(audio);
        audio.currentTime = 0;
        audio.play().then(() => {
            setPlaying(playBtn, true);
            return true;
        }).catch(() => {
            // Autoplay was blocked by the browser: the learner can press play.
        });
    };

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            return;
        }
        document.querySelectorAll('.lmslabsslideshow-audio').forEach((a) => {
            if (!a.paused) {
                a.pause();
                const si = a.closest('.carousel-item');
                const pb = si ? si.querySelector('.lmslabsslideshow-vo-play') : null;
                if (pb) {
                    setPlaying(pb, false);
                }
            }
        });
    });

    const afterSlide = (slideEl) => {
        const i = idx();
        updateCounter(i);
        updateControls(i);
        if (slideEl) {
            autoPlayVoiceover(slideEl);
            activateVideoSlide(slideEl, i);
        }
        celebrateIfLast(i, slideEl);
    };

    const start = () => {
        updateCounter(idx());
        updateControls(idx());
        autoPlayVoiceover(items[0]);
        activateVideoSlide(items[0], 0);
    };

    // The player slides itself (no Bootstrap carousel plugin), so the watch and voiceover
    // rules apply the same way on every Moodle version.
    el.addEventListener('keydown', (ev) => {
        const i = idx();
        if ((ev.key === 'ArrowRight' || ev.key === 'Right') && i < items.length - 1 && isNextAllowed(i)) {
            ev.preventDefault();
            slideTo(i + 1, 'next');
        } else if ((ev.key === 'ArrowLeft' || ev.key === 'Left') && i > 0) {
            ev.preventDefault();
            slideTo(i - 1, 'prev');
        }
    });

    let animating = false;

    const fireSlidEvents = (relatedTarget) => {
        const nev = new CustomEvent('slid.bs.carousel', {bubbles: true, cancelable: true});
        Object.defineProperty(nev, 'relatedTarget', {value: relatedTarget, enumerable: true});
        el.dispatchEvent(nev);
    };

    const slideTo = (targetIndex, direction) => {
        const currentIndex = idx();
        if (animating || targetIndex === currentIndex || targetIndex < 0 || targetIndex >= items.length) {
            return;
        }
        if (direction === 'next' && !isNextAllowed(currentIndex)) {
            return;
        }
        const current = items[currentIndex];
        const targetEl = items[targetIndex];
        const nextClass = (direction === 'next') ? 'carousel-item-next' : 'carousel-item-prev';
        const dirClass = (direction === 'next') ? 'carousel-item-start' : 'carousel-item-end';
        animating = true;
        targetEl.classList.add(nextClass);

        window.requestAnimationFrame(() => {
            current.classList.add(dirClass);
            targetEl.classList.add(dirClass);
            let done = false;
            let timer = null;
            const cleanup = () => {
                if (done) {
                    return;
                }
                done = true;
                clearTimeout(timer);
                el.removeEventListener('transitionend', onEnd, true);
                targetEl.classList.remove(nextClass, dirClass);
                current.classList.remove('active', dirClass);
                targetEl.classList.add('active');
                fireSlidEvents(targetEl);
                afterSlide(targetEl);
                animating = false;
            };
            const onEnd = (e) => {
                if (e.target.classList && e.target.classList.contains('carousel-item')) {
                    cleanup();
                }
            };
            timer = setTimeout(cleanup, 700);
            el.addEventListener('transitionend', onEnd, true);
        });
    };

    if (prevBtn) {
        prevBtn.addEventListener('click', (e) => {
            e.preventDefault();
            const i = idx();
            if (i > 0) {
                slideTo(i - 1, 'prev');
            }
        });
    }
    if (nextBtn) {
        nextBtn.addEventListener('click', (e) => {
            e.preventDefault();
            const i = idx();
            if (i < items.length - 1 && isNextAllowed(i)) {
                slideTo(i + 1, 'next');
            }
        });
    }
    start();
};

/**
 * Start the player and, for teachers, the voiceover panel.
 */
export const init = async() => {
    const loaded = await getStrings(STRING_KEYS.map((key) => ({key: key, component: 'mod_lmslabsslideshow'})));
    str = {};
    STRING_KEYS.forEach((key, i) => {
        str[key] = loaded[i];
    });

    const panel = document.getElementById('lmslabsslideshow-teacher-panel');
    if (panel) {
        initTeacherPanel(panel);
    }
    const el = document.getElementById(CAROUSEL_ID);
    if (el) {
        initCarousel(el);
    }
};
