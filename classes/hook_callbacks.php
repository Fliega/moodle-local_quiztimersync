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

namespace local_quiztimersync;

use core\hook\output\before_footer_html_generation;

/**
 * Loads the synchronisation on the quiz attempt page.
 *
 * @package    local_quiztimersync
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /** @var int Shortest time between two requests of a browser, in seconds. */
    private const MIN_INTERVAL = 5;

    /** @var int Longest time between two requests of a browser, in seconds. A timer of more than 24 days fires immediately. */
    private const MAX_INTERVAL = HOURSECS;

    /** @var int Time between two requests when the setting is empty, in seconds. */
    private const DEFAULT_INTERVAL = 15;

    /**
     * Adds the JavaScript module to the attempt page.
     *
     * @param before_footer_html_generation $hook Hook of the page being shown.
     */
    public static function before_footer(before_footer_html_generation $hook): void {
        global $PAGE;

        if ($PAGE->pagetype !== 'mod-quiz-attempt' || !get_config('local_quiztimersync', 'enabled')) {
            return;
        }
        $attemptid = optional_param('attempt', 0, PARAM_INT);
        if (!$attemptid) {
            return;
        }
        $interval = (int)get_config('local_quiztimersync', 'interval') ?: self::DEFAULT_INTERVAL;
        $interval = min(self::MAX_INTERVAL, max(self::MIN_INTERVAL, $interval));
        $PAGE->requires->js_call_amd('local_quiztimersync/sync', 'init', [$attemptid, $interval]);
    }
}
