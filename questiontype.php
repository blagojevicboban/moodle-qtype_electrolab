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
 * ElectroLab question type class.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');

/**
 * The ElectroLab circuit question type.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_electrolab extends question_type {
    /**
     * Extra database fields stored in qtype_electrolab_options.
     *
     * @return array
     */
    public function extra_question_fields(): array {
        return [
            'qtype_electrolab_options',
            'startcircuit',
            'checks',
            'showanalyzer',
            'correctfeedback',
            'correctfeedbackformat',
            'partiallycorrectfeedback',
            'partiallycorrectfeedbackformat',
            'incorrectfeedback',
            'incorrectfeedbackformat',
            'shownumcorrect',
            'aihints',
        ];
    }

    /**
     * Save question options including combined feedback.
     *
     * @param object $question
     * @return object
     */
    public function save_question_options($question) {
        global $DB;
        $context = $question->context;
        $options = $DB->get_record('qtype_electrolab_options', ['questionid' => $question->id]);
        if (!$options) {
            $options = new stdClass();
            $options->questionid = $question->id;
            $options->id = $DB->insert_record('qtype_electrolab_options', $options);
        }

        $options->startcircuit = $question->startcircuit ?? '';
        $options->checks = $question->checks ?? '[]';
        $options->showanalyzer = !empty($question->showanalyzer) ? 1 : 0;
        $options->aihints = !empty($question->aihints) ? 1 : 0;
        $options = $this->save_combined_feedback_helper($options, $question, $context, true);
        $DB->update_record('qtype_electrolab_options', $options);
        $this->save_hints($question, true);
        return $options;
    }

    /**
     * Write the circuit, the checks and the combined feedback of a question to Moodle XML.
     *
     * Core's default expects a question type with answers, so the export is written here.
     *
     * @param object $question question data
     * @param qformat_xml $format XML format
     * @param mixed $extra unused
     * @return string
     */
    public function export_to_xml($question, qformat_xml $format, $extra = null) {
        $output = '';
        foreach (['startcircuit', 'checks'] as $field) {
            $output .= "    <{$field}>
      " . $format->writetext($question->options->$field) . "    </{$field}>
";
        }
        $output .= '    <showanalyzer>' . (int) $question->options->showanalyzer . "</showanalyzer>
";
        $output .= '    <aihints>' . (int) $question->options->aihints . "</aihints>\n";
        return $output . $format->write_combined_feedback($question->options, $question->id, $question->contextid);
    }

    /**
     * Read an ElectroLab question from Moodle XML.
     *
     * @param array $data parsed XML of one question
     * @param object|null $question unused
     * @param qformat_xml $format XML format
     * @param mixed $extra unused
     * @return object|false question form data, or false when the XML is of another type
     */
    public function import_from_xml($data, $question, qformat_xml $format, $extra = null) {
        if (($data['@']['type'] ?? '') !== $this->name()) {
            return false;
        }
        $question = $format->import_headers($data);
        $question->qtype = $this->name();
        foreach (['startcircuit' => '', 'checks' => '[]'] as $field => $default) {
            $question->$field = $format->getpath($data, ['#', $field, 0, '#', 'text', 0, '#'], $default, true);
        }
        $question->showanalyzer = (int) $format->getpath($data, ['#', 'showanalyzer', 0, '#'], 0);
        $question->aihints = (int) $format->getpath($data, ['#', 'aihints', 0, '#'], 0);
        $format->import_combined_feedback($question, $data, true);
        $format->import_hints($question, $data, true, false, $format->get_format($question->questiontextformat));
        return $question;
    }

    /**
     * Move the files of the question to another context.
     *
     * @param int $questionid question id
     * @param int $oldcontextid old context id
     * @param int $newcontextid new context id
     */
    public function move_files($questionid, $oldcontextid, $newcontextid) {
        parent::move_files($questionid, $oldcontextid, $newcontextid);
        $this->move_files_in_combined_feedback($questionid, $oldcontextid, $newcontextid);
        $this->move_files_in_hints($questionid, $oldcontextid, $newcontextid);
    }

    /**
     * Delete the files of the question.
     *
     * @param int $questionid question id
     * @param int $contextid context id
     */
    protected function delete_files($questionid, $contextid) {
        parent::delete_files($questionid, $contextid);
        $this->delete_files_in_combined_feedback($questionid, $contextid);
        $this->delete_files_in_hints($questionid, $contextid);
    }

    /**
     * Populate question instance fields from question data.
     *
     * @param question_definition $question
     * @param object $questiondata
     */
    protected function initialise_question_instance(question_definition $question, $questiondata) {
        parent::initialise_question_instance($question, $questiondata);
        $this->initialise_combined_feedback($question, $questiondata, true);
    }
}
