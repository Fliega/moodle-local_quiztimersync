// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Keeps the quiz countdown in step with the server, so changes made by an override appear without a page reload.
 *
 * @module     local_quiztimersync/sync
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';

/** @var {string} Element of the quiz module around the countdown. */
const WRAPPER = '#quiz-timer-wrapper';

/** @var {number} Milliseconds until a request without an answer counts as failed. */
const TIMEOUT = 60000;

let timeoutId = null;

/**
 * The countdown of the quiz module.
 *
 * @returns {Object|null} Null while the page has no running countdown.
 */
const getTimer = () => {
    const timer = window.M?.mod_quiz?.timer;
    return timer?.Y ? timer : null;
};

/**
 * Shows or hides the countdown.
 *
 * @param {boolean} visible
 */
const showTimer = (visible) => {
    const wrapper = document.querySelector(WRAPPER);
    if (wrapper) {
        wrapper.style.display = visible ? 'flex' : 'none';
    }
};

/**
 * Whether the countdown has reached zero and the quiz module is submitting the page.
 *
 * @returns {boolean}
 */
const isSubmitting = () => document.querySelector('input[name="timeup"]')?.value === '1';

/**
 * Takes back the warning of the last 100 seconds. The quiz module sets it, but never removes it when the time grows again.
 */
const clearWarning = () => {
    const countdown = document.querySelector('#quiz-timer');
    countdown?.classList.remove(...[...countdown.classList].filter((name) => /^timeleft\d+$/.test(name)));
    document.querySelector('#toggle-timer')?.removeAttribute('disabled');
};

/**
 * Applies the time left to the countdown.
 *
 * @param {number} timeLeft Seconds left, or -1 when there is nothing to count down.
 */
const apply = (timeLeft) => {
    const timer = getTimer();
    if (!timer) {
        return;
    }
    if (timeLeft < 0) {
        // The limit was removed. Left alone, the old countdown would still submit the attempt.
        timer.stop();
        timer.endtime = Infinity;
        showTimer(false);
        return;
    }
    if (Math.abs(Date.now() + timeLeft * 1000 - timer.endtime) > timer.threshold) {
        // The quiz module starts a new update loop with each new end time, so the old one has to stop first.
        timer.stop();
        clearWarning();
        timer.updateEndTime(timeLeft);
        showTimer(true);
    }
};

/**
 * Plans the next request.
 *
 * @param {number} attemptId
 * @param {number} intervalMs Regular time between two requests.
 * @param {number} delayMs Time until this request.
 */
const schedule = (attemptId, intervalMs, delayMs) => {
    clearTimeout(timeoutId);
    timeoutId = setTimeout(() => poll(attemptId, intervalMs), delayMs);
};

/**
 * Asks the server for the time left.
 *
 * @param {number} attemptId
 * @param {number} intervalMs Regular time between two requests.
 * @returns {Promise}
 */
const poll = async(attemptId, intervalMs) => {
    try {
        // Without a session update, an ended session is an error here. Otherwise Moodle would replace the attempt with the login
        // page, and answers that are not saved yet would be lost. The server function extends the session itself.
        const result = await Ajax.call([{
            methodname: 'local_quiztimersync_get_time_left',
            args: {attemptid: attemptId},
        }], true, true, true, TIMEOUT)[0];
        if (result.finished || isSubmitting()) {
            // A new end time now would submit the page a second time while the server still works on the first.
            return;
        }
        apply(result.timeleft);
        schedule(attemptId, intervalMs, intervalMs);
    } catch {
        // The network was interrupted, the server did not answer or the session has ended: try again later.
        schedule(attemptId, intervalMs, intervalMs * 2);
    }
};

/**
 * Starts the synchronisation.
 *
 * @param {number} attemptId Quiz attempt id.
 * @param {number} intervalSeconds Seconds between two requests.
 */
export const init = (attemptId, intervalSeconds) => {
    const intervalMs = intervalSeconds * 1000;
    schedule(attemptId, intervalMs, intervalMs);
};
