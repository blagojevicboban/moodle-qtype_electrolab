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
 * Editing form for ElectroLab questions.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_electrolab\local\dc_simulator;
use qtype_electrolab\local\verifier;

/**
 * ElectroLab question editing form: the starting circuit, the checks and the test builder.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_electrolab_edit_form extends question_edit_form {
    /**
     * Add the ElectroLab fields.
     *
     * @param MoodleQuickForm $mform
     */
    protected function definition_inner($mform) {
        global $PAGE;
        $PAGE->requires->js_call_amd('qtype_electrolab/edit', 'init');

        $mform->addElement('header', 'electrolabheader', get_string('electrolabheader', 'qtype_electrolab'));
        $mform->addElement('html', html_writer::div('', 'qtype-electrolab-builder', ['id' => 'qtype-electrolab-builder']));
        $mform->addElement(
            'textarea',
            'startcircuit',
            get_string('startcircuit', 'qtype_electrolab'),
            ['rows' => 8, 'cols' => 70, 'class' => 'text-monospace']
        );
        $mform->setType('startcircuit', PARAM_RAW);
        $mform->addHelpButton('startcircuit', 'startcircuit', 'qtype_electrolab');
        $mform->addElement(
            'textarea',
            'checks',
            get_string('checks', 'qtype_electrolab'),
            ['rows' => 10, 'cols' => 70, 'class' => 'text-monospace']
        );
        $mform->setType('checks', PARAM_RAW);
        $mform->setDefault('checks', '[]');
        $mform->addHelpButton('checks', 'checks', 'qtype_electrolab');
        $mform->addElement('advcheckbox', 'showanalyzer', get_string('showanalyzer', 'qtype_electrolab'));
        $mform->addHelpButton('showanalyzer', 'showanalyzer', 'qtype_electrolab');

        $mform->addElement(
            'advcheckbox',
            'aihints',
            get_string('aihints', 'qtype_electrolab'),
            get_string('aihints_desc', 'qtype_electrolab')
        );
        $mform->addHelpButton('aihints', 'aihints', 'qtype_electrolab');
        $mform->setDefault('aihints', 0);

        $this->add_combined_feedback_fields(true);
        $this->add_interactive_settings(true, true);
    }

    /**
     * Fill the feedback and hint editors with the saved texts.
     *
     * @param object $question
     * @return object
     */
    protected function data_preprocessing($question) {
        $question = parent::data_preprocessing($question);
        $question = $this->data_preprocessing_combined_feedback($question, true);
        return $this->data_preprocessing_hints($question, true, true);
    }

    /**
     * Validate the circuit and the checks.
     *
     * @param array $fromform
     * @param array $files
     * @return array errors by field
     */
    public function validation($fromform, $files) {
        $errors = parent::validation($fromform, $files);
        $start = json_decode($fromform['startcircuit'] ?? '', true);
        $code = dc_simulator::validate($start);
        if (strlen($fromform['startcircuit'] ?? '') > dc_simulator::MAX_BYTES) {
            $errors['startcircuit'] = get_string('error_answer_size', 'qtype_electrolab');
        } else if ($code !== null) {
            $errors['startcircuit'] = get_string('error_circuit', 'qtype_electrolab', $code);
        }
        $checks = json_decode($fromform['checks'] ?? '', true);
        $metaerror = $code === null ? verifier::validate_meta($start) : null;
        if ($metaerror !== null) {
            $errors['startcircuit'] = get_string($metaerror['key'], 'qtype_electrolab', $metaerror['a']);
        }
        $error = verifier::validate_checks($checks, is_array($start) ? $start : null);
        if ($error !== null) {
            $errors['checks'] = get_string($error['key'], 'qtype_electrolab', $error['a']);
        } else if (empty($fromform['showanalyzer']) && verifier::needs_analyzer($checks)) {
            $errors['showanalyzer'] = get_string('error_table_analyzer', 'qtype_electrolab');
        }
        return $errors;
    }

    /**
     * Question type identifier.
     *
     * @return string
     */
    public function qtype(): string {
        return 'electrolab';
    }
}
