// This file is part of Moodle - http://moodle.org/

/**
 * Keeps the quiz countdown in step with the server so that time added
 * by an override appears immediately.
 *
 * @module     local_quiztimersync/sync
 */

define(['core/ajax'], function(Ajax) {
    var timeoutId = null;

    var timerReady = function() {
        return window.M && M.mod_quiz && M.mod_quiz.timer &&
            M.mod_quiz.timer.Y && typeof M.mod_quiz.timer.updateEndTime === 'function';
    };

    var poll = function(attemptId, intervalMs) {
        Ajax.call([{
            methodname: 'local_quiztimersync_get_time_left',
            args: {attemptid: attemptId}
        }])[0].then(function(result) {
            if (result.finished) {
                return null;
            }
            if (result.timeleft >= 0 && timerReady()) {
                M.mod_quiz.timer.updateEndTime(result.timeleft);
            }
            timeoutId = setTimeout(function() {
                poll(attemptId, intervalMs);
            }, intervalMs);
            return null;
        }).catch(function() {
            // Network blip or expired session: just try again later.
            timeoutId = setTimeout(function() {
                poll(attemptId, intervalMs);
            }, intervalMs * 2);
        });
    };

    return {
        /**
         * @param {Number} attemptId
         * @param {Number} intervalSeconds
         */
        init: function(attemptId, intervalSeconds) {
            if (timeoutId) {
                clearTimeout(timeoutId);
            }
            var intervalMs = Math.max(5, intervalSeconds) * 1000;
            timeoutId = setTimeout(function() {
                poll(attemptId, intervalMs);
            }, intervalMs);
        }
    };
});