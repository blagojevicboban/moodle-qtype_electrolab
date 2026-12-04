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
use qtype_electrolab\local\tran_simulator;
use qtype_electrolab\local\ac_simulator;
use qtype_electrolab\local\dcsweep_simulator;

/**
 * Runs the golden corpus of filter_electrolab through the PHP solver, so that JS and PHP agree (docs/SEMANTICS.md).
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_electrolab\local\dc_simulator
 * @covers     \qtype_electrolab\local\tran_simulator
 * @covers     \qtype_electrolab\local\ac_simulator
 * @covers     \qtype_electrolab\local\dcsweep_simulator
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
     * Every semiconductor case gives the expected result within 1e-9 absolute plus 1e-5 relative.
     */
    public function test_golden_semiconductors(): void {
        $files = glob(__DIR__ . '/fixtures/golden-semi/*.json');
        $this->assertGreaterThan(30, count($files));
        foreach ($files as $file) {
            $case = json_decode(file_get_contents($file), true);
            $this->assert_near($case['expected'], dc_simulator::run_case($case), basename($file));
        }
    }

    /**
     * Every fault injection case gives the expected result within 1e-9 absolute plus 1e-5 relative.
     */
    public function test_golden_faults(): void {
        $files = glob(__DIR__ . '/fixtures/golden-fault/*.json');
        $this->assertGreaterThan(20, count($files));
        foreach ($files as $file) {
            $case = json_decode(file_get_contents($file), true);
            $this->assert_near($case['expected'], dc_simulator::run_case($case), basename($file));
        }
    }

    /**
     * Every transient case gives the expected samples within 1e-9 absolute plus 1e-5 relative.
     */
    public function test_golden_transients(): void {
        $files = glob(__DIR__ . '/fixtures/golden-tran/*.json');
        $this->assertGreaterThan(20, count($files));
        foreach ($files as $file) {
            $case = json_decode(file_get_contents($file), true);
            $this->assert_near($case['expected'], tran_simulator::run_case($case), basename($file));
        }
    }

    /**
     * Every AC case (phasors, powers, sweeps) gives the expected result within 1e-9 absolute plus 1e-5 relative.
     */
    public function test_golden_ac(): void {
        $files = glob(__DIR__ . '/fixtures/golden-ac/*.json');
        $this->assertGreaterThan(18, count($files));
        foreach ($files as $file) {
            $case = json_decode(file_get_contents($file), true);
            $this->assert_near($case['expected'], ac_simulator::run_case($case), basename($file));
        }
    }

    /**
     * Every power supply case (regulators and transformers in transients) gives the expected result within the tolerance.
     */
    public function test_golden_power(): void {
        $files = glob(__DIR__ . '/fixtures/golden-power/*.json');
        $this->assertGreaterThan(15, count($files));
        foreach ($files as $file) {
            $case = json_decode(file_get_contents($file), true);
            $actual = isset($case['run']['tstop']) ? tran_simulator::run_case($case) : dc_simulator::run_case($case);
            $this->assert_near($case['expected'], $actual, basename($file));
        }
    }

    /**
     * Golden corpus of the real generator, temperature, coil geometry and autotransformer.
     */
    public function test_golden_parts(): void {
        $files = glob(__DIR__ . '/fixtures/golden-parts/*.json');
        $this->assertGreaterThan(20, count($files));
        foreach ($files as $file) {
            $case = json_decode(file_get_contents($file), true);
            $actual = isset($case['run']['tstop']) ? tran_simulator::run_case($case)
                : (($case['run']['type'] ?? '') === 'point' ? ac_simulator::run_case($case) : dc_simulator::run_case($case));
            $this->assert_near($case['expected'], $actual, basename($file));
        }
    }

    /**
     * Golden corpus of the dependent sources.
     */
    public function test_golden_dependent(): void {
        $files = glob(__DIR__ . '/fixtures/golden-dependent/*.json');
        $this->assertGreaterThan(10, count($files));
        foreach ($files as $file) {
            $case = json_decode(file_get_contents($file), true);
            $actual = isset($case['run']['tstop']) ? tran_simulator::run_case($case)
                : (($case['run']['type'] ?? '') === 'point' ? ac_simulator::run_case($case) : dc_simulator::run_case($case));
            $this->assert_near($case['expected'], $actual, basename($file));
        }
    }

    /**
     * Golden corpus of the DC sweep.
     */
    public function test_golden_sweep(): void {
        $files = glob(__DIR__ . '/fixtures/golden-sweep/*.json');
        $this->assertGreaterThan(20, count($files));
        foreach ($files as $file) {
            $case = json_decode(file_get_contents($file), true);
            $this->assert_near($case['expected'], dcsweep_simulator::run_case($case), basename($file));
        }
    }

    /**
     * Golden corpus of the junction field-effect transistors and the diode test.
     */
    public function test_golden_jfet(): void {
        $files = glob(__DIR__ . '/fixtures/golden-jfet/*.json');
        $this->assertGreaterThan(20, count($files));
        foreach ($files as $file) {
            $case = json_decode(file_get_contents($file), true);
            $actual = ($case['run']['type'] ?? '') === 'point' ? ac_simulator::run_case($case) : dc_simulator::run_case($case);
            $this->assert_near($case['expected'], $actual, basename($file));
        }
    }

    /**
     * Golden corpus of the thyristor, triac and diac.
     */
    public function test_golden_thyristors(): void {
        $files = glob(__DIR__ . '/fixtures/golden-thy/*.json');
        $this->assertGreaterThan(20, count($files));
        $runners = ['point' => ac_simulator::class, 'tran' => tran_simulator::class];
        foreach ($files as $file) {
            $case = json_decode(file_get_contents($file), true);
            $runner = $runners[$case['run']['type'] ?? ''] ?? dc_simulator::class;
            $this->assert_near($case['expected'], $runner::run_case($case), basename($file));
        }
    }

    /**
     * Golden corpus of the optoelectronic parts.
     */
    public function test_golden_optoelectronics(): void {
        $files = glob(__DIR__ . '/fixtures/golden-opto/*.json');
        $this->assertGreaterThan(18, count($files));
        foreach ($files as $file) {
            $case = json_decode(file_get_contents($file), true);
            $actual = ($case['run']['type'] ?? '') === 'point' ? ac_simulator::run_case($case) : dc_simulator::run_case($case);
            $this->assert_near($case['expected'], $actual, basename($file));
        }
    }

    /**
     * Golden corpus of the measuring instruments.
     */
    public function test_golden_instruments(): void {
        $files = glob(__DIR__ . '/fixtures/golden-instr/*.json');
        $this->assertGreaterThan(20, count($files));
        $runners = ['point' => ac_simulator::class, 'lcr' => ac_simulator::class, 'tran' => tran_simulator::class];
        foreach ($files as $file) {
            $case = json_decode(file_get_contents($file), true);
            $runner = $runners[$case['run']['type'] ?? ''] ?? dc_simulator::class;
            $this->assert_near($case['expected'], $runner::run_case($case), basename($file));
        }
    }

    /**
     * Golden corpus of the logic gate.
     */
    public function test_golden_logic(): void {
        $files = glob(__DIR__ . '/fixtures/golden-logic/*.json');
        $this->assertGreaterThan(20, count($files));
        $runners = ['point' => ac_simulator::class, 'tran' => tran_simulator::class];
        foreach ($files as $file) {
            $case = json_decode(file_get_contents($file), true);
            $runner = $runners[$case['run']['type'] ?? ''] ?? dc_simulator::class;
            $this->assert_near($case['expected'], $runner::run_case($case), basename($file));
        }
    }

    /**
     * Compare decoded JSON, allowing numbers a small tolerance.
     *
     * @param mixed $expected expected value
     * @param mixed $actual actual value
     * @param string $where path for the failure message
     */
    private function assert_near($expected, $actual, string $where): void {
        if (is_array($expected)) {
            $this->assertIsArray($actual, $where);
            $this->assertEqualsCanonicalizing(array_keys($expected), array_keys($actual), $where);
            foreach ($expected as $key => $value) {
                $this->assert_near($value, $actual[$key], $where . '.' . $key);
            }
        } else if (is_int($expected) || is_float($expected)) {
            $this->assertEqualsWithDelta($expected, $actual, 1e-9 + 1e-5 * abs($expected), $where);
        } else {
            $this->assertSame($expected, $actual, $where);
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
