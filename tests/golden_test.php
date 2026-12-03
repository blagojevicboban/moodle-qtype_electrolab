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

/**
 * Runs the golden corpus of filter_electrolab through the PHP solver, so that JS and PHP agree (docs/SEMANTICS.md).
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_electrolab\local\dc_simulator
 */
final class golden_test extends \basic_testcase {
    /**
     * Every case of the golden corpus gives the expected result.
     */
    public function test_golden_corpus(): void {
        $files = glob(__DIR__ . '/fixtures/golden-dc/*.json');
        $this->assertGreaterThan(15, count($files));
        foreach ($files as $file) {
            $case = json_decode(file_get_contents($file), true);
            $this->assertEquals($this->canon($case['expected']), $this->canon(dc_simulator::run_case($case)), basename($file));
        }
    }

    /**
     * Sort object keys so that their order never matters.
     *
     * @param mixed $value decoded JSON
     * @return mixed
     */
    private function canon($value) {
        if (is_array($value)) {
            $value = array_map([$this, 'canon'], $value);
            if (!array_is_list($value)) {
                ksort($value);
            }
        }
        return $value;
    }
}
