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
 * The countdown of a running attempt, second by second, with a server that answers, refuses, hangs or has forgotten the login.
 *
 * The countdown below does what M.mod_quiz.timer of the quiz module does, including the parts it does not do.
 *
 * @module     local_quiztimersync/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import {afterEach, beforeEach, mock, test} from 'node:test';
import {load, page, seen, server} from './kit/moodle.mjs';

const SERVICE = 'local_quiztimersync_get_time_left';
const ATTEMPT = 77;

/** Number of times the page was submitted. */
let submitted = 0;

/** The countdown of the quiz module. */
const countdown = () => {
    const find = (selector) => document.querySelector(selector);
    const digits = (number) => String(number).padStart(2, '0');
    const timer = {
        Y: null, endtime: 0, timeoutid: null, threshold: 3000,
        init(Y, start) {
            timer.Y = Y;
            timer.endtime = Date.now() + start * 1000;
            timer.update();
            find('#quiz-timer-wrapper').style.display = 'flex';
        },
        stop() {
            clearTimeout(timer.timeoutid);
        },
        update() {
            const left = Math.floor((timer.endtime - Date.now()) / 1000);
            if (left < 0) {
                timer.stop();
                find('input[name=timeup]').value = '1';
                submitted++;
                return;
            }
            if (left < 100) {
                find('#quiz-timer').classList.remove(`timeleft${left + 2}`, `timeleft${left + 1}`);
                find('#quiz-timer').classList.add(`timeleft${left}`);
                find('#toggle-timer').setAttribute('disabled', 'true');
            }
            find('#quiz-time-left').textContent = `${Math.floor(left / 3600)}:${digits(Math.floor(left / 60) % 60)}:${digits(left % 60)}`;
            timer.timeoutid = setTimeout(timer.update, 100);
        },
        updateEndTime(left) {
            if (timer.Y === null) {
                timer.init({}, left);
            }
            if (Math.abs(Date.now() + left * 1000 - timer.endtime) > timer.threshold) {
                timer.endtime = Date.now() + left * 1000;
                timer.update();
            }
        },
    };
    return timer;
};

/**
 * Opens the attempt page.
 *
 * @param {number|null} left Seconds on the countdown, null for a page without one.
 * @param {number} interval Seconds between two requests.
 */
const open = async(left, interval = 15) => {
    page('<form><input type="hidden" name="timeup" value="0"><textarea>My answer</textarea></form>'
        + '<div id="quiz-timer-wrapper" style="display: none"><div id="quiz-timer" class="quiz-timer-inner"><span id="quiz-time-left"></span></div>'
        + '<button type="button" id="toggle-timer">Hide</button></div>');
    window.M.mod_quiz = {timer: countdown()};
    if (left !== null) {
        window.M.mod_quiz.timer.init({}, left);
    }
    (await load('sync')).init(ATTEMPT, interval);
};

/** Lets time pass in small steps, so that answers of the server arrive in between. */
const pass = async(seconds) => {
    for (let step = 0; step < seconds * 10; step++) {
        mock.timers.tick(100);
        for (let turn = 0; turn < 8; turn++) {
            await Promise.resolve();
        }
    }
};
const answer = (timeleft, finished = false) => server.answers({[SERVICE]: {timeleft, finished}});
/** The server knows when the attempt ends and answers with the time left. */
const endsIn = (seconds) => {
    const end = Date.now() + seconds * 1000;
    server.answers({[SERVICE]: () => ({timeleft: Math.max(0, Math.round((end - Date.now()) / 1000)), finished: false})});
};
const shown = () => document.querySelector('#quiz-time-left').textContent;
const seconds = () => shown().split(':').reduce((sum, part) => sum * 60 + Number(part), 0);
const near = (expected) => assert.ok(Math.abs(seconds() - expected) <= 3, `${shown()} on the countdown, expected about ${expected} seconds`);
const isVisible = () => document.querySelector('#quiz-timer-wrapper').style.display !== 'none';
const requests = () => server.named(SERVICE).length;

beforeEach(() => {
    submitted = 0;
    mock.timers.enable({apis: ['setTimeout', 'Date'], now: Date.UTC(2026, 9, 25, 0, 50)});
});
afterEach(() => mock.timers.reset());

test('ten more minutes appear with the next request, and the countdown goes on from there', async() => {
    await open(1200);
    endsIn(1800);
    await pass(14);
    near(1186);
    assert.equal(requests(), 0);
    await pass(2);
    near(1784);
    assert.deepEqual(server.requests[0].args, {attemptid: ATTEMPT});
    await pass(30);
    near(1754);
    assert.equal(requests(), 3);
});

test('time taken away appears too, and the attempt ends at the new time', async() => {
    await open(1200);
    endsIn(40);
    await pass(16);
    near(24);
    await pass(26);
    assert.equal(submitted, 1);
});

