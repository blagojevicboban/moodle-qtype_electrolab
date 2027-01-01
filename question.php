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
 * ElectroLab question definition class.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/type/questionbase.php');

use qtype_electrolab\local\verifier;

/**
 * A question in which the student builds, completes or repairs an electric circuit.
 *
 * The answer is only the circuit JSON; the grade is always recomputed here by the verifier.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_electrolab_question extends question_graded_automatically {
    /** @var string The electrolab-v1 circuit the student starts from (locked parts, constraints). */
    public $startcircuit = '';
    /** @var string JSON array of weighted checks. */
    public $checks = '[]';
    /** @var int Whether the truth table and expressions are shown to the student. */
    public $showanalyzer = 0;
    /** @var string Feedback for a fully correct response. */
    public $correctfeedback;
    /** @var int Format of correct feedback. */
    public $correctfeedbackformat;
    /** @var string Feedback for a partially correct response. */
    public $partiallycorrectfeedback;
    /** @var int Format of partially correct feedback. */
    public $partiallycorrectfeedbackformat;
    /** @var string Feedback for an incorrect response. */
    public $incorrectfeedback;
    /** @var int Format of incorrect feedback. */
    public $incorrectfeedbackformat;
    /** @var int Whether to show the number of correct parts. */
    public $shownumcorrect;

    /** @var int|bool May students ask the Lab Tutor for hints on this question. */
    public $aihints = 0;

    /**
     * The starting circuit as an array.
     *
     * @return array
     */
    public function get_template(): array {
        $template = json_decode($this->startcircuit ?: '[]', true);
        return is_array($template) ? $template : [];
    }

    /**
     * The checks as an array.
     *
     * @return array
     */
    public function get_checks(): array {
        $checks = json_decode($this->checks ?: '[]', true);
        return is_array($checks) ? $checks : [];
    }

    /**
     * Grade a response with the verifier.
     *
     * @param string $answer circuit JSON
     * @return array verifier report
     */
    public function verify(string $answer): array {
        return verifier::grade($this->get_template(), $this->get_checks(), $answer);
    }

    /**
     * Expected response variable: the circuit JSON.
     *
     * @return array
     */
    public function get_expected_data(): array {
        return ['answer' => PARAM_RAW];
    }

    /**
     * Is the response a circuit?
     *
     * @param array $response
     * @return bool
     */
    public function is_complete_response(array $response): bool {
        $answer = $response['answer'] ?? '';
        if (!is_string($answer) || $answer === '') {
            return false;
        }
        $decoded = json_decode($answer, true);
        return is_array($decoded) && ($decoded['schema'] ?? '') === 'electrolab-v1';
    }

    /**
     * Validation message for an incomplete response.
     *
     * @param array $response
     * @return string
     */
    public function get_validation_error(array $response): string {
        return $this->is_complete_response($response) ? '' : get_string('pleasebuildcircuit', 'qtype_electrolab');
    }

    /**
     * Are two responses the same?
     *
     * @param array $prevresponse
     * @param array $newresponse
     * @return bool
     */
    public function is_same_response(array $prevresponse, array $newresponse): bool {
        return ($prevresponse['answer'] ?? '') === ($newresponse['answer'] ?? '');
    }

    /**
     * Grade the response on the server, with partial credit by the weights of the checks.
     *
     * @param array $response
     * @return array [fraction, state]
     */
    public function grade_response(array $response): array {
        if (!$this->is_complete_response($response)) {
            return [0.0, question_state::$gradedwrong];
        }
        $fraction = $this->verify($response['answer'])['fraction'];
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }

    /**
     * Plain-text summary of the response.
     *
     * @param array $response
     * @return string
     */
    public function summarise_response(array $response): string {
        if (!$this->is_complete_response($response)) {
            return get_string('noresponse', 'qtype_electrolab');
        }
        $report = $this->verify($response['answer']);
        if ($report['error'] !== null) {
            return get_string($report['error']['key'], 'qtype_electrolab', $report['error']['a']);
        }
        $passed = count(array_filter($report['results'], fn($r) => $r['passed']));
        return get_string('summary', 'qtype_electrolab', [
            'parts' => $report['parts'],
            'passed' => $passed,
            'total' => count($report['results']),
            'percent' => round($report['fraction'] * 100),
        ]);
    }

    /**
     * The labels of the checks.
     *
     * @return string
     */
    public function get_right_answer_summary(): string {
        $labels = [];
        foreach ($this->get_checks() as $check) {
            $labels[] = $check['label'] ?? get_string('check_' . $check['type'], 'qtype_electrolab');
        }
        return implode('; ', $labels);
    }

    /**
     * There is no single correct circuit.
     *
     * @return array
     */
    public function get_correct_response(): array {
        return [];
    }

    /**
     * Allow the files of the combined feedback and of the hints to be shown.
     *
     * @param question_attempt $qa
     * @param question_display_options $options
     * @param string $component
     * @param string $filearea
     * @param array $args
     * @param bool $forcedownload
     * @return bool
     */
    public function check_file_access($qa, $options, $component, $filearea, $args, $forcedownload) {
        if ($component == 'question' && in_array($filearea, ['correctfeedback', 'partiallycorrectfeedback', 'incorrectfeedback'])) {
            return $this->check_combined_feedback_file_access($qa, $options, $filearea, $args);
        }
        if ($component == 'question' && $filearea == 'hint') {
            return $this->check_hint_file_access($qa, $options, $args);
        }
        return parent::check_file_access($qa, $options, $component, $filearea, $args, $forcedownload);
    }
}
