<?php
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

namespace local_quiztimersync\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use mod_quiz\quiz_attempt;

/**
 * Returns the time left on an own quiz attempt, with overrides applied.
 *
 * @package    local_quiztimersync
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_time_left extends external_api {
    /**
     * Parameters of the function.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'attemptid' => new external_value(PARAM_INT, 'Quiz attempt id'),
        ]);
    }

    /**
     * Returns the seconds left.
     *
     * @param int $attemptid Quiz attempt id.
     * @return array{timeleft: int, finished: bool}
     * @throws \moodle_exception When the attempt belongs to somebody else.
     */
    public static function execute(int $attemptid): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), ['attemptid' => $attemptid]);
        self::keep_login();

        // Loads the quiz with the overrides of the owner of the attempt.
        $attemptobj = quiz_attempt::create($params['attemptid']);
        self::validate_context($attemptobj->get_quizobj()->get_context());

        if ((int)$attemptobj->get_userid() !== (int)$USER->id) {
            throw new \moodle_exception('notyourattempt', 'local_quiztimersync');
        }
        if ($attemptobj->get_state() !== quiz_attempt::IN_PROGRESS) {
            return ['timeleft' => -1, 'finished' => true];
        }

        $timeleft = $attemptobj->get_time_left_display(time());
        return [
            'timeleft' => $timeleft === false ? -1 : max(0, (int)$timeleft),
            'finished' => false,
        ];
    }

    /**
     * Keeps the login of somebody who works in an attempt, as every request to Moodle does.
     *
     * The page asks without a session update. Only then is an ended login an error there and does not replace the attempt.
     * A login that has ended is not brought back.
     */
    private static function keep_login(): void {
        global $CFG;
        if (!defined('NO_SESSION_UPDATE') || !NO_SESSION_UPDATE) {
            return;
        }
        $left = \core\session\manager::time_remaining(session_id())['timeremaining'];
        // Moodle writes this time every 20 seconds at most, too.
        if ($left > 0 && $left < $CFG->sessiontimeout - 20) {
            \core\session\manager::touch_session(session_id());
        }
    }

    /**
     * Result of the function.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'timeleft' => new external_value(PARAM_INT, 'Seconds left, or -1 when Moodle shows no countdown'),
            'finished' => new external_value(PARAM_BOOL, 'True if the attempt is no longer in progress'),
        ]);
    }
}
