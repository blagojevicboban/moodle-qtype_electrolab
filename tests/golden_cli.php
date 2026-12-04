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
 * Command line runner of the golden corpus, without Moodle: php tests/golden_cli.php [corpus directory].
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Moodle code-checker: this script is a CLI tool outside Moodle.
// phpcs:disable moodle.Files.MoodleInternal.MoodleInternalGlobalState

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

$dir = $argv[1] ?? __DIR__ . '/../../moodle-filter_electrolab/tests/fixtures/golden-dc';
$files = glob($dir . '/*.json');
sort($files);
if (!$files) {
    fwrite(STDERR, "No corpus in $dir\n");
    exit(1);
}

/**
 * Canonical JSON with sorted object keys.
 *
 * @param mixed $value decoded JSON
 * @return string
 */
function electrolab_dc_canon($value): string {
    $sort = function ($v) use (&$sort) {
        if (is_array($v)) {
            $v = array_map($sort, $v);
            if ($v && array_keys($v) !== range(0, count($v) - 1)) {
                ksort($v);
            }
        }
        return $v;
    };
    return json_encode($sort($value));
}

/**
 * Deep comparison where numbers may differ by 1e-9 absolute plus 1e-5 relative (semiconductor cases).
 *
 * @param mixed $actual value
 * @param mixed $expected value
 * @return bool
 */
function electrolab_dc_near($actual, $expected): bool {
    if (is_array($expected)) {
        if (!is_array($actual) || array_keys($actual) != array_keys($expected)) {
            $a = is_array($actual) ? array_keys($actual) : [];
            $e = array_keys($expected);
            sort($a);
            sort($e);
            if ($a != $e) {
                return false;
            }
        }
        foreach ($expected as $k => $v) {
            if (!electrolab_dc_near($actual[$k], $v)) {
                return false;
            }
        }
        return true;
    }
    if ((is_int($expected) || is_float($expected)) && (is_int($actual) || is_float($actual))) {
        return abs($actual - $expected) <= 1e-9 + 1e-5 * abs($expected);
    }
    return $actual === $expected;
}

