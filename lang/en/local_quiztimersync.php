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

/**
 * Language strings for local_quiztimersync.
 *
 * @package    local_quiztimersync
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['enabled'] = 'Enable live timer sync';
$string['enabled_desc'] = 'While a student is on a quiz attempt page, poll the server so that changes from user or group overrides appear on their timer without a page reload.';
$string['interval'] = 'Poll interval (seconds)';
$string['interval_desc'] = 'How often the attempt page checks the server. Minimum 5, maximum 3600. Lower values update faster but add server load during busy exams.';
$string['notyourattempt'] = 'You can only check the timer of your own attempt.';
$string['pluginname'] = 'Quiz timer sync';
$string['privacy:metadata'] = 'The Quiz timer sync plugin does not store any personal data.';
