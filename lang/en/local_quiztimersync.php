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

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Quiz timer sync';
$string['enabled'] = 'Enable live timer sync';
$string['enabled_desc'] = 'While a student is on a quiz attempt page, poll the server so that time extensions from user or group overrides appear on their timer without a page reload.';
$string['interval'] = 'Poll interval (seconds)';
$string['interval_desc'] = 'How often the attempt page checks the server. Minimum 5. Lower values update faster but add server load during busy exams.';
$string['notyourattempt'] = 'You can only check the timer of your own attempt.';
$string['privacy:metadata'] = 'The Quiz timer sync plugin does not store any personal data.';