$failed = 0;
$semifiles = glob(dirname($dir) . '/golden-semi/*.json');
sort($semifiles);
foreach ($semifiles as $file) {
    $case = json_decode(file_get_contents($file), true);
    $actual = \qtype_electrolab\local\dc_simulator::run_case($case);
    if (!electrolab_dc_near($actual, $case['expected'])) {
        $failed++;
        echo 'FAIL ' . basename($file) . "
  expected " . electrolab_dc_canon($case['expected']) .
            "
  actual   " . electrolab_dc_canon($actual) . "
";
    }
}
$files = array_merge($files, $semifiles);
foreach (array_diff($files, $semifiles) as $file) {
    $case = json_decode(file_get_contents($file), true);
    $actual = \qtype_electrolab\local\dc_simulator::run_case($case);
    if (electrolab_dc_canon($actual) !== electrolab_dc_canon($case['expected'])) {
        $failed++;
        echo 'FAIL ' . basename($file) . "\n  expected " . electrolab_dc_canon($case['expected']) .
            "\n  actual   " . electrolab_dc_canon($actual) . "\n";
    }
}
$tranfiles = glob(dirname($dir) . '/golden-tran/*.json');
sort($tranfiles);
foreach ($tranfiles as $file) {
    $case = json_decode(file_get_contents($file), true);
    $actual = \qtype_electrolab\local\tran_simulator::run_case($case);
    if (!electrolab_dc_near($actual, $case['expected'])) {
        $failed++;
        echo 'FAIL ' . basename($file) . "\n  expected " . electrolab_dc_canon($case['expected']) .
            "\n  actual   " . electrolab_dc_canon($actual) . "\n";
    }
}
$files = array_merge($files, $tranfiles);
$acfiles = glob(dirname($dir) . '/golden-ac/*.json');
sort($acfiles);
foreach ($acfiles as $file) {
    $case = json_decode(file_get_contents($file), true);
    $actual = \qtype_electrolab\local\ac_simulator::run_case($case);
    if (!electrolab_dc_near($actual, $case['expected'])) {
        $failed++;
        echo 'FAIL ' . basename($file) . "\n  expected " . electrolab_dc_canon($case['expected']) .
            "\n  actual   " . electrolab_dc_canon($actual) . "\n";
    }
}
$files = array_merge($files, $acfiles);
$faultfiles = glob(dirname($dir) . '/golden-fault/*.json');
sort($faultfiles);
foreach ($faultfiles as $file) {
    $case = json_decode(file_get_contents($file), true);
    $actual = \qtype_electrolab\local\dc_simulator::run_case($case);
    if (!electrolab_dc_near($actual, $case['expected'])) {
        $failed++;
        echo 'FAIL ' . basename($file) . "
  expected " . electrolab_dc_canon($case['expected']) .
            "
  actual   " . electrolab_dc_canon($actual) . "
";
    }
}
$files = array_merge($files, $faultfiles);
$sweepfiles = glob(dirname($dir) . '/golden-sweep/*.json');
sort($sweepfiles);
foreach ($sweepfiles as $file) {
    $case = json_decode(file_get_contents($file), true);
    $actual = \qtype_electrolab\local\dcsweep_simulator::run_case($case);
    if (!electrolab_dc_near($actual, $case['expected'])) {
        $failed++;
        echo 'FAIL ' . basename($file) . "\n  expected " . electrolab_dc_canon($case['expected']) .
            "\n  actual   " . electrolab_dc_canon($actual) . "\n";
    }
}
$files = array_merge($files, $sweepfiles);
$jfetfiles = glob(dirname($dir) . '/golden-jfet/*.json');
sort($jfetfiles);
foreach ($jfetfiles as $file) {
    $case = json_decode(file_get_contents($file), true);
    $actual = ($case['run']['type'] ?? '') === 'point' ? \qtype_electrolab\local\ac_simulator::run_case($case)
        : \qtype_electrolab\local\dc_simulator::run_case($case);
    if (!electrolab_dc_near($actual, $case['expected'])) {
        $failed++;
        echo 'FAIL ' . basename($file) . "\n  expected " . electrolab_dc_canon($case['expected']) .
            "\n  actual   " . electrolab_dc_canon($actual) . "\n";
    }
}
$files = array_merge($files, $jfetfiles);
$thyfiles = glob(dirname($dir) . '/golden-thy/*.json');
sort($thyfiles);
foreach ($thyfiles as $file) {
    $case = json_decode(file_get_contents($file), true);
    $runners = ['point' => \qtype_electrolab\local\ac_simulator::class, 'tran' => \qtype_electrolab\local\tran_simulator::class];
    $runner = $runners[$case['run']['type'] ?? ''] ?? \qtype_electrolab\local\dc_simulator::class;
    $actual = $runner::run_case($case);
    if (!electrolab_dc_near($actual, $case['expected'])) {
        $failed++;
        echo 'FAIL ' . basename($file) . "\n  expected " . electrolab_dc_canon($case['expected']) .
            "\n  actual   " . electrolab_dc_canon($actual) . "\n";
    }
}
$files = array_merge($files, $thyfiles);
$optofiles = glob(dirname($dir) . '/golden-opto/*.json');
sort($optofiles);
foreach ($optofiles as $file) {
    $case = json_decode(file_get_contents($file), true);
    $actual = ($case['run']['type'] ?? '') === 'point' ? \qtype_electrolab\local\ac_simulator::run_case($case)
        : \qtype_electrolab\local\dc_simulator::run_case($case);
    if (!electrolab_dc_near($actual, $case['expected'])) {
        $failed++;
        echo 'FAIL ' . basename($file) . "\n  expected " . electrolab_dc_canon($case['expected']) .
            "\n  actual   " . electrolab_dc_canon($actual) . "\n";
    }
}
$files = array_merge($files, $optofiles);
$logicfiles = glob(dirname($dir) . '/golden-logic/*.json');
sort($logicfiles);
foreach ($logicfiles as $file) {
    $case = json_decode(file_get_contents($file), true);
    $runners = ['point' => \qtype_electrolab\local\ac_simulator::class, 'tran' => \qtype_electrolab\local\tran_simulator::class];
    $runner = $runners[$case['run']['type'] ?? ''] ?? \qtype_electrolab\local\dc_simulator::class;
    $actual = $runner::run_case($case);
    if (!electrolab_dc_near($actual, $case['expected'])) {
        $failed++;
        echo 'FAIL ' . basename($file) . "\n  expected " . electrolab_dc_canon($case['expected']) .
            "\n  actual   " . electrolab_dc_canon($actual) . "\n";
    }
}
$files = array_merge($files, $logicfiles);
$instrfiles = glob(dirname($dir) . '/golden-instr/*.json');
sort($instrfiles);
foreach ($instrfiles as $file) {
    $case = json_decode(file_get_contents($file), true);
    $runners = [
        'point' => \qtype_electrolab\local\ac_simulator::class, 'lcr' => \qtype_electrolab\local\ac_simulator::class,
        'tran' => \qtype_electrolab\local\tran_simulator::class,
    ];
    $runner = $runners[$case['run']['type'] ?? ''] ?? \qtype_electrolab\local\dc_simulator::class;
    $actual = $runner::run_case($case);
    if (!electrolab_dc_near($actual, $case['expected'])) {
        $failed++;
        echo 'FAIL ' . basename($file) . "\n  expected " . electrolab_dc_canon($case['expected']) .
            "\n  actual   " . electrolab_dc_canon($actual) . "\n";
    }
}
$files = array_merge($files, $instrfiles);
echo (count($files) - $failed) . '/' . count($files) . " DC cases passed\n";
exit($failed ? 1 : 0);
