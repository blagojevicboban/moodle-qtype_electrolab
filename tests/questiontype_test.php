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
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');
require_once($CFG->dirroot . '/question/type/electrolab/questiontype.php');

/**
 * Unit tests of the question type: saving a question and moving it through Moodle XML.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_electrolab
 */
final class questiontype_test extends \advanced_testcase {
    /**
     * A saved question keeps its circuit, checks, feedback and hints through an XML export and import.
     */
    public function test_xml_round_trip(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        $created = $generator->create_question('electrolab', 'divider', [
            'category' => $category->id,
            'hint' => [['text' => 'Use the divider rule.', 'format' => FORMAT_HTML]],
            'hintclearwrong' => [0],
            'hintshownumcorrect' => [1],
        ]);
        $saved = \question_bank::load_question_data($created->id);
        $this->assertCount(1, $saved->hints);

        $format = new \qformat_xml();
        $xml = $format->writequestion($saved);
        $this->assertStringContainsString('<startcircuit>', $xml);

        $questions = (new \qformat_xml())->readquestions(explode("\n", '<quiz>' . $xml . '</quiz>'));
        $this->assertCount(1, $questions);
        $question = reset($questions);
        $this->assertSame('electrolab', $question->qtype);
        $this->assertSame($saved->options->startcircuit, $question->startcircuit);
        $this->assertSame($saved->options->checks, $question->checks);
        $this->assertEquals(1, $question->showanalyzer);
        $this->assertSame($saved->options->correctfeedback, $question->correctfeedback['text']);
        $this->assertCount(1, $question->hint);

        // The imported data can be saved again as a new question that grades the same.
        $question->category = $category->id . ',' . $category->contextid;
        $question->context = \context::instance_by_id($category->contextid);
        $question->createdby = $question->modifiedby = get_admin()->id;
        $question->status = \core_question\local\bank\question_version_status::QUESTION_STATUS_READY;
        $new = \question_bank::get_qtype('electrolab')->save_question((object) ['category' => $category->id,
            'qtype' => 'electrolab'], $question);
        $loaded = \question_bank::load_question($new->id);
        $this->assertSame($saved->options->checks, $loaded->checks);
        $this->assertCount(1, $loaded->hints);
    }
}
