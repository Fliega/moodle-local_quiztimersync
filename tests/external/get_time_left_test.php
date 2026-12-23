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

use mod_quiz\quiz_attempt;

#[\PHPUnit\Framework\Attributes\CoversClass(get_time_left::class)]
/**
 * Tests for the web service that returns the time left.
 *
 * @package    local_quiztimersync
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_quiztimersync\external\get_time_left
 */
final class get_time_left_test extends \advanced_testcase {
    /** @var \stdClass Course of the quiz. */
    private \stdClass $course;

    /** @var \stdClass Learner with the attempt. */
    private \stdClass $student;

    /**
     * Creates a quiz with one question and an attempt of a learner, who is logged in afterwards.
     *
     * @param array $settings Quiz settings.
     * @return array{0: \stdClass, 1: int} Quiz and attempt id.
     */
    private function start_attempt(array $settings = []): array {
        global $CFG;
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->student = $generator->create_and_enrol($this->course, 'student');
        $quiz = $generator->create_module('quiz', $settings + ['course' => $this->course->id, 'grade' => 100, 'sumgrades' => 1]);
        $questions = $generator->get_plugin_generator('core_question');
        $category = $questions->create_question_category();
        $question = $questions->create_question('truefalse', null, ['category' => $category->id]);
        quiz_add_quiz_question($question->id, $quiz);
        \mod_quiz\quiz_settings::create((int)$quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();

        $this->setUser($this->student);
        $attempt = $generator->get_plugin_generator('mod_quiz')->create_attempt((int)$quiz->id, (int)$this->student->id);
        $this->setUser($this->student);
        return [$quiz, (int)$attempt->id];
    }

    /**
     * Calls the function and cleans its result as a web service request does.
     *
     * @param int $attemptid Attempt id.
     * @return array
     */
    private function time_left(int $attemptid): array {
        return get_time_left::clean_returnvalue(get_time_left::execute_returns(), get_time_left::execute($attemptid));
    }

    /**
     * Checks a number of seconds, with room for a slow test run.
     *
     * @param int $expected Expected seconds.
     * @param array $result Result of the function.
     */
    private function assert_time_left(int $expected, array $result): void {
        $this->assertFalse($result['finished']);
        $this->assertLessThanOrEqual($expected, $result['timeleft']);
        $this->assertGreaterThan($expected - 60, $result['timeleft']);
    }

    /**
     * Learners get the time left on their own attempt.
     */
    public function test_own_attempt(): void {
        [, $attemptid] = $this->start_attempt(['timelimit' => 600]);
        $this->assert_time_left(600, $this->time_left($attemptid));
    }

    /**
     * Without a time limit there is nothing to count down.
     */
    public function test_no_time_limit(): void {
        [, $attemptid] = $this->start_attempt();
        $this->assertSame(['timeleft' => -1, 'finished' => false], $this->time_left($attemptid));
    }

    /**
     * An override for the learner counts for an attempt that is already running.
     */
    public function test_user_override(): void {
        [$quiz, $attemptid] = $this->start_attempt(['timelimit' => 600]);
        $this->setAdminUser();
        $this->getDataGenerator()->get_plugin_generator('mod_quiz')->create_override([
            'quiz' => $quiz->id, 'userid' => $this->student->id, 'timelimit' => 7200]);
        $this->setUser($this->student);
        $this->assert_time_left(7200, $this->time_left($attemptid));
    }

    /**
     * An override counts for the members of its group only.
     */
    public function test_group_override(): void {
        [$quiz, $attemptid] = $this->start_attempt(['timelimit' => 600]);
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $group = $generator->create_group(['courseid' => $this->course->id]);
        $generator->get_plugin_generator('mod_quiz')->create_override([
            'quiz' => $quiz->id, 'groupid' => $group->id, 'timelimit' => 3600]);
        $this->setUser($this->student);
        $this->assert_time_left(600, $this->time_left($attemptid));

        $generator->create_group_member(['groupid' => $group->id, 'userid' => $this->student->id]);
        $this->assert_time_left(3600, $this->time_left($attemptid));
    }

    /**
     * An override that removes the time limit ends the countdown.
     */
    public function test_override_removes_limit(): void {
        [$quiz, $attemptid] = $this->start_attempt(['timelimit' => 600]);
        $this->setAdminUser();
        $this->getDataGenerator()->get_plugin_generator('mod_quiz')->create_override([
            'quiz' => $quiz->id, 'userid' => $this->student->id, 'timelimit' => 0]);
        $this->setUser($this->student);
        $this->assertSame(['timeleft' => -1, 'finished' => false], $this->time_left($attemptid));
    }

    /**
     * An attempt that is no longer in progress is reported as finished.
     */
    public function test_finished_attempt(): void {
        global $DB;
        [, $attemptid] = $this->start_attempt(['timelimit' => 600]);
        $DB->set_field('quiz_attempts', 'state', quiz_attempt::FINISHED, ['id' => $attemptid]);
        $this->assertSame(['timeleft' => -1, 'finished' => true], $this->time_left($attemptid));
    }

    /**
     * Nobody can ask for the attempt of another person, not even a teacher.
     *
     * @dataProvider other_roles
     * @param string $role Role of the person who asks.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('other_roles')]
    public function test_attempt_of_another_user(string $role): void {
        [, $attemptid] = $this->start_attempt(['timelimit' => 600]);
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, $role));
        $this->expectExceptionMessage(get_string('notyourattempt', 'local_quiztimersync'));
        get_time_left::execute($attemptid);
    }

    /**
     * Roles of people who do not own the attempt.
     *
     * @return array
     */
    public static function other_roles(): array {
        return ['learner' => ['student'], 'teacher' => ['editingteacher']];
    }
}
