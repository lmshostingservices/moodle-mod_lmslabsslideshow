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
 * Slide order editor on the activity settings form: drag and drop, move buttons,
 * and saving the new order.
 *
 * @module     mod_lmslabsslideshow/sorter
 * @copyright  2025 National Corporate Training Pty Ltd (https://nct.net.au/) <believe@nct.net.au>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';

const ITEM_SELECTOR = 'li[data-key], li[data-filename]';

/**
 * All matching elements under a root.
 *
 * @param {String} selector CSS selector
 * @param {HTMLElement|Document} root Where to look
 * @returns {HTMLElement[]}
 */
const by = (selector, root = document) => Array.from(root.querySelectorAll(selector));

/**
 * The key a slide is saved under.
 *
 * @param {HTMLElement} li List item
 * @returns {String|null}
 */
const getKey = (li) => li.getAttribute('data-key') || li.getAttribute('data-filename');

/**
 * Current order of the list.
 *
 * @param {HTMLElement} list The sorter list
 * @returns {String[]}
 */
const getOrder = (list) => by(ITEM_SELECTOR, list).map(getKey).filter(Boolean);

/**
 * The hidden form field that carries the order, created if missing.
 *
 * @param {HTMLElement} list The sorter list
 * @returns {HTMLInputElement}
 */
const getHidden = (list) => {
    const inputId = list.getAttribute('data-input') || 'id_orderjson';
    const name = inputId.startsWith('id_') ? inputId.slice(3) : inputId;
    const form = list.closest('form');
    let input = document.getElementById(inputId) ||
        (form && form.querySelector('[name="' + name + '"]')) ||
        document.querySelector('[name="' + name + '"]');
    if (!input) {
        input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'orderjson';
        input.id = 'id_orderjson';
        input.value = '[]';
        (form || document.body).appendChild(input);
    }
    return input;
};

/**
 * Copy the current order into the hidden form field.
 *
 * @param {HTMLElement} list The sorter list
 */
const persist = (list) => {
    getHidden(list).value = JSON.stringify(getOrder(list));
};

/**
 * Save the order straight away, so it sticks even if the form is not submitted.
 *
 * @param {HTMLElement} list The sorter list
 * @returns {Promise}
 */
const saveOrder = (list) => {
    const cmid = parseInt(list.getAttribute('data-cmid') || '0', 10);
    const order = getOrder(list);
    if (!cmid || !order.length) {
        return Promise.resolve(null);
    }
    return Ajax.call([{
        methodname: 'mod_lmslabsslideshow_reorder',
        args: {cmid: cmid, order: order},
    }])[0].catch(Notification.exception);
};

/**
 * Move a slide with the arrow buttons.
 *
 * @param {HTMLElement} li The slide
 * @param {String} where up, down, top or bottom
 */
const move = (li, where) => {
    const ul = li.parentElement;
    if (!ul) {
        return;
    }
    if (where === 'up' && li.previousElementSibling) {
        ul.insertBefore(li, li.previousElementSibling);
    } else if (where === 'down' && li.nextElementSibling) {
        ul.insertBefore(li.nextElementSibling, li);
    } else if (where === 'top') {
        ul.insertBefore(li, ul.firstElementChild);
    } else if (where === 'bottom') {
        ul.appendChild(li);
    }
    persist(ul);
    saveOrder(ul);
};

/**
 * Arrow buttons on each slide.
 *
 * @param {HTMLElement} list The sorter list
 */
const setupButtons = (list) => {
    list.addEventListener('click', (e) => {
        const btn = e.target.closest('button.ss-move');
        if (!btn) {
            return;
        }
        e.preventDefault();
        const li = btn.closest(ITEM_SELECTOR);
        if (!li) {
            return;
        }
        ['up', 'down', 'top', 'bottom'].forEach((where) => {
            if (btn.classList.contains('ss-' + where)) {
                move(li, where);
            }
        });
    });
};

/**
 * The element that scrolls while dragging near the window edge.
 *
 * @returns {HTMLElement}
 */
const getScrollTarget = () => {
    const candidates = [
        document.querySelector('#region-main .card-body'),
        document.querySelector('#region-main'),
        document.getElementById('page'),
        document.scrollingElement || document.documentElement,
    ].filter(Boolean);
    return candidates.find((el) => el.scrollHeight > el.clientHeight) || document.documentElement;
};

/**
 * Scroll the page while a slide is dragged near the top or bottom edge.
 *
 * @param {HTMLElement} scrollEl What to scroll
 * @returns {{start: Function, stop: Function}}
 */
const makeAutoScroller = (scrollEl) => {
    const EDGE = 80;
    const MAX = 24;
    let active = false;
    let raf = 0;
    let lastY = null;

    const onDragOver = (e) => {
        e.preventDefault();
        lastY = e.clientY;
    };

    const step = () => {
        if (!active || lastY === null) {
            return;
        }
        const whole = scrollEl === document.scrollingElement || scrollEl === document.documentElement;
        const r = whole ? {top: 0, bottom: window.innerHeight} : scrollEl.getBoundingClientRect();
        const topEdge = r.top + EDGE;
        const botEdge = r.bottom - EDGE;
        let delta = 0;
        if (lastY < topEdge) {
            delta = -((topEdge - lastY) / EDGE) * MAX;
        } else if (lastY > botEdge) {
            delta = ((lastY - botEdge) / EDGE) * MAX;
        }
        if (delta) {
            scrollEl.scrollTop += delta > 0 ? Math.max(1, Math.round(delta)) : Math.min(-1, Math.round(delta));
        }
        raf = window.requestAnimationFrame(step);
    };

    return {
        start: () => {
            if (active) {
                return;
            }
            active = true;
            document.addEventListener('dragover', onDragOver, {passive: false});
            document.addEventListener('drag', onDragOver, {passive: false});
            raf = window.requestAnimationFrame(step);
        },
        stop: () => {
            if (!active) {
                return;
            }
            active = false;
            lastY = null;
            document.removeEventListener('dragover', onDragOver);
            document.removeEventListener('drag', onDragOver);
            if (raf) {
                window.cancelAnimationFrame(raf);
            }
            raf = 0;
        },
    };
};

/**
 * The slide the dragged one should go before.
 *
 * @param {HTMLElement} list The sorter list
 * @param {Number} y Pointer position
 * @returns {HTMLElement|null}
 */
const getDragAfterElement = (list, y) => {
    let closest = null;
    let closestOffset = Number.NEGATIVE_INFINITY;
    by(ITEM_SELECTOR, list).filter((item) => !item.classList.contains('dragging')).forEach((item) => {
        const box = item.getBoundingClientRect();
        const offset = y - box.top - box.height / 2;
        if (offset < 0 && offset > closestOffset) {
            closestOffset = offset;
            closest = item;
        }
    });
    return closest;
};

/**
 * Animate slides into their new places.
 *
 * @param {HTMLElement} list The sorter list
 * @param {Map} beforeRects Positions before the move
 */
const animateReorder = (list, beforeRects) => {
    by(ITEM_SELECTOR, list).forEach((el) => {
        const prev = beforeRects.get(el);
        if (el.classList.contains('dragging') || !prev) {
            return;
        }
        const next = el.getBoundingClientRect();
        const dx = prev.left - next.left;
        const dy = prev.top - next.top;
        if (!dx && !dy) {
            return;
        }
        el.style.transition = 'transform 0s';
        el.style.transform = 'translate(' + dx + 'px, ' + dy + 'px)';
        el.getBoundingClientRect();
        el.style.transition = 'transform 80ms ease-out';
        el.style.transform = 'translate(0, 0)';
        el.addEventListener('transitionend', () => {
            el.style.transition = '';
            el.style.transform = '';
        }, {once: true});
    });
};

/**
 * Drag and drop.
 *
 * @param {HTMLElement} list The sorter list
 */
const setupDrag = (list) => {
    const scroller = makeAutoScroller(getScrollTarget());

    by(ITEM_SELECTOR, list).forEach((li) => {
        li.setAttribute('draggable', 'true');
        li.addEventListener('dragstart', (e) => {
            e.dataTransfer.setData('text/plain', getKey(li) || '');
            li.classList.add('dragging');
            li.setAttribute('aria-grabbed', 'true');
            scroller.start();
        });
        li.addEventListener('dragend', () => {
            li.classList.remove('dragging');
            li.setAttribute('aria-grabbed', 'false');
            scroller.stop();
        });
    });

    list.addEventListener('dragover', (e) => {
        e.preventDefault();
        const dragging = list.querySelector('li.dragging');
        if (!dragging) {
            return;
        }
        const beforeRects = new Map();
        by(ITEM_SELECTOR, list).forEach((el) => beforeRects.set(el, el.getBoundingClientRect()));
        const after = getDragAfterElement(list, e.clientY);
        if (after === null) {
            list.appendChild(dragging);
        } else {
            list.insertBefore(dragging, after);
        }
        animateReorder(list, beforeRects);
    });

    list.addEventListener('drop', (e) => {
        e.preventDefault();
        scroller.stop();
        persist(list);
        saveOrder(list);
    });
};

/**
 * Set up one sorter list.
 *
 * @param {HTMLElement} list The sorter list
 */
const initOne = (list) => {
    setupButtons(list);
    setupDrag(list);
    persist(list);

    const form = list.closest('form');
    if (form) {
        form.addEventListener('submit', () => persist(list));
        form.addEventListener('formdata', () => persist(list));
    }
};

/**
 * Start the slide order editor, if the form shows one.
 */
export const init = () => {
    by('ul#lmslabsslideshow-sorter[data-input]').forEach(initOne);
};
