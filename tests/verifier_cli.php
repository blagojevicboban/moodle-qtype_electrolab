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
 * Runs tests/verifier_test.php without Moodle (a tiny stand-in for the few PHPUnit assertions it uses):
 * php tests/verifier_cli.php
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:disable moodle.Files.MoodleInternal.MoodleInternalGlobalState
// phpcs:disable moodle.Files.RequireLogin
// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses
// phpcs:disable moodle.NamingConventions.ValidFunctionName.LowercaseMethod

namespace {
    require_once(__DIR__ . '/../classes/local/semi_models.php');
    require_once(__DIR__ . '/../classes/local/opamp_model.php');
    require_once(__DIR__ . '/../classes/local/regulator_model.php');
    require_once(__DIR__ . '/../classes/local/part_models.php');
    require_once(__DIR__ . '/../classes/local/dependent_sources.php');
    require_once(__DIR__ . '/../classes/local/three_phase.php');
    require_once(__DIR__ . '/../classes/local/faults.php');
    require_once(__DIR__ . '/../classes/local/thyristor_model.php');
    require_once(__DIR__ . '/../classes/local/opto_model.php');
    require_once(__DIR__ . '/../classes/local/logic_model.php');
    require_once(__DIR__ . '/../classes/local/instruments.php');
    require_once(__DIR__ . '/../classes/local/dc_simulator.php');
    require_once(__DIR__ . '/../classes/local/tran_simulator.php');
    require_once(__DIR__ . '/../classes/local/ac_simulator.php');
    require_once(__DIR__ . '/../classes/local/dcsweep_simulator.php');
    require_once(__DIR__ . '/../classes/local/verifier.php');

    /**
     * Minimal replacement of basic_testcase.
     */
    abstract class basic_testcase {
        /** @var int Number of assertions made. */
        public static int $count = 0;

        /**
         * Fail unless the values are equal.
         *
         * @param mixed $expected
         * @param mixed $actual
         */
        public function assertEquals($expected, $actual): void {
            self::$count++;
            if ($expected != $actual) {
                throw new Exception('expected ' . json_encode($expected) . ' got ' . json_encode($actual));
            }
        }

        /**
         * Fail unless the values are identical.
         *
         * @param mixed $expected
         * @param mixed $actual
         */
        public function assertSame($expected, $actual): void {
            self::$count++;
            if ($expected !== $actual) {
                throw new Exception('expected ' . json_encode($expected) . ' got ' . json_encode($actual));
            }
        }

        /**
         * Fail unless the values differ by at most delta.
         *
         * @param float $expected
         * @param float $actual
         * @param float $delta
         */
        public function assertEqualsWithDelta($expected, $actual, $delta): void {
            self::$count++;
            if (abs($expected - $actual) > $delta) {
                throw new Exception("expected $expected got $actual");
            }
        }

        /**
         * Fail unless the value is null.
         *
         * @param mixed $value
         */
        public function assertNull($value): void {
            self::$count++;
            if ($value !== null) {
                throw new Exception('expected null got ' . json_encode($value));
            }
        }

        /**
         * Fail unless the value is true.
         *
         * @param mixed $value
         */
        public function assertTrue($value): void {
            self::$count++;
            if ($value !== true) {
                throw new Exception('expected true');
            }
        }

        /**
         * Fail unless the value is false.
         *
         * @param mixed $value
         */
        public function assertFalse($value): void {
            self::$count++;
            if ($value !== false) {
                throw new Exception('expected false');
            }
        }
    }
}

namespace {
    require_once(__DIR__ . '/verifier_test.php');
    $class = new ReflectionClass(\qtype_electrolab\verifier_test::class);
    $failed = 0;
    $run = 0;
    foreach ($class->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        if (strpos($method->getName(), 'test_') !== 0) {
            continue;
        }
        $run++;
        try {
            $method->invoke(new \qtype_electrolab\verifier_test());
        } catch (Throwable $e) {
            $failed++;
            echo 'FAIL ' . $method->getName() . ': ' . $e->getMessage() . "\n";
        }
    }
    echo ($run - $failed) . "/$run tests passed, " . basic_testcase::$count . " assertions\n";
    exit($failed ? 1 : 0);
}
