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

namespace local_quiztimersync;

use core\hook\output\before_footer_html_generation;

/**
 * Loads the sync JavaScript on the quiz attempt page.
 */
class hook_callbacks {

    public static function before_footer(before_footer_html_generation $hook): void {
        global $PAGE;

        if ($PAGE->pagetype !== 'mod-quiz-attempt') {
            return;
        }
        if (!get_config('local_quiztimersync', 'enabled')) {
            return;
        }
        $attemptid = optional_param('attempt', 0, PARAM_INT);
        if (!$attemptid) {
            return;
        }
        $interval = max(5, (int) get_config('local_quiztimersync', 'interval') ?: 15);

        $PAGE->requires->js_call_amd('local_quiztimersync/sync', 'init', [$attemptid, $interval]);
    }
}
