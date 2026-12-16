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

$functions = [
    'local_quiztimersync_get_time_left' => [
        'classname'     => \local_quiztimersync\external\get_time_left::class,
        'description'   => 'Returns the seconds left on the current user\'s in-progress quiz attempt, '
                         . 'with any user/group overrides applied.',
        'type'          => 'read',
        'ajax'          => true,
        'loginrequired' => true,
    ],
];
