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
 * Test helpers for the ElectroLab question type.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Test helper class for qtype_electrolab.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_electrolab_test_helper extends question_test_helper {
    /**
     * List of available test question templates.
     *
     * @return string[]
     */
    public function get_test_questions(): array {
        return ['divider'];
    }

    /**
     * Starting circuit JSON for the voltage divider template.
     *
     * @return string
     */
    private static function divider_circuit(): string {
        return json_encode([
            'schema' => 'electrolab-v1',
            'meta' => ['title' => 'Voltage divider'],
            'nodes' => [
                ['id' => 'v1', 'type' => 'VOLTAGE_SOURCE', 'label' => 'V1', 'x' => 40, 'y' => 120, 'locked' => true,
                    'props' => ['voltage' => 10]],
                ['id' => 'r1', 'type' => 'RESISTOR', 'label' => 'R1', 'x' => 160, 'y' => 40, 'locked' => true,
                    'props' => ['resistance' => 3000]],
                ['id' => 'r2', 'type' => 'RESISTOR', 'label' => 'R2', 'x' => 300, 'y' => 40, 'props' => ['resistance' => 3000]],
                ['id' => 'vm1', 'type' => 'VOLTMETER', 'label' => 'Vout', 'x' => 310, 'y' => 140, 'locked' => true],
                ['id' => 'gnd', 'type' => 'GROUND', 'x' => 180, 'y' => 200, 'locked' => true],
            ],
            'wires' => [
                ['id' => 'w1', 'from' => 'v1:p', 'to' => 'r1:a', 'locked' => true],
                ['id' => 'w2', 'from' => 'r1:b', 'to' => 'r2:a', 'locked' => true],
                ['id' => 'w3', 'from' => 'r2:b', 'to' => 'v1:n', 'locked' => true],
                ['id' => 'w4', 'from' => 'v1:n', 'to' => 'gnd:gnd', 'locked' => true],
                ['id' => 'w5', 'from' => 'r2:a', 'to' => 'vm1:p', 'locked' => true],
                ['id' => 'w6', 'from' => 'r2:b', 'to' => 'vm1:n', 'locked' => true],
            ],
        ]);
    }

    /**
     * Checks JSON for the voltage divider template: Vout must be 2.5 V.
     *
     * @return string
     */
    private static function divider_checks(): string {
        return json_encode([
            [
                'type' => 'dc_measure',
                'weight' => 1,
                'label' => 'Vout is 2.5 V',
                'tolerance' => 0.01,
                'expectations' => [['node' => 'vm1', 'metric' => 'voltage', 'expected' => 2.5]],
            ],
        ]);
    }

    /**
     * Makes a qtype_electrolab_question instance for unit tests.
     *
     * @return qtype_electrolab_question
     */
    public function make_electrolab_question_divider(): qtype_electrolab_question {
        question_bank::load_question_definition_classes('electrolab');
        $q = new qtype_electrolab_question();
        test_question_maker::initialise_a_question($q);
        $q->name = 'ElectroLab voltage divider';
        $q->questiontext = 'Choose R2 so that the voltmeter reads 2.5 V.';
        $q->generalfeedback = 'R2 must be 1 kOhm.';
        $q->startcircuit = self::divider_circuit();
        $q->checks = self::divider_checks();
        $q->showanalyzer = 1;
        $q->qtype = question_bank::get_qtype('electrolab');
        test_question_maker::set_standard_combined_feedback_fields($q);
        return $q;
    }

    /**
     * Gets question form data for Behat question generator.
     *
     * @return stdClass
     */
    public function get_electrolab_question_form_data_divider(): stdClass {
        $form = new stdClass();
        $form->name = 'ElectroLab voltage divider';
        $form->questiontext = ['text' => 'Choose R2 so that the voltmeter reads 2.5 V.', 'format' => FORMAT_HTML];
        $form->defaultmark = 1.0;
        $form->generalfeedback = ['text' => 'R2 must be 1 kOhm.', 'format' => FORMAT_HTML];
        $form->startcircuit = self::divider_circuit();
        $form->checks = self::divider_checks();
        $form->showanalyzer = 1;
        $form->status = \core_question\local\bank\question_version_status::QUESTION_STATUS_READY;
        test_question_maker::set_standard_combined_feedback_form_data($form);
        return $form;
    }
}
