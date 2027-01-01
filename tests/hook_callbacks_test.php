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

#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
/**
 * Tests for the place and the interval of the synchronisation.
 *
 * @package    local_quiztimersync
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_quiztimersync\hook_callbacks
 */
final class hook_callbacks_test extends \advanced_testcase {
    #[\Override]
    protected function tearDown(): void {
        unset($_GET['attempt']);
        parent::tearDown();
    }

    /**
     * Shows the end of a page and returns the arguments with which the synchronisation starts there.
     *
     * @param string $pagetype Type of the page.
     * @param string $attempt Attempt in the address.
     * @return array|null Attempt id and seconds between two requests, null when it does not start.
     */
    private function started_with(string $pagetype = 'mod-quiz-attempt', string $attempt = '77'): ?array {
        global $OUTPUT, $PAGE;
        $PAGE = new \moodle_page();
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_url('/mod/quiz/attempt.php', ['attempt' => $attempt]);
        $PAGE->set_pagetype($pagetype);
        $OUTPUT = $PAGE->get_renderer('core');
        $_GET['attempt'] = $attempt;
        \core\di::get(\core\hook\manager::class)->dispatch(new before_footer_html_generation($OUTPUT));
        $code = $PAGE->requires->get_end_code();
        if (!preg_match('#local_quiztimersync/sync.*?\.init\(([^)]*)\)#s', $code, $found)) {
            $this->assertStringNotContainsString('quiztimersync', $code);
            return null;
        }
        return array_map('intval', explode(',', $found[1]));
    }

    /**
     * The synchronisation starts on the page of an attempt and nowhere else.
     */
    public function test_pages(): void {
        $this->resetAfterTest();
        $this->assertSame([77, 15], $this->started_with());
        foreach (['mod-quiz-summary', 'mod-quiz-review', 'mod-quiz-view', 'mod-assign-view', 'site-index'] as $pagetype) {
            $this->assertNull($this->started_with($pagetype), $pagetype);
        }
        $this->assertNull($this->started_with(attempt: '0'));
    }

    /**
     * Switched off, the plugin leaves the page alone.
     */
    public function test_switched_off(): void {
        $this->resetAfterTest();
        set_config('enabled', 0, 'local_quiztimersync');
        $this->assertNull($this->started_with());
    }

    /**
     * No entry of an administrator can make the browsers of a full exam ask without a break.
     *
     * @dataProvider intervals
     * @param string $setting Entry in the settings.
     * @param int $expected Seconds between two requests.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('intervals')]
    public function test_interval(string $setting, int $expected): void {
        $this->resetAfterTest();
        set_config('interval', $setting, 'local_quiztimersync');
        $this->assertSame([77, $expected], $this->started_with());
    }

    /**
     * Entries and what becomes of them.
     *
     * @return array
     */
    public static function intervals(): array {
        return [
            'empty' => ['', 15],
            'zero' => ['0', 15],
            'negative' => ['-20', 5],
            'too short' => ['1', 5],
            'shortest' => ['5', 5],
            'one minute' => ['60', 60],
            'longest' => ['3600', 3600],
            'more than a timer of a browser can hold' => ['3000000', 3600],
        ];
    }
}
