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

use qtype_electrolab\local\dc_simulator;
use qtype_electrolab\local\verifier;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');

/**
 * Every question of the sample banks in examples/ imports, saves, and can be solved.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_electrolab
 */
final class examples_test extends \advanced_testcase {
    /**
     * The XML files of the banks.
     *
     * @return array[] file name relative to examples/ by itself
     */
    public static function bank_provider(): array {
        $cases = [];
        foreach (glob(__DIR__ . '/../examples/*/*.xml') as $path) {
            $file = basename(dirname($path)) . '/' . basename($path);
            $cases[$file] = [$file];
        }
        return $cases;
    }

    /**
     * Import one bank: the reference solution of each question earns full marks and the starting circuit does not.
     *
     * @dataProvider bank_provider
     * @param string $file bank relative to examples/
     */
    public function test_bank(string $file): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $category = $this->getDataGenerator()->get_plugin_generator('core_question')->create_question_category();
        $solutions = json_decode(file_get_contents(__DIR__ . '/fixtures/examples/solutions.json'), false)->$file;

        $questions = (new \qformat_xml())->readquestions(file(__DIR__ . '/../examples/' . $file));
        $questions = array_filter($questions, static fn($q) => $q->qtype !== 'category');
        $this->assertCount(count((array) $solutions), $questions);
        $this->assertGreaterThanOrEqual(5, count($questions));

        foreach ($questions as $question) {
            $name = $question->name;
            $start = json_decode($question->startcircuit, true);
            $this->assertNull(dc_simulator::validate($start), $name);
            $this->assertNull(verifier::validate_meta($start), $name);
            $this->assertNull(verifier::validate_checks(json_decode($question->checks, true), $start), $name);

            $question->category = $category->id . ',' . $category->contextid;
            $question->context = \context::instance_by_id($category->contextid);
            $saved = \question_bank::get_qtype('electrolab')->save_question(
                (object) ['category' => $category->id, 'qtype' => 'electrolab'],
                $question
            );
            $loaded = \question_bank::load_question($saved->id);

            [$fraction] = $loaded->grade_response(['answer' => json_encode($solutions->$name)]);
            $this->assertEqualsWithDelta(1.0, $fraction, 1e-9, $name);
            [$fraction] = $loaded->grade_response(['answer' => $loaded->startcircuit]);
            $this->assertLessThan(1.0, $fraction, $name);
        }
    }
}
