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
 * ElectroLab DC solver: validation and Modified Nodal Analysis (MNA) solver (mirror of filter_electrolab/engine/dc).
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_electrolab\local;

/**
 * Steady-state DC circuit validator and MNA solver.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dc_simulator {
    /** @var string Schema name of the circuit JSON. */
    public const SCHEMA = 'electrolab-v1';
    /** @var int Largest number of components. */
    public const MAX_NODES = 500;
    /** @var int Largest number of wires. */
    public const MAX_WIRES = 1000;
    /** @var int Largest size of a submitted answer in bytes. */
    public const MAX_BYTES = 65536;
    /** @var float Conductance floor to ground for numerical stability. */
    private const GMIN = 1e-12;
    /** @var float Resistance of a closed switch in ohms. */
    private const R_SWITCH_CLOSED = 0.001;
    /** @var float Pivot threshold below which the matrix is singular. */
    private const PIVOT_EPS = 1e-12;
    /** @var float Hysteresis threshold for LED state updates. */
    private const LED_EPS = 1e-9;

    /** @var array<string, string[]> Pins of every DC component type. */
    public const DC_PINS = [
        'VOLTAGE_SOURCE' => ['p', 'n'],
        'GROUND' => ['gnd'],
        'RESISTOR' => ['a', 'b'],
        'SWITCH' => ['a', 'b'],
        'LED' => ['a', 'k'],
        'VOLTMETER' => ['p', 'n'],
        'AMMETER' => ['p', 'n'],
    ];

    /**
     * Default property values for a DC node.
     *
     * @param array $node circuit node
     * @return array
     */
    public static function props(array $node): array {
        $p = isset($node['props']) && is_array($node['props']) ? $node['props'] : [];
        $type = $node['type'] ?? '';
        if ($type === 'VOLTAGE_SOURCE') {
            return ['voltage' => array_key_exists('voltage', $p) ? $p['voltage'] : 5];
        }
        if ($type === 'RESISTOR') {
            return ['resistance' => array_key_exists('resistance', $p) ? $p['resistance'] : 1000];
        }
        if ($type === 'SWITCH') {
            return ['closed' => array_key_exists('closed', $p) ? $p['closed'] : 1];
        }
        if ($type === 'LED') {
            return [
                'vf' => array_key_exists('vf', $p) ? $p['vf'] : 2,
                'rOn' => array_key_exists('rOn', $p) ? $p['rOn'] : 20,
                'maxCurrent' => array_key_exists('maxCurrent', $p) ? $p['maxCurrent'] : 0.03,
            ];
        }
        return [];
    }

    /**
     * Check that a numeric property is finite and within [min, max].
     *
     * @param mixed $value candidate
     * @param float $min minimum
     * @param float $max maximum
     * @return bool
     */
    private static function in_range($value, float $min, float $max): bool {
        if (!is_int($value) && !is_float($value)) {
            return false;
        }
        $f = (float) $value;
        return is_finite($f) && $f >= $min && $f <= $max;
    }

    /**
     * Validate properties of one DC node.
     *
     * @param array $node circuit node
     * @return string|null error code or null
     */
    private static function check_props(array $node): ?string {
        $p = self::props($node);
        $type = $node['type'] ?? '';
        if ($type === 'VOLTAGE_SOURCE') {
            return self::in_range($p['voltage'], 0.0, 100.0) ? null : 'bad_prop';
        }
        if ($type === 'RESISTOR') {
            return self::in_range($p['resistance'], 0.1, 10000000.0) ? null : 'bad_prop';
        }
        if ($type === 'SWITCH') {
            return ($p['closed'] === 0 || $p['closed'] === 1) ? null : 'bad_prop';
        }
        if ($type === 'LED') {
            $ok = self::in_range($p['vf'], 0.1, 10.0)
                && self::in_range($p['rOn'], 1.0, 10000.0)
                && self::in_range($p['maxCurrent'], 0.001, 1.0);
            return $ok ? null : 'bad_prop';
        }
        return null;
    }

    /**
     * Structural validation of a DC circuit.
     *
     * @param mixed $circuit decoded JSON
     * @return string|null error code or null
     */
    public static function validate($circuit): ?string {
        if (
            !is_array($circuit) || ($circuit['schema'] ?? null) !== self::SCHEMA
                || !isset($circuit['nodes']) || !is_array($circuit['nodes'])
                || !isset($circuit['wires']) || !is_array($circuit['wires'])
        ) {
            return 'schema';
        }
        if (count($circuit['nodes']) > self::MAX_NODES || count($circuit['wires']) > self::MAX_WIRES) {
            return 'limit';
        }
        $byid = [];
        foreach ($circuit['nodes'] as $node) {
            $type = $node['type'] ?? '';
            if (!isset(self::DC_PINS[$type]) && $type !== 'NOTE') {
                return 'unknown_type';
            }
            $id = (string) ($node['id'] ?? '');
            if (isset($byid[$id])) {
                return 'duplicate_id';
            }
            $byid[$id] = $node;
            $properr = self::check_props($node);
            if ($properr !== null) {
                return $properr;
            }
        }
        $wireids = [];
        foreach ($circuit['wires'] as $wire) {
            $wid = (string) ($wire['id'] ?? '');
            if (isset($wireids[$wid])) {
                return 'duplicate_id';
            }
            $wireids[$wid] = true;
            $from = (string) ($wire['from'] ?? '');
            $to = (string) ($wire['to'] ?? '');
            if ($from === $to) {
                return 'bad_pin';
            }
            $fp = explode(':', $from, 2);
            $tp = explode(':', $to, 2);
            $frompins = isset($byid[$fp[0]]) ? (self::DC_PINS[$byid[$fp[0]]['type']] ?? null) : null;
            $topins = isset($byid[$tp[0]]) ? (self::DC_PINS[$byid[$tp[0]]['type']] ?? null) : null;
            if (
                $frompins === null || $topins === null || !isset($fp[1]) || !isset($tp[1])
                    || !in_array($fp[1], $frompins, true) || !in_array($tp[1], $topins, true)
            ) {
                return 'bad_pin';
            }
        }
        return null;
    }

    /**
     * Round to 6 decimal places and normalise -0.0 to 0.0.
     *
     * @param float $v value
     * @return float|int
     */
    private static function round6(float $v) {
        $r = round($v, 6);
        if ($r == 0.0) {
            return 0;
        }
        return $r == (int) $r ? (int) $r : $r;
    }

    /**
     * Build electrical nets using union-find; net 0 is ground.
     *
     * @param array $circuit validated DC circuit
     * @return array ['hasGround' => bool, 'pinNet' => array<string, int>, 'netCount' => int]
     */
    private static function build_nets(array $circuit): array {
        $parent = [];
        $find = static function (string $k) use (&$parent): string {
            $cur = $k;
            while ($parent[$cur] !== $cur) {
                $cur = $parent[$cur];
            }
            $p = $k;
            while ($p !== $cur) {
                $nxt = $parent[$p];
                $parent[$p] = $cur;
                $p = $nxt;
            }
            return $cur;
        };
        $union = static function (string $a, string $b) use (&$parent, $find): void {
            $ra = $find($a);
            $rb = $find($b);
            if ($ra !== $rb) {
                $parent[$rb] = $ra;
            }
        };
        $allpins = [];
        $grounds = [];
        foreach ($circuit['nodes'] as $node) {
            $pins = self::DC_PINS[$node['type']] ?? [];
            foreach ($pins as $pin) {
                $key = $node['id'] . ':' . $pin;
                $parent[$key] = $key;
                $allpins[] = $key;
                if ($node['type'] === 'GROUND') {
                    $grounds[] = $key;
                }
            }
        }
        if (!$grounds) {
            return ['hasGround' => false, 'pinNet' => [], 'netCount' => 0];
        }
        for ($i = 1; $i < count($grounds); $i++) {
            $union($grounds[0], $grounds[$i]);
        }
        foreach ($circuit['wires'] as $wire) {
            $union($wire['from'], $wire['to']);
        }
        $gndroot = $find($grounds[0]);
        $roottonet = [$gndroot => 0];
        $nextnet = 1;
        $pinnet = [];
        foreach ($allpins as $key) {
            $r = $find($key);
            if (!isset($roottonet[$r])) {
                $roottonet[$r] = $nextnet++;
            }
            $pinnet[$key] = $roottonet[$r];
        }
        return ['hasGround' => true, 'pinNet' => $pinnet, 'netCount' => $nextnet - 1];
    }

    /**
     * Gaussian elimination with partial pivoting.
     *
     * @param array $a S x S matrix
     * @param array $b right-hand side vector
     * @return array|null solution vector or null when singular
     */
    private static function solve_linear(array $a, array $b): ?array {
        $n = count($b);
        for ($k = 0; $k < $n; $k++) {
            $pivot = $k;
            $best = abs($a[$k][$k]);
            for ($i = $k + 1; $i < $n; $i++) {
                $val = abs($a[$i][$k]);
                if ($val > $best) {
                    $best = $val;
                    $pivot = $i;
                }
            }
            if ($best < self::PIVOT_EPS) {
                return null;
            }
            if ($pivot !== $k) {
                $tmprow = $a[$k];
                $a[$k] = $a[$pivot];
                $a[$pivot] = $tmprow;
                $tmpb = $b[$k];
                $b[$k] = $b[$pivot];
                $b[$pivot] = $tmpb;
            }
            $diag = $a[$k][$k];
            for ($i = $k + 1; $i < $n; $i++) {
                $factor = $a[$i][$k] / $diag;
                if ($factor == 0.0) {
                    continue;
                }
                for ($j = $k + 1; $j < $n; $j++) {
                    $a[$i][$j] -= $factor * $a[$k][$j];
                }
                $b[$i] -= $factor * $b[$k];
            }
        }
        $x = array_fill(0, $n, 0.0);
        for ($i = $n - 1; $i >= 0; $i--) {
            $sum = $b[$i];
            for ($j = $i + 1; $j < $n; $j++) {
                $sum -= $a[$i][$j] * $x[$j];
            }
            $x[$i] = $sum / $a[$i][$i];
        }
        return $x;
    }

    /**
     * Stamp a conductance G between nets na and nb.
     *
     * @param array $a MNA matrix (by reference)
     * @param int $na net index a
     * @param int $nb net index b
     * @param float $g conductance in Siemens
     */
    private static function stamp_conductance(array &$a, int $na, int $nb, float $g): void {
        if ($na > 0) {
            $a[$na - 1][$na - 1] += $g;
        }
        if ($nb > 0) {
            $a[$nb - 1][$nb - 1] += $g;
        }
        if ($na > 0 && $nb > 0) {
            $a[$na - 1][$nb - 1] -= $g;
            $a[$nb - 1][$na - 1] -= $g;
        }
    }

    /**
     * Assemble and solve one linear MNA system for a given LED state map.
     *
     * @param array $circuit validated DC circuit
     * @param array $pinnet net index by pin key
     * @param int $netcount non-ground net count
     * @param array $branches VOLTAGE_SOURCE and AMMETER nodes
     * @param array $ledstate LED conducting state by id
     * @return array|null solution vector or null
     */
    private static function solve_step(array $circuit, array $pinnet, int $netcount, array $branches, array $ledstate): ?array {
        $size = $netcount + count($branches);
        $a = array_fill(0, $size, array_fill(0, $size, 0.0));
        $b = array_fill(0, $size, 0.0);
        for ($i = 0; $i < $netcount; $i++) {
            $a[$i][$i] += self::GMIN;
        }
        foreach ($circuit['nodes'] as $node) {
            $type = $node['type'];
            if ($type === 'RESISTOR') {
                $p = self::props($node);
                self::stamp_conductance($a, $pinnet[$node['id'] . ':a'], $pinnet[$node['id'] . ':b'], 1.0 / $p['resistance']);
            } else if ($type === 'SWITCH') {
                $p = self::props($node);
                if ($p['closed'] === 1) {
                    self::stamp_conductance(
                        $a,
                        $pinnet[$node['id'] . ':a'],
                        $pinnet[$node['id'] . ':b'],
                        1.0 / self::R_SWITCH_CLOSED
                    );
                }
            } else if ($type === 'LED' && !empty($ledstate[$node['id']])) {
                $p = self::props($node);
                $na = $pinnet[$node['id'] . ':a'];
                $nk = $pinnet[$node['id'] . ':k'];
                $g = 1.0 / $p['rOn'];
                $ieq = $p['vf'] / $p['rOn'];
                self::stamp_conductance($a, $na, $nk, $g);
                if ($na > 0) {
                    $b[$na - 1] += $ieq;
                }
                if ($nk > 0) {
                    $b[$nk - 1] -= $ieq;
                }
            }
        }
        foreach ($branches as $idx => $node) {
            $row = $netcount + $idx;
            $np = $pinnet[$node['id'] . ':p'];
            $nn = $pinnet[$node['id'] . ':n'];
            if ($np > 0) {
                $a[$np - 1][$row] += 1.0;
                $a[$row][$np - 1] += 1.0;
            }
            if ($nn > 0) {
                $a[$nn - 1][$row] -= 1.0;
                $a[$row][$nn - 1] -= 1.0;
            }
            $b[$row] = $node['type'] === 'VOLTAGE_SOURCE' ? (float) self::props($node)['voltage'] : 0.0;
        }
        return self::solve_linear($a, $b);
    }

    /**
     * Solve a validated DC circuit.
     *
     * @param array $circuit validated DC circuit
     * @return array ['status' => string, 'voltages' => array, 'currents' => array, 'pinVoltages' => array, 'leds' => array]
     */
    public static function solve(array $circuit): array {
        $empty = static fn(string $status): array => [
            'status' => $status, 'voltages' => [], 'currents' => [], 'pinVoltages' => [], 'leds' => [],
        ];
        $nets = self::build_nets($circuit);
        if (!$nets['hasGround']) {
            return $empty('no_ground');
        }
        $pinnet = $nets['pinNet'];
        $netcount = $nets['netCount'];
        $branches = [];
        $leds = [];
        $ledstate = [];
        foreach ($circuit['nodes'] as $node) {
            if ($node['type'] === 'VOLTAGE_SOURCE' || $node['type'] === 'AMMETER') {
                $branches[] = $node;
            } else if ($node['type'] === 'LED') {
                $leds[] = $node;
                $ledstate[$node['id']] = false;
            }
        }
        $maxiter = max(20, 2 * count($leds) + 4);
        $sol = null;
        for ($iter = 0; $iter < $maxiter; $iter++) {
            $sol = self::solve_step($circuit, $pinnet, $netcount, $branches, $ledstate);
            if ($sol === null) {
                return $empty('short_circuit');
            }
            $changed = false;
            foreach ($leds as $led) {
                $p = self::props($led);
                $va = $pinnet[$led['id'] . ':a'] === 0 ? 0.0 : $sol[$pinnet[$led['id'] . ':a'] - 1];
                $vk = $pinnet[$led['id'] . ':k'] === 0 ? 0.0 : $sol[$pinnet[$led['id'] . ':k'] - 1];
                $vd = $va - $vk;
                $ison = $ledstate[$led['id']];
                if (!$ison && $vd > $p['vf'] + self::LED_EPS) {
                    $ledstate[$led['id']] = true;
                    $changed = true;
                } else if ($ison && ($vd - $p['vf']) / $p['rOn'] < -self::LED_EPS) {
                    $ledstate[$led['id']] = false;
                    $changed = true;
                }
            }
            if (!$changed) {
                break;
            }
        }
        $netv = static fn(int $net): float => $net === 0 ? 0.0 : $sol[$net - 1];
        $pinvoltages = [];
        foreach ($pinnet as $key => $net) {
            $pinvoltages[$key] = self::round6($netv($net));
        }
        $branchidx = [];
        foreach ($branches as $i => $node) {
            $branchidx[$node['id']] = $netcount + $i;
        }
        $voltages = [];
        $currents = [];
        $ledresults = [];
        foreach ($circuit['nodes'] as $node) {
            $t = $node['type'];
            $id = $node['id'];
            if ($t === 'VOLTAGE_SOURCE' || $t === 'AMMETER' || $t === 'VOLTMETER') {
                $vp = $netv($pinnet[$id . ':p']);
                $vn = $netv($pinnet[$id . ':n']);
                $voltages[$id] = self::round6($vp - $vn);
                if ($t === 'VOLTAGE_SOURCE') {
                    $currents[$id] = self::round6(-$sol[$branchidx[$id]]);
                } else if ($t === 'AMMETER') {
                    $currents[$id] = self::round6($sol[$branchidx[$id]]);
                } else {
                    $currents[$id] = 0;
                }
            } else if ($t === 'RESISTOR') {
                $p = self::props($node);
                $v = $netv($pinnet[$id . ':a']) - $netv($pinnet[$id . ':b']);
                $voltages[$id] = self::round6($v);
                $currents[$id] = self::round6($v / $p['resistance']);
            } else if ($t === 'SWITCH') {
                $p = self::props($node);
                $v = $netv($pinnet[$id . ':a']) - $netv($pinnet[$id . ':b']);
                $voltages[$id] = self::round6($v);
                $currents[$id] = $p['closed'] === 1 ? self::round6($v / self::R_SWITCH_CLOSED) : 0;
            } else if ($t === 'LED') {
                $p = self::props($node);
                $v = $netv($pinnet[$id . ':a']) - $netv($pinnet[$id . ':k']);
                $on = $ledstate[$id];
                $cur = $on ? max(0.0, ($v - $p['vf']) / $p['rOn']) : 0.0;
                $voltages[$id] = self::round6($v);
                $currents[$id] = self::round6($cur);
                $ledresults[$id] = [
                    'on' => $on,
                    'lit' => $cur >= 0.001,
                    'overcurrent' => $cur > $p['maxCurrent'],
                ];
            }
        }
        return [
            'status' => 'ok',
            'voltages' => $voltages,
            'currents' => $currents,
            'pinVoltages' => $pinvoltages,
            'leds' => $ledresults,
        ];
    }

    /**
     * Run one DC golden test case.
     *
     * @param array $case golden test case
     * @return array
     */
    public static function run_case(array $case): array {
        $error = self::validate($case['circuit']);
        if ($error !== null) {
            return ['valid' => false, 'error' => $error];
        }
        if (($case['run']['type'] ?? '') === 'validate') {
            return ['valid' => true];
        }
        $res = self::solve($case['circuit']);
        return [
            'status' => $res['status'],
            'voltages' => $res['voltages'],
            'currents' => $res['currents'],
            'leds' => $res['leds'],
        ];
    }
}