test('differences of up to three seconds do not make the countdown jump', async() => {
    await open(1200);
    endsIn(1202);
    const before = window.M.mod_quiz.timer.endtime;
    await pass(60);
    assert.equal(requests(), 4);
    assert.equal(window.M.mod_quiz.timer.endtime, before);
});

test('a limit that was removed ends the countdown, and a new limit brings it back', async() => {
    await open(30);
    answer(-1);
    await pass(16);
    assert.equal(isVisible(), false);
    await pass(60);
    assert.equal(submitted, 0, 'the old end must not submit the attempt');
    endsIn(900);
    await pass(16);
    assert.equal(isVisible(), true);
    near(885);
});

test('extra time in the last seconds takes the warning back, and the countdown can be hidden again', async() => {
    await open(20);
    endsIn(620);
    await pass(14);
    const box = document.querySelector('#quiz-timer');
    const hide = document.querySelector('#toggle-timer');
    assert.match(box.className, /timeleft\d/);
    assert.equal(hide.hasAttribute('disabled'), true);
    await pass(3);
    near(603);
    assert.equal(box.className, 'quiz-timer-inner');
    assert.equal(hide.hasAttribute('disabled'), false);
});

test('one more minute in the last seconds: still a warning, but with one number only', async() => {
    await open(20);
    endsIn(80);
    await pass(17);
    assert.deepEqual([...document.querySelector('#quiz-timer').classList].filter((name) => name.startsWith('timeleft')).length, 1);
    assert.equal(document.querySelector('#toggle-timer').hasAttribute('disabled'), true);
});

test('an answer that arrives while the page is being submitted does not submit it again', async() => {
    await open(16);
    // A busy server at the end of an exam: the answer takes nine seconds.
    server.answers({[SERVICE]: () => new Promise((resolve) => {
        setTimeout(() => resolve({timeleft: 0, finished: false}), 9000);
    })});
    await pass(18);
    assert.equal(submitted, 1);
    await pass(120);
    assert.equal(submitted, 1);
    assert.equal(requests(), 1, 'a page that is being submitted asks no more');
});

test('no request after the attempt was finished in another tab', async() => {
    await open(1200);
    answer(-1, true);
    await pass(300);
    assert.equal(requests(), 1);
    assert.equal(isVisible(), true);
});

for (const state of ['refused', 'down', 'garbage', 'loggedout']) {
    test(`server ${state}: the page stays, the countdown goes on, and the new time appears when the server is back`, async() => {
        await open(1200);
        endsIn(1800);
        server.state = state;
        await pass(76);
        near(1124);
        // After 15, 45 and 75 seconds: half as often as usual, so that a server in trouble is left alone.
        assert.equal(requests(), 3);
        assert.deepEqual([seen.signin, seen.went, seen.exceptions, seen.notifications], [[], [], [], []]);
        assert.equal(document.querySelector('textarea').value, 'My answer');
        server.state = 'ok';
        await pass(30);
        near(1694);
    });
}

test('the server is away when the time is over: the quiz module submits once, on time', async() => {
    await open(40);
    server.state = 'refused';
    await pass(39);
    assert.equal(submitted, 0);
    await pass(60);
    assert.equal(submitted, 1);
});

test('a server that never answers: one request at a time, given up after a minute', async() => {
    await open(1200, 5);
    endsIn(1800);
    server.state = 'hanging';
    await pass(64);
    assert.equal(requests(), 1);
    server.state = 'ok';
    await pass(12);
    assert.equal(requests(), 2);
    near(1724);
});

test('answers that take eight seconds each are never asked for twice', async() => {
    await open(1200, 5);
    let waiting = 0;
    let most = 0;
    server.answers({[SERVICE]: () => {
        most = Math.max(most, ++waiting);
        return new Promise((resolve) => {
            setTimeout(() => {
                waiting--;
                resolve({timeleft: 1800, finished: false});
            }, 8000);
        });
    }});
    await pass(60);
    assert.equal(most, 1);
    assert.equal(requests(), 5);
});

test('the clock of the computer is corrected during the attempt: the time of the server counts', async() => {
    await open(1200);
    const right = Date.now;
    const end = right() + 1200000;
    server.answers({[SERVICE]: () => ({timeleft: Math.round((end - right()) / 1000), finished: false})});
    await pass(5);
    try {
        // Ten minutes forward. The countdown of the quiz module jumps with the clock.
        Date.now = () => right() + 600000;
        await pass(1);
        near(594);
        await pass(16);
        near(1178);
        assert.equal(submitted, 0);
    } finally {
        Date.now = right;
    }
});

test('a page without a countdown gets none from this module and shows no error', async() => {
    await open(null);
    endsIn(600);
    await pass(31);
    assert.equal(isVisible(), false);
    assert.equal(submitted, 0);
});

test('a page of another quiz layout without the elements of the countdown', async() => {
    await open(null);
    delete window.M.mod_quiz;
    document.body.innerHTML = '<p>Question</p>';
    answer(600);
    await pass(31);
    assert.equal(requests(), 2);
});
