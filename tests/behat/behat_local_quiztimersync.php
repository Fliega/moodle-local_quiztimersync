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

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

/**
 * Steps for quiz timer sync.
 *
 * @package    local_quiztimersync
 * @category   test
 * @author     Fliega (http://fliega.com)
 * @copyright  2026 Fliega
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_quiztimersync extends behat_base {
    /**
     * Ends the login of a person while a page is open in the browser.
     *
     * @Given the login of :username has ended during the attempt with quiz timer sync
     * @param string $username User name.
     */
    public function the_login_has_ended(string $username): void {
        \core\session\manager::destroy_user_sessions($this->get_user_id_by_identifier($username));
    }

    /**
     * Pretends that the last request of a person was some time ago.
     *
     * @Given the login of :username was unused for :minutes minutes during the attempt with quiz timer sync
     * @param string $username User name.
     * @param int $minutes Minutes.
     */
    public function the_login_was_unused(string $username, int $minutes): void {
        global $DB;
        $params = ['userid' => $this->get_user_id_by_identifier($username)];
        $DB->set_field('sessions', 'timemodified', time() - $minutes * MINSECS, $params);
    }

    /**
     * Checks how long ago the login of a person was extended.
     *
     * @Then the login of :username should have been extended by quiz timer sync
     * @param string $username User name.
     */
    public function the_login_should_have_been_extended(string $username): void {
        global $DB;
        $params = ['userid' => $this->get_user_id_by_identifier($username)];
        if ($DB->get_field('sessions', 'MAX(timemodified)', $params) < time() - MINSECS) {
            throw new \Behat\Mink\Exception\ExpectationException('The login was not extended.', $this->getSession());
        }
    }

    /**
     * Gives a person another time limit while an attempt is open.
     *
     * @When the time limit of :username in :quiz is changed to :seconds seconds during the attempt with quiz timer sync
     * @param string $username User name.
     * @param string $quiz Name of the quiz.
     * @param int $seconds New time limit.
     */
    public function the_time_limit_is_changed(string $username, string $quiz, int $seconds): void {
        global $DB;
        $quizid = $DB->get_field('quiz', 'id', ['name' => $quiz], MUST_EXIST);
        $userid = $this->get_user_id_by_identifier($username);
        $values = ['userid' => $userid, 'timelimit' => $seconds];
        if ($id = $DB->get_field('quiz_overrides', 'id', ['quiz' => $quizid, 'userid' => $userid])) {
            $values['id'] = $id;
        }
        \mod_quiz\quiz_settings::create($quizid)->get_override_manager()->save_override($values);
    }
}
