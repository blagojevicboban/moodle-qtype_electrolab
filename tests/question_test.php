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

namespace qtype_electrolab;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/electrolab/question.php');

/**
 * Unit tests of qtype_electrolab_question: grading by the server, summaries and response handling.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_electrolab_question
 */
final class question_test extends \advanced_testcase {
    /**
     * A question whose Vout must be 2.5 V.
     *
     * @return \qtype_electrolab_question
     */
    private function make_question(): \qtype_electrolab_question {
        $question = new \qtype_electrolab_question();
        $question->startcircuit = json_encode($this->circuit(3000));
        $question->checks = json_encode([
            ['type' => 'dc_measure', 'weight' => 2, 'label' => 'Vout', 'tolerance' => 0.01,
                'expectations' => [['node' => 'vm1', 'metric' => 'voltage', 'expected' => 2.5]]],
            ['type' => 'max_parts', 'max' => 5],
        ]);
        return $question;
    }

    /**
     * A divider of 3 kOhm and a second resistor, with a voltmeter across the second one.
     *
     * @param float $r2 resistance of R2
     * @return array
     */
    private function circuit(float $r2): array {
        return ['schema' => 'electrolab-v1', 'nodes' => [
            ['id' => 'v1', 'type' => 'VOLTAGE_SOURCE', 'props' => ['voltage' => 10]],
            ['id' => 'r1', 'type' => 'RESISTOR', 'props' => ['resistance' => 3000]],
            ['id' => 'r2', 'type' => 'RESISTOR', 'props' => ['resistance' => $r2]],
            ['id' => 'vm1', 'type' => 'VOLTMETER'],
            ['id' => 'gnd', 'type' => 'GROUND'],
        ], 'wires' => [
            ['id' => 'w1', 'from' => 'v1:p', 'to' => 'r1:a'], ['id' => 'w2', 'from' => 'r1:b', 'to' => 'r2:a'],
            ['id' => 'w3', 'from' => 'r2:b', 'to' => 'v1:n'], ['id' => 'w4', 'from' => 'v1:n', 'to' => 'gnd:gnd'],
            ['id' => 'w5', 'from' => 'r2:a', 'to' => 'vm1:p'], ['id' => 'w6', 'from' => 'r2:b', 'to' => 'vm1:n'],
        ]];
    }

    /**
     * The student's claim is irrelevant: only the circuit counts.
     */
    public function test_grade_response_is_recomputed(): void {
        $question = $this->make_question();
        [$fraction, $state] = $question->grade_response(['answer' => json_encode($this->circuit(1000))]);
        $this->assertEquals(1.0, $fraction);
        $this->assertSame(\question_state::$gradedright, $state);
        [$fraction, $state] = $question->grade_response(['answer' => json_encode($this->circuit(3000))]);
        $this->assertEqualsWithDelta(1 / 3, $fraction, 1e-9);
        $this->assertSame(\question_state::$gradedpartial, $state);
        $forged = $this->circuit(3000);
        $forged['grade'] = ['fraction' => 1];
        [$fraction] = $question->grade_response(['answer' => json_encode($forged)]);
        $this->assertEqualsWithDelta(1 / 3, $fraction, 1e-9);
    }

    /**
     * Complete and incomplete responses.
     */
    public function test_complete_response(): void {
        $question = $this->make_question();
        $this->assertFalse($question->is_complete_response([]));
        $this->assertFalse($question->is_complete_response(['answer' => 'x']));
        $this->assertTrue($question->is_complete_response(['answer' => json_encode($this->circuit(1000))]));
        $this->assertNotEmpty($question->get_validation_error(['answer' => '']));
        $this->assertSame('', $question->get_validation_error(['answer' => json_encode($this->circuit(1000))]));
        $this->assertTrue($question->is_same_response(['answer' => 'a'], ['answer' => 'a']));
        $this->assertFalse($question->is_same_response(['answer' => 'a'], ['answer' => 'b']));
    }

    /**
     * Summaries are readable text.
     */
    public function test_summaries(): void {
        $question = $this->make_question();
        $answer = json_encode($this->circuit(1000));
        $this->assertStringContainsString('2 of 2', $question->summarise_response(['answer' => $answer]));
        $this->assertSame('Vout; Maximum number of components', $question->get_right_answer_summary());
        $this->assertSame([], $question->get_correct_response());
    }
}
