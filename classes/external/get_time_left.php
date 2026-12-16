<?php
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
 * Library of functions for Collab Whiteboard.
 *
 * @package    local_quiztimersync
 * @author     Fliega (https://github.com/Fliega)
 * @copyright  2026 Fliega
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_quiztimersync\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use mod_quiz\quiz_attempt;

/**
 * Seconds left on the caller's own quiz attempt, overrides applied.
 */
class get_time_left extends external_api {

    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'attemptid' => new external_value(PARAM_INT, 'Quiz attempt id'),
        ]);
    }

    public static function execute(int $attemptid): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), ['attemptid' => $attemptid]);

        // Loads the quiz with this user's overrides applied.
        $attemptobj = quiz_attempt::create($params['attemptid']);
        self::validate_context($attemptobj->get_quizobj()->get_context());

        // Only the owner may query their own attempt.
        if ((int) $attemptobj->get_userid() !== (int) $USER->id) {
            throw new \moodle_exception('notyourattempt', 'local_quiztimersync');
        }

        if ($attemptobj->get_state() !== \mod_quiz\quiz_attempt::IN_PROGRESS) {
            return ['timeleft' => -1, 'finished' => true];
        }

        $timeleft = $attemptobj->get_time_left_display(time());
        return [
            'timeleft' => ($timeleft === false) ? -1 : max(0, (int) $timeleft),
            'finished' => false,
        ];
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'timeleft' => new external_value(PARAM_INT, 'Seconds left, or -1 if there is no time limit'),
            'finished' => new external_value(PARAM_BOOL, 'True if the attempt is no longer in progress'),
        ]);
    }
}
