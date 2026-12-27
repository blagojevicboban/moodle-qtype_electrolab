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
    /** @var float Conductance from each secondary pin of a coupled transformer to ground in a transient step. */
    private const G_SECONDARY = 1e-8;
    /** @var string Schema name of the circuit JSON. */
    public const SCHEMA = 'electrolab-v1';
    /** @var int Largest number of components. */
    public const MAX_NODES = 500;
    /** @var int Largest number of wires. */
    public const MAX_WIRES = 1000;
    /** @var int Largest size of a submitted answer in bytes (256 KB). */
    public const MAX_BYTES = 262144;
    /** @var float Conductance floor to ground for numerical stability. */
    private const GMIN = 1e-12;
    /** @var float Resistance of a closed switch in ohms. */
    private const R_SWITCH_CLOSED = 0.001;
    /** @var float Pivot threshold below which the matrix is singular. */
    private const PIVOT_EPS = 1e-12;
    /** @var float Hysteresis threshold for LED state updates. */
    private const LED_EPS = 1e-9;
    /** @var float Relative margin above the rated current before a fuse blows. */
    private const FUSE_EPS = 1e-9;
    /** @var float A lamp is overloaded above this multiple of its rated power. */
    private const LAMP_OVERLOAD = 1.2;
    /** @var float A net above this voltage means a current source without a return path. */
    private const OPEN_VOLTAGE = 1e6;
    /** @var float An ohmmeter reading above this many ohms means its pins are not connected. */
    private const OHM_OPEN = 1e9;
    /** @var int Newton iteration limit per solve. */
    private const MAX_NEWTON = 100;
    /** @var float Absolute junction voltage tolerance of the Newton loop. */
    private const VNTOL = 1e-9;
    /** @var float Looser tolerance of the first point of a transient run (stiff capacitor companions, noisy solve). */
    private const VNTOL_INIT = 1e-5;
    /** @var float Relative junction voltage tolerance of the Newton loop. */
    private const RELTOL = 1e-9;
    /** @var float Diode current above which it is reported as forward biased. */
    private const FORWARD_CURRENT = 1e-5;

    /** @var array<string, string[]> Pins of every DC component type. */
    public const DC_PINS = [
        'VOLTAGE_SOURCE' => ['p', 'n'],
        'CURRENT_SOURCE' => ['p', 'n'],
        'GROUND' => ['gnd'],
        // A branching point of wires: it has no equations, the wires on its pin are one net.
        'JUNCTION' => ['n'],
        'RESISTOR' => ['a', 'b'],
        'POTENTIOMETER' => ['a', 'w', 'b'],
        'SWITCH' => ['a', 'b'],
        'SWITCH_SPDT' => ['c', 'a', 'b'],
        'LAMP' => ['a', 'b'],
        'FUSE' => ['a', 'b'],
        'LED' => ['a', 'k'],
        'VOLTMETER' => ['p', 'n'],
        'AMMETER' => ['p', 'n'],
        'WATTMETER' => ['vp', 'vn', 'ip', 'in'],
        'OHMMETER' => ['p', 'n'],
        'CAPACITOR' => ['a', 'b'],
        'INDUCTOR' => ['a', 'b'],
        'WAVE_SOURCE' => ['p', 'n'],
        'SWITCH_TIMED' => ['a', 'b'],
        'TRANSFORMER' => ['p1', 'p2', 's1', 's2'],
        'BATTERY' => ['p', 'n'],
        'AUTOTRANSFORMER' => ['a', 'tap', 'b'],
        'VCVS' => ['cp', 'cn', 'p', 'n'],
        'VCCS' => ['cp', 'cn', 'p', 'n'],
        'CCCS' => ['cp', 'cn', 'p', 'n'],
        ...opamp_model::PINS,
        ...regulator_model::PINS,
        ...semi_models::PINS,
        ...three_phase::PINS,
        ...thyristor_model::PINS,
        ...opto_model::PINS,
        ...logic_model::PINS,
        ...instruments::PINS,
    ];

    /** @var array<string, string[]> Parts that need a branch current row in the MNA matrix. */
    private const BRANCH_PINS = [
        'VOLTAGE_SOURCE' => ['p', 'n'],
        'AMMETER' => ['p', 'n'],
        'WATTMETER' => ['ip', 'in'],
        'WAVE_SOURCE' => ['p', 'n'],
        'INDUCTOR' => ['a', 'b'],
        'OPAMP' => ['out', null],
        'REGULATOR' => ['in', 'out'],
        'BATTERY' => ['p', 'n'],
        'VCVS' => ['p', 'n'],
        'CCCS' => ['cp', 'cn'],
    ];

    /** @var string[] Names of the wave source shapes, indexed by the shape property. */
    private const WAVE_SHAPES = ['sine', 'square', 'triangle', 'pulse'];

    /** @var string[] Parts whose power is the product of their voltage and current readings. */
    private const POWER_TYPES = [
        'VOLTAGE_SOURCE', 'CURRENT_SOURCE', 'RESISTOR', 'SWITCH', 'SWITCH_SPDT', 'LAMP', 'FUSE', 'LED', 'WATTMETER',
        'CAPACITOR', 'INDUCTOR', 'WAVE_SOURCE', 'SWITCH_TIMED', 'OPAMP', 'BATTERY',
        'VCVS', 'VCCS', 'CCCS',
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
        if ($type === 'CURRENT_SOURCE') {
            return ['current' => array_key_exists('current', $p) ? $p['current'] : 0.01];
        }
        if ($type === 'RESISTOR') {
            $out = ['resistance' => array_key_exists('resistance', $p) ? $p['resistance'] : 1000];
            foreach (part_models::EXTRA_DEFAULTS[$type] as $key => $default) {
                $out[$key] = array_key_exists($key, $p) ? $p[$key] : $default;
            }
            return $out;
        }
        $added = part_models::DEFAULTS + dependent_sources::DEFAULTS + thyristor_model::DEFAULTS
            + opto_model::DEFAULTS + logic_model::DEFAULTS + instruments::DEFAULTS;
        if (isset($added[$type])) {
            $out = [];
            foreach ($added[$type] as $key => $default) {
                $out[$key] = array_key_exists($key, $p) ? $p[$key] : $default;
            }
            return $out;
        }
        if ($type === 'POTENTIOMETER') {
            return [
                'resistance' => array_key_exists('resistance', $p) ? $p['resistance'] : 10000,
                'position' => array_key_exists('position', $p) ? $p['position'] : 0.5,
            ];
        }
        if ($type === 'SWITCH') {
            return ['closed' => array_key_exists('closed', $p) ? $p['closed'] : 1];
        }
        if ($type === 'OHMMETER') {
            return ['mode' => array_key_exists('mode', $p) ? $p['mode'] : 0];
        }
        if ($type === 'SWITCH_SPDT') {
            return ['pos' => array_key_exists('pos', $p) ? $p['pos'] : 0];
        }
        if ($type === 'LAMP') {
            return [
                'resistance' => array_key_exists('resistance', $p) ? $p['resistance'] : 60,
                'ratedPower' => array_key_exists('ratedPower', $p) ? $p['ratedPower'] : 2.4,
            ];
        }
        if ($type === 'FUSE') {
            return ['ratedCurrent' => array_key_exists('ratedCurrent', $p) ? $p['ratedCurrent'] : 0.5];
        }
        if ($type === 'LED') {
            return [
                'vf' => array_key_exists('vf', $p) ? $p['vf'] : 2,
                'rOn' => array_key_exists('rOn', $p) ? $p['rOn'] : 20,
                'maxCurrent' => array_key_exists('maxCurrent', $p) ? $p['maxCurrent'] : 0.03,
            ];
        }
        $reactive = [
            'CAPACITOR' => ['capacitance' => 1e-6, 'v0' => 0],
            'INDUCTOR' => ['inductance' => 1e-3, 'i0' => 0] + part_models::EXTRA_DEFAULTS['INDUCTOR'],
            'WAVE_SOURCE' => ['shape' => 0, 'amplitude' => 5, 'offset' => 0, 'frequency' => 1000, 'duty' => 0.5, 'phase' => 0],
            'SWITCH_TIMED' => ['closed' => 0, 't1' => 0.001, 't2' => -1],
            'TRANSFORMER' => ['l1' => 0.1, 'ratio' => 1, 'k' => 0.99, 'ideal' => 0],
        ];
        if (isset($reactive[$type])) {
            $out = [];
            foreach ($reactive[$type] as $key => $default) {
                $out[$key] = array_key_exists($key, $p) ? $p[$key] : $default;
            }
            return $out;
        }
        if (isset(three_phase::DEFAULTS[$type])) {
            return three_phase::props($node);
        }
        if (isset(regulator_model::DEFAULTS[$type])) {
            $out = [];
            foreach (regulator_model::DEFAULTS[$type] as $key => $default) {
                $out[$key] = array_key_exists($key, $p) ? $p[$key] : $default;
            }
            return $out;
        }
        if (isset(opamp_model::DEFAULTS[$type])) {
            $out = [];
            foreach (opamp_model::DEFAULTS[$type] as $key => $default) {
                $out[$key] = array_key_exists($key, $p) ? $p[$key] : $default;
            }
            return $out;
        }
        if (isset(semi_models::DEFAULTS[$type])) {
            $out = [];
            foreach (semi_models::DEFAULTS[$type] as $key => $default) {
                $out[$key] = array_key_exists($key, $p) ? $p[$key] : $default;
            }
            return $out;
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
     * Check several numeric properties against their ranges.
     *
     * @param array $p properties with defaults applied
     * @param array $ranges [min, max] by property key
     * @return bool
     */
    private static function ranges_ok(array $p, array $ranges): bool {
        foreach ($ranges as $key => $range) {
            if (!self::in_range($p[$key], (float) $range[0], (float) $range[1])) {
                return false;
            }
        }
        return true;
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
        if ($type === 'CURRENT_SOURCE') {
            return self::in_range($p['current'], 0.0, 10.0) ? null : 'bad_prop';
        }
        if ($type === 'RESISTOR') {
            $ok = self::in_range($p['resistance'], 0.1, 10000000.0)
                && self::ranges_ok($p, part_models::EXTRA_RANGES[$type]) && part_models::derived_ok($type, $p);
            return $ok ? null : 'bad_prop';
        }
        if (isset(dependent_sources::RANGES[$type])) {
            return self::ranges_ok($p, dependent_sources::RANGES[$type]) ? null : 'bad_prop';
        }
        if (isset(instruments::RANGES[$type])) {
            return self::ranges_ok($p, instruments::RANGES[$type]) && instruments::ok($p) ? null : 'bad_prop';
        }
        if ($type === 'LOGIC_GATE') {
            return self::ranges_ok($p, logic_model::RANGES[$type]) && logic_model::ok($p) ? null : 'bad_prop';
        }
        $stateful = thyristor_model::RANGES + opto_model::RANGES;
        if (isset($stateful[$type])) {
            return self::ranges_ok($p, $stateful[$type]) ? null : 'bad_prop';
        }
        if (isset(part_models::RANGES[$type])) {
            if (isset($p['ideal']) && $p['ideal'] !== 0 && $p['ideal'] !== 1) {
                return 'bad_prop';
            }
            return self::ranges_ok($p, part_models::RANGES[$type]) ? null : 'bad_prop';
        }
        if ($type === 'INDUCTOR') {
            $ok = self::ranges_ok($p, ['inductance' => [1e-9, 100.0], 'i0' => [-100.0, 100.0]] + part_models::EXTRA_RANGES[$type])
                && part_models::derived_ok($type, $p);
            return $ok ? null : 'bad_prop';
        }
        if ($type === 'POTENTIOMETER') {
            $ok = self::in_range($p['resistance'], 1.0, 10000000.0) && self::in_range($p['position'], 0.0, 1.0);
            return $ok ? null : 'bad_prop';
        }
        if ($type === 'SWITCH') {
            return ($p['closed'] === 0 || $p['closed'] === 1) ? null : 'bad_prop';
        }
        if ($type === 'SWITCH_SPDT') {
            return ($p['pos'] === 0 || $p['pos'] === 1) ? null : 'bad_prop';
        }
        if ($type === 'OHMMETER') {
            return ($p['mode'] === 0 || $p['mode'] === 1) ? null : 'bad_prop';
        }
        if ($type === 'LAMP') {
            $ok = self::in_range($p['resistance'], 0.1, 100000.0) && self::in_range($p['ratedPower'], 0.001, 10000.0);
            return $ok ? null : 'bad_prop';
        }
        if ($type === 'FUSE') {
            return self::in_range($p['ratedCurrent'], 0.001, 100.0) ? null : 'bad_prop';
        }
        if ($type === 'LED') {
            $ok = self::in_range($p['vf'], 0.1, 10.0)
                && self::in_range($p['rOn'], 1.0, 10000.0)
                && self::in_range($p['maxCurrent'], 0.001, 1.0);
            return $ok ? null : 'bad_prop';
        }
        $ranges = [
            'CAPACITOR' => ['capacitance' => [1e-12, 1.0], 'v0' => [-1000.0, 1000.0]],
            'WAVE_SOURCE' => [
                'shape' => [0.0, 3.0], 'amplitude' => [0.0, 1000.0], 'offset' => [-100.0, 100.0],
                'frequency' => [0.001, 1e8], 'duty' => [0.0, 1.0], 'phase' => [-360.0, 360.0],
            ],
            'SWITCH_TIMED' => ['t1' => [-1.0, 1e6], 't2' => [-1.0, 1e6]],
            'TRANSFORMER' => ['l1' => [1e-9, 100.0], 'ratio' => [0.01, 100.0], 'k' => [0.01, 0.9999]],
        ];
        if ($type === 'WAVE_SOURCE' && self::in_range($p['shape'], 0.0, 3.0) && floor((float) $p['shape']) != (float) $p['shape']) {
            return 'bad_prop';
        }
        if ($type === 'SWITCH_TIMED' && $p['closed'] !== 0 && $p['closed'] !== 1) {
            return 'bad_prop';
        }
        if ($type === 'TRANSFORMER' && $p['ideal'] !== 0 && $p['ideal'] !== 1) {
            return 'bad_prop';
        }
        if (isset($ranges[$type])) {
            foreach ($ranges[$type] as $key => $range) {
                if (!self::in_range($p[$key], (float) $range[0], (float) $range[1])) {
                    return 'bad_prop';
                }
            }
        }
        foreach (three_phase::SWITCHES[$type] ?? [] as $key) {
            if ($p[$key] !== 0 && $p[$key] !== 1) {
                return 'bad_prop';
            }
        }
        foreach (three_phase::RANGES[$type] ?? [] as $key => $range) {
            if (!self::in_range($p[$key], (float) $range[0], (float) $range[1])) {
                return 'bad_prop';
            }
        }
        if ($type === 'REGULATOR') {
            foreach (regulator_model::RANGES[$type] as $key => $range) {
                if (!self::in_range($p[$key], $range[0], $range[1])) {
                    return 'bad_prop';
                }
            }
            return regulator_model::ok($p) ? null : 'bad_prop';
        }
        if ($type === 'OPAMP') {
            if ($p['ideal'] !== 0 && $p['ideal'] !== 1) {
                return 'bad_prop';
            }
            foreach (opamp_model::RANGES[$type] as $key => $range) {
                if (!self::in_range($p[$key], (float) $range[0], (float) $range[1])) {
                    return 'bad_prop';
                }
            }
            return opamp_model::rails_ok($p) ? null : 'bad_prop';
        }
        if (isset(semi_models::RANGES[$type])) {
            foreach (semi_models::RANGES[$type] as $key => $range) {
                if (!self::in_range($p[$key], (float) $range[0], (float) $range[1])) {
                    return 'bad_prop';
                }
            }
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
            if (!faults::valid($node)) {
                return 'bad_fault';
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
     * Instantaneous value of a wave source.
     *
     * @param array $p wave source properties
     * @param float $t time in seconds
     * @return float volts
     */
    public static function wave_value(array $p, float $t): float {
        $x = $p['frequency'] * $t + $p['phase'] / 360;
        $frac = $x - floor($x);
        switch (self::WAVE_SHAPES[(int) $p['shape']]) {
            case 'square':
                return $p['offset'] + ($frac < $p['duty'] ? $p['amplitude'] : -$p['amplitude']);
            case 'triangle':
                return $p['offset'] + $p['amplitude'] * ($frac < 0.5 ? 4 * $frac - 1 : 3 - 4 * $frac);
            case 'pulse':
                return $p['offset'] + ($frac < $p['duty'] ? $p['amplitude'] : 0);
            default:
                return $p['offset'] + $p['amplitude'] * sin(2 * M_PI * $x);
        }
    }

    /**
     * Whether a switch conducts: a plain switch by its property, a timed one by its schedule at the start of the step.
     *
     * @param array $node SWITCH or SWITCH_TIMED node
     * @param array|null $tran transient context or null
     * @return bool
     */
    private static function switch_closed(array $node, ?array $tran): bool {
        $p = self::props($node);
        $closed = $p['closed'] === 1;
        if ($node['type'] === 'SWITCH_TIMED') {
            $t = $tran === null ? 0.0 : $tran['ts'];
            $closed = ($p['t1'] >= 0 && $t >= $p['t1']) ? !$closed : $closed;
            $closed = ($p['t2'] >= 0 && $t >= $p['t2']) ? !$closed : $closed;
        }
        return $closed;
    }

    /**
     * Companion conductance of a capacitor or inductor for the present time step.
     *
     * @param array $tran transient context
     * @param array $p part properties
     * @param bool $iscap true for a capacitor
     * @return float conductance in Siemens
     */
    private static function companion_g(array $tran, array $p, bool $iscap): float {
        $k = $tran['trap'] ? 2.0 : 1.0;
        return $iscap ? $k * $p['capacitance'] / $tran['dt'] : $tran['dt'] / ($k * $p['inductance']);
    }

    /**
     * Voltage a branch row part forces: battery value, generator waveform, 0 for meters and inductors.
     *
     * @param array $node branch part
     * @param array|null $tran transient context
     * @return float
     */
    private static function source_voltage(array $node, ?array $tran): float {
        if ($node['type'] === 'VOLTAGE_SOURCE') {
            return (float) self::props($node)['voltage'];
        }
        if ($node['type'] === 'BATTERY') {
            return (float) self::props($node)['emf'];
        }
        return $node['type'] === 'WAVE_SOURCE' ? self::wave_value(self::props($node), $tran === null ? 0.0 : $tran['t']) : 0.0;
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
     * Round to 9 decimal places (currents of semiconductors) and normalise -0.0 to 0.
     *
     * @param float $v value
     * @return float|int
     */
    private static function round9(float $v) {
        $r = round($v, 9);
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
     * Stamp a current leaving net na into the circuit and returning through net nb.
     *
     * @param array $b right-hand side (by reference)
     * @param int $na net the current leaves
     * @param int $nb net the current returns to
     * @param float $i current in amperes
     */
    private static function stamp_current(array &$b, int $na, int $nb, float $i): void {
        if ($na > 0) {
            $b[$na - 1] += $i;
        }
        if ($nb > 0) {
            $b[$nb - 1] -= $i;
        }
    }

    /**
     * Stamp one row of a nonlinear device: current into the terminal at net row = ieq + sum g * (V_p - V_n).
     *
     * @param array $a MNA matrix (by reference)
     * @param array $b right-hand side (by reference)
     * @param int $row net index of the terminal (0 = ground, nothing to stamp)
     * @param array $terms list of ['p' => net, 'n' => net, 'g' => conductance]
     * @param float $ieq constant part of the linearised current
     */
    private static function stamp_terminal(array &$a, array &$b, int $row, array $terms, float $ieq): void {
        if ($row <= 0) {
            return;
        }
        foreach ($terms as $t) {
            if ($t['p'] > 0) {
                $a[$row - 1][$t['p'] - 1] += $t['g'];
            }
            if ($t['n'] > 0) {
                $a[$row - 1][$t['n'] - 1] -= $t['g'];
            }
        }
        $b[$row - 1] -= $ieq;
    }

    /**
     * Polarity of a transistor: +1 for NPN, NMOS and NJFET, -1 for PNP, PMOS and PJFET.
     *
     * @param string $type part type
     * @return int
     */
    private static function polarity(string $type): int {
        return in_array($type, ['PNP', 'PMOS', 'PJFET'], true) ? -1 : 1;
    }

    /**
     * Currents and derivatives of a bipolar or junction field-effect transistor at its two junction voltages.
     *
     * @param array $node NPN, PNP, NJFET or PJFET node
     * @param float[] $v junction voltages normalised to NPN / N-channel polarity
     * @return array result of semi_models::bjt_eval() or jfet_eval()
     */
    private static function two_junction_eval(array $node, array $v): array {
        if ($node['type'] === 'NPN' || $node['type'] === 'PNP') {
            return semi_models::bjt_eval(self::props($node), $v[0], $v[1]);
        }
        return semi_models::jfet_eval(self::props($node), self::polarity($node['type']), $v[0], $v[1]);
    }

    /**
     * Stamp the Newton companion model of a diode, bipolar or field-effect transistor.
     *
     * @param array $a MNA matrix (by reference)
     * @param array $b right-hand side (by reference)
     * @param array $node circuit node
     * @param callable $net pin name to net index
     * @param array $v junction voltages the model is linearised at
     */
    private static function stamp_semi(array &$a, array &$b, array $node, callable $net, array $v): void {
        $p = self::props($node);
        $type = $node['type'];
        $s = self::polarity($type);
        if (count(semi_models::PINS[$type]) === 2) {
            [$i, $g] = semi_models::diode_eval($type, $p, $v[0]);
            self::stamp_conductance($a, $net('a'), $net('k'), $g);
            self::stamp_current($b, $net('a'), $net('k'), -($i - $g * $v[0]));
        } else if (isset(semi_models::TWO_JUNCTION_PINS[$type])) {
            // Base, collector and emitter stand for gate, drain and source of a JFET.
            $ev = self::two_junction_eval($node, $v);
            [$nb, $nc, $ne] = array_map($net, semi_models::TWO_JUNCTION_PINS[$type]);
            $ieqc = $s * ($ev['ic'] - $ev['dIcBe'] * $v[0] - $ev['dIcBc'] * $v[1]);
            $ieqb = $s * ($ev['ib'] - $ev['dIbBe'] * $v[0] - $ev['dIbBc'] * $v[1]);
            self::stamp_terminal($a, $b, $nc, [
                ['p' => $nb, 'n' => $ne, 'g' => $ev['dIcBe']], ['p' => $nb, 'n' => $nc, 'g' => $ev['dIcBc']],
            ], $ieqc);
            self::stamp_terminal($a, $b, $nb, [
                ['p' => $nb, 'n' => $ne, 'g' => $ev['dIbBe']], ['p' => $nb, 'n' => $nc, 'g' => $ev['dIbBc']],
            ], $ieqb);
            self::stamp_terminal($a, $b, $ne, [
                ['p' => $nb, 'n' => $ne, 'g' => -($ev['dIcBe'] + $ev['dIbBe'])],
                ['p' => $nb, 'n' => $nc, 'g' => -($ev['dIcBc'] + $ev['dIbBc'])],
            ], -($ieqc + $ieqb));
        } else {
            $ev = semi_models::mos_eval($p, $v[0], $v[1]);
            $ng = $net('g');
            $nd = $net('d');
            $ns = $net('s');
            $ieq = $s * ($ev['ids'] - $ev['gm'] * $v[0] - $ev['gds'] * $v[1]);
            self::stamp_terminal($a, $b, $nd, [
                ['p' => $ng, 'n' => $ns, 'g' => $ev['gm']], ['p' => $nd, 'n' => $ns, 'g' => $ev['gds']],
            ], $ieq);
            self::stamp_terminal($a, $b, $ns, [
                ['p' => $ng, 'n' => $ns, 'g' => -$ev['gm']], ['p' => $nd, 'n' => $ns, 'g' => -$ev['gds']],
            ], -$ieq);
        }
    }

    /**
     * Companion model of the coupled coils of a transformer in a transient step: i = ieq + g v for the two windings.
     *
     * @param array $tran transient context (dt, trap, tr)
     * @param array $node TRANSFORMER node
     * @return array g11, g12, g22, i1 and i2
     */
    private static function coupled(array $tran, array $node): array {
        $p = part_models::winding_props($node);
        $l2 = $p['l1'] / ($p['ratio'] * $p['ratio']);
        $m = $p['k'] * sqrt($p['l1'] * $l2);
        $h = ($tran['trap'] ? $tran['dt'] / 2 : $tran['dt']) / ($p['l1'] * $l2 - $m * $m);
        $g11 = $h * $l2;
        $g12 = -$h * $m;
        $g22 = $h * $p['l1'];
        $st = $tran['tr'][$node['id']];
        $t = $tran['trap'] ? 1 : 0;
        return [
            'g11' => $g11, 'g12' => $g12, 'g22' => $g22,
            'i1' => $st['i1'] + $t * ($g11 * $st['v1'] + $g12 * $st['v2']),
            'i2' => $st['i2'] + $t * ($g12 * $st['v1'] + $g22 * $st['v2']),
        ];
    }

    /**
     * Stamp a transformer: plain wire in DC, coupled coils in a transient step (the ideal model is a branch row).
     *
     * @param array $a MNA matrix (by reference)
     * @param array $b right-hand side (by reference)
     * @param array $node TRANSFORMER node
     * @param callable $net pin name to net index
     * @param array|null $tran transient context or null
     */
    private static function stamp_transformer(array &$a, array &$b, array $node, callable $net, ?array $tran): void {
        [$p1, $p2, $s1, $s2] = part_models::winding_pins($node);
        if ($tran === null) {
            self::stamp_conductance($a, $net($p1), $net($p2), 1.0 / self::R_SWITCH_CLOSED);
            self::stamp_conductance($a, $net($s1), $net($s2), 1.0 / self::R_SWITCH_CLOSED);
            return;
        }
        if (self::props($node)['ideal'] === 1) {
            return;
        }
        $c = self::coupled($tran, $node);
        self::stamp_conductance($a, $net($p1), $net($p2), $c['g11']);
        self::stamp_conductance($a, $net($s1), $net($s2), $c['g22']);
        // An isolated secondary has no defined potential while the parts behind it block: a weak path to ground fixes it.
        self::stamp_conductance($a, $net($s1), 0, self::G_SECONDARY);
        self::stamp_conductance($a, $net($s2), 0, self::G_SECONDARY);
        // The mutual terms: the current of one winding that the voltage of the other one drives.
        foreach ([[[$p1, $p2], [$s1, $s2]], [[$s1, $s2], [$p1, $p2]]] as [$winding, $other]) {
            foreach ([[$net($winding[0]), 1], [$net($winding[1]), -1]] as [$row, $rs]) {
                foreach ([[$net($other[0]), 1], [$net($other[1]), -1]] as [$col, $cs]) {
                    if ($row > 0 && $col > 0) {
                        $a[$row - 1][$col - 1] += $rs * $cs * $c['g12'];
                    }
                }
            }
        }
        self::stamp_current($b, $net($p1), $net($p2), -$c['i1']);
        self::stamp_current($b, $net($s1), $net($s2), -$c['i2']);
    }

    /**
     * Branch row of an ideal transformer in a transient step.
     *
     * @param array $a MNA matrix (by reference)
     * @param array $node TRANSFORMER node
     * @param array $pinnet net index by pin key
     * @param int $row index of its branch row (the primary current)
     */
    private static function stamp_ideal_transformer(array &$a, array $node, array $pinnet, int $row): void {
        $n = part_models::winding_props($node)['ratio'];
        [$p1, $p2, $s1, $s2] = part_models::winding_pins($node);
        foreach ([[$p1, 1], [$p2, -1], [$s1, -$n], [$s2, $n]] as [$pin, $k]) {
            $net = $pinnet[$node['id'] . ':' . $pin];
            if ($net > 0) {
                $a[$net - 1][$row] += $k;
                $a[$row][$net - 1] += $k;
            }
        }
    }

    /**
     * Stamp the output branch of a regulator and its quiescent current from in to gnd.
     *
     * @param array $a MNA matrix (by reference)
     * @param array $b right-hand side (by reference)
     * @param array $node REGULATOR node
     * @param array $pinnet net index by pin key
     * @param int $row index of its branch row (the output current)
     * @param int $state regulator state
     * @param bool $zeroed true when all sources are zeroed: the regulator is then open
     */
    private static function stamp_regulator(
        array &$a,
        array &$b,
        array $node,
        array $pinnet,
        int $row,
        int $state,
        bool $zeroed
    ): void {
        $p = self::props($node);
        $s = regulator_model::sign($p);
        $vin = $pinnet[$node['id'] . ':in'];
        $vgnd = $pinnet[$node['id'] . ':gnd'];
        $vout = $pinnet[$node['id'] . ':out'];
        $add = static function (int $r, int $c, float $k) use (&$a): void {
            if ($r >= 0 && $c >= 0) {
                $a[$r][$c] += $k;
            }
        };
        $add($vin - 1, $row, 1.0);
        $add($vout - 1, $row, -1.0);
        $use = $zeroed ? regulator_model::OFF : $state;
        if ($use === regulator_model::ON) {
            $add($row, $vout - 1, 1.0);
            $add($row, $vgnd - 1, -1.0);
            $b[$row] = (float) $p['vout'];
        } else if ($use === regulator_model::DROPOUT) {
            $add($row, $vout - 1, 1.0);
            $add($row, $vin - 1, -1.0);
            $b[$row] = (float) (-$s * $p['vdrop']);
        } else {
            $a[$row][$row] = 1.0;
            $b[$row] = $use === regulator_model::LIMIT ? (float) ($s * $p['ilim']) : 0.0;
        }
        if ($use !== regulator_model::OFF) {
            self::stamp_current($b, $vgnd, $vin, (float) ($s * $p['iq']));
        }
    }

    /**
     * Readings of a regulator.
     *
     * @param array $node REGULATOR node
     * @param array $pinnet net index by pin key
     * @param array $sol solution vector
     * @param array $branchidx branch row by id
     * @param int $state regulator state
     * @return array v, i, power and regulator
     */
    private static function read_regulator(array $node, array $pinnet, array $sol, array $branchidx, int $state): array {
        $id = $node['id'];
        $v = static function (string $pin) use ($pinnet, $id, $sol): float {
            $net = $pinnet[$id . ':' . $pin];
            return $net === 0 ? 0.0 : $sol[$net - 1];
        };
        $p = self::props($node);
        $io = $sol[$branchidx[$id]];
        $vin = $v('in') - $v('gnd');
        $vout = $v('out') - $v('gnd');
        $iq = $state === regulator_model::OFF ? 0.0 : regulator_model::sign($p) * $p['iq'];
        return [
            'v' => self::round6($vout),
            'i' => self::round6($io),
            'power' => self::round6(($v('in') - $v('out')) * $io + $vin * $iq),
            'regulator' => [
                'state' => regulator_model::NAMES[$state], 'vin' => self::round6($vin), 'vout' => self::round6($vout),
                'iout' => self::round6($io),
            ],
        ];
    }

    /**
     * Winding readings of a transformer in a transient step.
     *
     * @param array $node TRANSFORMER node
     * @param array $pinnet net index by pin key
     * @param array $sol solution vector
     * @param array $branchidx branch row by id
     * @param array $tran transient context
     * @return array v, i and secondary
     */
    private static function read_transformer(array $node, array $pinnet, array $sol, array $branchidx, array $tran): array {
        $id = $node['id'];
        $v = static function (string $pin) use ($pinnet, $id, $sol): float {
            $net = $pinnet[$id . ':' . $pin];
            return $net === 0 ? 0.0 : $sol[$net - 1];
        };
        [$p1, $p2, $s1, $s2] = part_models::winding_pins($node);
        $p = part_models::winding_props($node);
        $v1 = $v($p1) - $v($p2);
        $v2 = $v($s1) - $v($s2);
        if ($p['ideal'] === 1) {
            $i1 = $sol[$branchidx[$id]];
            $i2 = -$p['ratio'] * $i1;
        } else {
            $c = self::coupled($tran, $node);
            $i1 = $c['i1'] + $c['g11'] * $v1 + $c['g12'] * $v2;
            $i2 = $c['i2'] + $c['g12'] * $v1 + $c['g22'] * $v2;
        }
        return [
            'v' => self::round6($v1), 'i' => self::round9($i1),
            'secondary' => ['v' => self::round6($v2), 'i' => self::round9($i2)],
        ];
    }

    /**
     * Stamp the branches of a thyristor, triac or diac in its present state.
     *
     * @param array $a MNA matrix (by reference)
     * @param array $b right-hand side (by reference)
     * @param array $node circuit node
     * @param callable $net pin name to net index
     * @param array|null $st state of the part, or null for blocking
     */
    private static function stamp_thyristor(array &$a, array &$b, array $node, callable $net, ?array $st): void {
        $branches = thyristor_model::branches($node['type'], self::props($node), $st ?? thyristor_model::new_state());
        foreach ($branches as $branch) {
            self::stamp_conductance($a, $net($branch['from']), $net($branch['to']), $branch['g']);
            self::stamp_current($b, $net($branch['from']), $net($branch['to']), $branch['g'] * $branch['offset']);
        }
    }

    /**
     * Stamp the output of a logic gate and the pull-ups of its TTL inputs; with all sources zeroed only the resistances.
     *
     * @param array $a MNA matrix (by reference)
     * @param array $b right-hand side (by reference)
     * @param array $node circuit node
     * @param callable $net pin name to net index
     * @param array|null $st state of the gate, or null for the initial one
     * @param bool $zero true when all sources are zeroed
     */
    private static function stamp_gate(array &$a, array &$b, array $node, callable $net, ?array $st, bool $zero): void {
        foreach (logic_model::branches(self::props($node), $st ?? logic_model::new_state()) as $branch) {
            self::stamp_conductance($a, $net($branch['pin']), 0, $branch['g']);
            if (!$zero) {
                self::stamp_current($b, $net($branch['pin']), 0, $branch['g'] * $branch['v']);
            }
        }
    }

    /**
     * Stamp the conductances and sources of one non-branch part.
     *
     * @param array $a MNA matrix (by reference)
     * @param array $b right-hand side (by reference)
     * @param array $node circuit node
     * @param array $pinnet net index by pin key
     * @param array $leds LED conducting state by id
     * @param array $fuses blown fuse state by id
     * @param bool $zero true to leave the independent current sources out (resistance probe)
     * @param array|null $nl junction voltages of the nonlinear parts by id, or null
     * @param array|null $tran transient context (t, dt, trap, cap, ind) or null for DC
     * @param array|null $thy state of each thyristor, triac, diac and logic gate by id
     */
    private static function stamp_node(
        array &$a,
        array &$b,
        array $node,
        array $pinnet,
        array $leds,
        array $fuses,
        bool $zero = false,
        ?array $nl = null,
        ?array $tran = null,
        ?array $thy = null
    ): void {
        $id = $node['id'];
        $net = static fn(string $pin): int => $pinnet[$id . ':' . $pin];
        $p = self::props($node);
        $gclosed = 1.0 / self::R_SWITCH_CLOSED;
        switch ($node['type']) {
            case 'RESISTOR':
            case 'LAMP':
                self::stamp_conductance($a, $net('a'), $net('b'), 1.0 / $p['resistance']);
                break;
            case 'POTENTIOMETER':
                $raw = max($p['resistance'] * $p['position'], self::R_SWITCH_CLOSED);
                $rwb = max($p['resistance'] * (1 - $p['position']), self::R_SWITCH_CLOSED);
                self::stamp_conductance($a, $net('a'), $net('w'), 1.0 / $raw);
                self::stamp_conductance($a, $net('w'), $net('b'), 1.0 / $rwb);
                break;
            case 'SWITCH':
            case 'SWITCH_TIMED':
                if (self::switch_closed($node, $tran)) {
                    self::stamp_conductance($a, $net('a'), $net('b'), $gclosed);
                }
                break;
            case 'CAPACITOR':
                if ($tran !== null) {
                    $st = $tran['cap'][$id];
                    $g = self::companion_g($tran, $p, true);
                    self::stamp_conductance($a, $net('a'), $net('b'), $g);
                    self::stamp_current($b, $net('a'), $net('b'), $g * $st['v'] + ($tran['trap'] ? $st['i'] : 0.0));
                }
                break;
            case 'INDUCTOR':
                if ($tran !== null) {
                    $st = $tran['ind'][$id];
                    $g = self::companion_g($tran, $p, false);
                    self::stamp_conductance($a, $net('a'), $net('b'), $g);
                    self::stamp_current($b, $net('a'), $net('b'), -($st['i'] + ($tran['trap'] ? $g * $st['v'] : 0.0)));
                }
                break;
            case 'TRANSFORMER':
            case 'AUTOTRANSFORMER':
                self::stamp_transformer($a, $b, $node, $net, $tran);
                break;
            case 'SWITCH_SPDT':
                self::stamp_conductance($a, $net('c'), $net($p['pos'] === 0 ? 'a' : 'b'), $gclosed);
                break;
            case 'FUSE':
                if (empty($fuses[$id])) {
                    self::stamp_conductance($a, $net('a'), $net('b'), $gclosed);
                }
                break;
            case 'CURRENT_SOURCE':
                if (!$zero) {
                    self::stamp_current($b, $net('p'), $net('n'), (float) $p['current']);
                }
                break;
            case 'LED':
                if (!empty($leds[$id])) {
                    self::stamp_conductance($a, $net('a'), $net('k'), 1.0 / $p['rOn']);
                    self::stamp_current($b, $net('a'), $net('k'), $p['vf'] / $p['rOn']);
                }
                break;
            case 'VOLTMETER':
                self::stamp_conductance($a, $net('p'), $net('n'), instruments::meter_current(1.0, (float) $p['rv']));
                break;
            case 'LOGIC_GATE':
                self::stamp_gate($a, $b, $node, $net, $thy[$id] ?? null, $zero);
                break;
            case 'SCR':
            case 'TRIAC':
            case 'DIAC':
                self::stamp_thyristor($a, $b, $node, $net, $thy[$id] ?? null);
                break;
            default:
                if ($nl !== null && !$zero && isset(semi_models::PINS[$node['type']])) {
                    self::stamp_semi($a, $b, $node, $net, $nl[$id]);
                }
                break;
        }
    }

    /**
     * Assemble and solve one linear MNA system for given LED states and blown fuses.
     *
     * @param array $circuit validated DC circuit
     * @param array $pinnet net index by pin key
     * @param int $netcount non-ground net count
     * @param array $branches nodes that need a branch current row
     * @param array $leds LED conducting state by id
     * @param array $fuses blown fuse state by id
     * @param array|null $probe ['p' => net, 'n' => net] to drive a 1 A test current into with all sources zeroed
     * @param array|null $nl junction voltages of the nonlinear parts by id, or null when there are none
     * @param float $shunt extra conductance from every net to ground (Gmin stepping)
     * @param array|null $tran transient context (t, dt, trap, cap, ind, op, init) or null for a DC solution
     * @param array|null $ops op-amp state by id (0 linear, 1 saturated high, -1 saturated low)
     * @param int $unit when not negative, solve for a unit right-hand side in this row only (stability test of an op-amp)
     * @param array|null $regs state of each voltage regulator by id
     * @param array|null $thy state of each thyristor, triac and diac by id
     * @return array|null solution vector or null
     */
    private static function solve_step(
        array $circuit,
        array $pinnet,
        int $netcount,
        array $branches,
        array $leds,
        array $fuses,
        ?array $probe = null,
        ?array $nl = null,
        float $shunt = 0.0,
        ?array $tran = null,
        ?array $ops = null,
        int $unit = -1,
        ?array $regs = null,
        ?array $thy = null
    ): ?array {
        $size = $netcount + count($branches);
        $a = array_fill(0, $size, array_fill(0, $size, 0.0));
        $b = array_fill(0, $size, 0.0);
        for ($i = 0; $i < $netcount; $i++) {
            $a[$i][$i] += self::GMIN + $shunt;
        }
        foreach ($circuit['nodes'] as $node) {
            self::stamp_node($a, $b, $node, $pinnet, $leds, $fuses, $probe !== null, $nl, $tran, $thy);
            if ($node['type'] === 'VCCS') {
                dependent_sources::stamp($a, $pinnet, $node);
            }
        }
        foreach ($branches as $idx => $node) {
            $row = $netcount + $idx;
            if ($node['type'] === 'OPAMP') {
                self::stamp_opamp($a, $b, $node, $pinnet, $row, $ops[$node['id']] ?? 0, $probe !== null, $tran);
                continue;
            }
            if ($node['type'] === 'REGULATOR') {
                $state = $regs[$node['id']] ?? regulator_model::ON;
                self::stamp_regulator($a, $b, $node, $pinnet, $row, $state, $probe !== null);
                continue;
            }
            if (part_models::is_transformer($node)) {
                self::stamp_ideal_transformer($a, $node, $pinnet, $row);
                continue;
            }
            [$pinp, $pinn] = self::BRANCH_PINS[$node['type']];
            $np = $pinnet[$node['id'] . ':' . $pinp];
            $nn = $pinnet[$node['id'] . ':' . $pinn];
            if ($np > 0) {
                $a[$np - 1][$row] += 1.0;
                $a[$row][$np - 1] += 1.0;
            }
            if ($nn > 0) {
                $a[$nn - 1][$row] -= 1.0;
                $a[$row][$nn - 1] -= 1.0;
            }
            $b[$row] = $probe === null ? self::source_voltage($node, $tran) : 0.0;
            if ($node['type'] === 'AMMETER') {
                $a[$row][$row] -= self::props($node)['ri'];
            }
            if ($node['type'] === 'BATTERY') {
                // The terminal voltage is the EMF minus the drop on the internal resistance.
                $a[$row][$row] -= self::props($node)['rint'];
            }
            dependent_sources::stamp($a, $pinnet, $node, $row);
        }
        if ($probe !== null) {
            self::stamp_current($b, $probe['p'], $probe['n'], 1.0);
        }
        if ($unit >= 0) {
            $b = array_fill(0, $size, 0.0);
            $b[$unit] = 1.0;
        }
        return self::solve_linear($a, $b);
    }

    /**
     * Stamp the output branch of an op-amp: the controlled source equation (with a backward-Euler lag in a transient
     * step) or a fixed rail voltage.
     *
     * @param array $a MNA matrix (by reference)
     * @param array $b right-hand side (by reference)
     * @param array $node OPAMP node
     * @param array $pinnet net index by pin key
     * @param int $row index of its branch row
     * @param int $state 0 linear, 1 saturated high, -1 saturated low
     * @param bool $zeroed true when all sources are zeroed
     * @param array|null $tran transient context or null
     */
    private static function stamp_opamp(
        array &$a,
        array &$b,
        array $node,
        array $pinnet,
        int $row,
        int $state,
        bool $zeroed,
        ?array $tran
    ): void {
        $p = self::props($node);
        $inp = $pinnet[$node['id'] . ':inp'];
        $inn = $pinnet[$node['id'] . ':inn'];
        $out = $pinnet[$node['id'] . ':out'];
        if ($out > 0) {
            $a[$out - 1][$row] += 1.0;
            $a[$row][$out - 1] += 1.0;
        }
        if ($state !== 0) {
            $b[$row] = $zeroed ? 0.0 : ($state > 0 ? (float) $p['vpos'] : (float) $p['vneg']);
            return;
        }
        $gain = opamp_model::gain($p);
        $k = opamp_model::lag_factor($p, $tran);
        if ($out > 0) {
            $a[$row][$out - 1] = 1.0 + $k;
        }
        $slope = $k == 0.0 ? $gain : $k * $gain;
        if ($inp > 0) {
            $a[$row][$inp - 1] -= $slope;
        }
        if ($inn > 0) {
            $a[$row][$inn - 1] += $slope;
        }
        $b[$row] = $k == 0.0 ? 0.0 : $tran['op'][$node['id']];
    }

    /**
     * Resistance an ohmmeter sees between its pins: every source zeroed, a 1 A test current driven in.
     *
     * @param array $circuit validated DC circuit
     * @param array $node OHMMETER node
     * @param array $ctx pinnet, netcount, branches, leds, fuses
     * @return float|null ohms, or null when the pins are not connected through anything
     */
    private static function measure_resistance(array $circuit, array $node, array $ctx): ?float {
        $probe = ['p' => $ctx['pinnet'][$node['id'] . ':p'], 'n' => $ctx['pinnet'][$node['id'] . ':n']];
        $args = [$circuit, $ctx['pinnet'], $ctx['netcount'], $ctx['branches'], $ctx['leds'], $ctx['fuses'], $probe];
        $sol = self::solve_step(...$args, ...[null, 0.0, null, $ctx['ops']]);
        if ($sol === null) {
            return 0.0;
        }
        $netv = static fn(int $net): float => $net === 0 ? 0.0 : $sol[$net - 1];
        $r = $netv($probe['p']) - $netv($probe['n']);
        return abs($r) > self::OHM_OPEN ? null : round(max(0.0, $r), 3);
    }

    /**
     * Reading of an ohmmeter in diode test mode: every source is zeroed, a 3 V test source behind 2 kOhm is connected to
     * the pins and the circuit is solved with its semiconductors.
     *
     * @param array $circuit validated, expanded circuit
     * @param array $node OHMMETER node
     * @return float|null volts across the pins, or null (open) above 2.5 V and when the circuit cannot be solved
     */
    private static function diode_test(array $circuit, array $node): ?float {
        $zero = [
            'VOLTAGE_SOURCE' => ['voltage'], 'CURRENT_SOURCE' => ['current'], 'BATTERY' => ['emf'],
            'WAVE_SOURCE' => ['amplitude', 'offset'],
        ];
        foreach ($circuit['nodes'] as $i => $n) {
            foreach ($zero[$n['type']] ?? [] as $key) {
                $circuit['nodes'][$i]['props'][$key] = 0;
            }
        }
        $id = $node['id'];
        $source = $id . '_test';
        $resistor = $id . '_testr';
        $circuit['nodes'][] = ['id' => $source, 'type' => 'CURRENT_SOURCE', 'props' => ['current' => 3 / 2000]];
        $circuit['nodes'][] = ['id' => $resistor, 'type' => 'RESISTOR', 'props' => ['resistance' => 2000]];
        $leads = [[$source . ':p', 'p'], [$source . ':n', 'n'], [$resistor . ':a', 'p'], [$resistor . ':b', 'n']];
        foreach ($leads as $k => [$from, $pin]) {
            $circuit['wires'][] = ['id' => $source . 'w' . $k, 'from' => $from, 'to' => $id . ':' . $pin];
        }
        $setup = self::prepare($circuit);
        if ($setup === null) {
            return null;
        }
        $states = self::new_states($circuit);
        $r = self::settle($circuit, $setup, $states);
        if ($r['status'] !== 'ok') {
            return null;
        }
        $netv = static fn(int $net): float => $net === 0 ? 0.0 : $r['sol'][$net - 1];
        $v = $netv($setup['pinnet'][$id . ':p']) - $netv($setup['pinnet'][$id . ':n']);
        return $v > 2.5 ? null : round(max(0.0, $v), 3);
    }

    /**
     * Readings of a diode, bipolar or field-effect transistor at the solved node voltages.
     *
     * @param array $node circuit node
     * @param callable $vof voltage between two named pins of the node
     * @return array v, i, power and semi (the part specific readings)
     */
    private static function read_semi(array $node, callable $vof): array {
        $p = self::props($node);
        $type = $node['type'];
        $s = self::polarity($type);
        if ($type === 'NPN' || $type === 'PNP') {
            $vbe = $s * $vof('b', 'e');
            $vbc = $s * $vof('b', 'c');
            $vce = $s * $vof('c', 'e');
            $ev = semi_models::bjt_eval($p, $vbe, $vbc);
            $ie = $ev['ic'] + $ev['ib'];
            return [
                'v' => self::round6($vce),
                'i' => self::round9($ev['ic']),
                'power' => self::round9($vbe * $ev['ib'] + $vce * $ev['ic']),
                'semi' => [
                    'ib' => self::round9($ev['ib']),
                    'ic' => self::round9($ev['ic']),
                    'ie' => self::round9($ie),
                    'vbe' => self::round6($vbe),
                    'vce' => self::round6($vce),
                    'beta' => $ev['ib'] > 1e-12 ? round($ev['ic'] / $ev['ib'], 3) : null,
                    'region' => semi_models::bjt_region($vbe, $vbc),
                ],
            ];
        }
        if ($type === 'NJFET' || $type === 'PJFET') {
            $vgs = $s * $vof('g', 's');
            $vds = $s * $vof('d', 's');
            $ev = semi_models::jfet_eval($p, $s, $vgs, $s * $vof('g', 'd'));
            return [
                'v' => self::round6($vds),
                'i' => self::round9($ev['ic']),
                'power' => self::round9($vgs * $ev['ib'] + $vds * $ev['ic']),
                'semi' => [
                    'id' => self::round9($ev['ic']),
                    'ig' => self::round9($ev['ib']),
                    'vgs' => self::round6($vgs),
                    'vds' => self::round6($vds),
                    'region' => $ev['region'],
                ],
            ];
        }
        if ($type === 'NMOS' || $type === 'PMOS') {
            $vgs = $s * $vof('g', 's');
            $vds = $s * $vof('d', 's');
            $ev = semi_models::mos_eval($p, $vgs, $vds);
            return [
                'v' => self::round6($vds),
                'i' => self::round9($ev['ids']),
                'power' => self::round9($vds * $ev['ids']),
                'semi' => [
                    'id' => self::round9($ev['ids']),
                    'vgs' => self::round6($vgs),
                    'vds' => self::round6($vds),
                    'region' => $ev['region'],
                ],
            ];
        }
        $vd = $vof('a', 'k');
        [$i] = semi_models::diode_eval($type, $p, $vd);
        $region = 'reverse';
        if ($i >= self::FORWARD_CURRENT) {
            $region = 'forward';
        } else if ($type === 'ZENER' && $i <= -self::FORWARD_CURRENT) {
            $region = 'breakdown';
        }
        $power = $vd * $i;
        $overload = $type === 'ZENER' ? $power > $p['maxPower'] : $i > $p['maxCurrent'];
        return [
            'v' => self::round6($vd),
            'i' => self::round9($i),
            'power' => self::round9($power),
            'semi' => ['region' => $region, 'overload' => $overload],
        ];
    }

    /**
     * Voltage, current and special readings of one part from a converged solution.
     *
     * @param array $node circuit node
     * @param array $pinnet net index by pin key
     * @param array $sol solution vector
     * @param array $branchidx branch row by node id
     * @param array $leds LED conducting state by id
     * @param array $fuses blown fuse state by id
     * @param array|null $tran transient context or null for DC
     * @return array|null ['v' => , 'i' => , optional 'power' => ] or null for parts without readings
     */
    private static function read_part(
        array $node,
        array $pinnet,
        array $sol,
        array $branchidx,
        array $leds,
        array $fuses,
        ?array $tran = null
    ): ?array {
        $id = $node['id'];
        $netv = static fn(int $net): float => $net === 0 ? 0.0 : $sol[$net - 1];
        $vof = static fn(string $pa, string $pb): float => $netv($pinnet[$id . ':' . $pa]) - $netv($pinnet[$id . ':' . $pb]);
        $p = self::props($node);
        $r6 = static fn(float $x) => self::round6($x);
        if (isset(dependent_sources::PINS[$node['type']])) {
            $branch = isset($branchidx[$id]) ? $sol[$branchidx[$id]] : 0.0;
            return ['v' => $r6($vof('p', 'n')), 'i' => self::round9(dependent_sources::current($node, $vof('cp', 'cn'), $branch))];
        }
        switch ($node['type']) {
            case 'VOLTAGE_SOURCE':
            case 'WAVE_SOURCE':
            case 'BATTERY':
                return ['v' => $r6($vof('p', 'n')), 'i' => $r6(-$sol[$branchidx[$id]])];
            case 'CAPACITOR':
            case 'INDUCTOR':
                $cap = $node['type'] === 'CAPACITOR';
                $v = $vof('a', 'b');
                if ($tran === null) {
                    $cur = $cap ? 0.0 : $sol[$branchidx[$id]];
                } else {
                    $g = self::companion_g($tran, $p, $cap);
                    $st = $cap ? $tran['cap'][$id] : $tran['ind'][$id];
                    $cur = $cap
                        ? $g * ($v - $st['v']) - ($tran['trap'] ? $st['i'] : 0.0)
                        : $st['i'] + $g * ($v + ($tran['trap'] ? $st['v'] : 0.0));
                }
                return ['v' => $r6($v), 'i' => self::round9($cur)];
            case 'AMMETER':
                return ['v' => $r6($vof('p', 'n')), 'i' => $r6($sol[$branchidx[$id]])];
            case 'VOLTMETER':
            case 'LCR_METER':
            case 'FREQ_COUNTER':
                $current = instruments::meter_current($vof('p', 'n'), (float) ($p['rv'] ?? 0));
                return ['v' => $r6($vof('p', 'n')), 'i' => self::round9($current)];
            case 'OPAMP':
                return ['v' => $r6($netv($pinnet[$id . ':out'])), 'i' => $r6(-$sol[$branchidx[$id]])];
            case 'WATTMETER':
                return ['v' => $r6($vof('vp', 'vn')), 'i' => $r6($sol[$branchidx[$id]])];
            case 'CURRENT_SOURCE':
                return ['v' => $r6($vof('p', 'n')), 'i' => $r6((float) $p['current'])];
            case 'RESISTOR':
            case 'LAMP':
                return ['v' => $r6($vof('a', 'b')), 'i' => $r6($vof('a', 'b') / $p['resistance'])];
            case 'POTENTIOMETER':
                $vaw = $r6($vof('a', 'w'));
                $vwb = $r6($vof('w', 'b'));
                $iaw = $r6($vof('a', 'w') / max($p['resistance'] * $p['position'], self::R_SWITCH_CLOSED));
                $iwb = $r6($vof('w', 'b') / max($p['resistance'] * (1 - $p['position']), self::R_SWITCH_CLOSED));
                return [
                    'v' => $r6($vof('a', 'b')),
                    'i' => $iaw,
                    'power' => $r6($r6($vaw * $iaw) + $r6($vwb * $iwb)),
                ];
            case 'SWITCH':
            case 'SWITCH_TIMED':
                return [
                    'v' => $r6($vof('a', 'b')),
                    'i' => self::switch_closed($node, $tran) ? $r6($vof('a', 'b') / self::R_SWITCH_CLOSED) : 0,
                ];
            case 'SWITCH_SPDT':
                $to = $p['pos'] === 0 ? 'a' : 'b';
                return ['v' => $r6($vof('c', $to)), 'i' => $r6($vof('c', $to) / self::R_SWITCH_CLOSED)];
            case 'FUSE':
                return [
                    'v' => $r6($vof('a', 'b')),
                    'i' => !empty($fuses[$id]) ? 0 : $r6($vof('a', 'b') / self::R_SWITCH_CLOSED),
                ];
            case 'LED':
                $v = $vof('a', 'k');
                $cur = !empty($leds[$id]) ? max(0.0, ($v - $p['vf']) / $p['rOn']) : 0.0;
                return ['v' => $r6($v), 'i' => $r6($cur)];
            default:
                return isset(semi_models::PINS[$node['type']]) ? self::read_semi($node, $vof) : null;
        }
    }

    /**
     * Whether the linear operating point of an op-amp is stable: raising the voltage of its controlled source must raise
     * its output (negative feedback).
     *
     * @param array $circuit validated circuit
     * @param array $setup result of prepare()
     * @param array $states leds, fuses, ops, nl and optional tran
     * @param array $node OPAMP node
     * @return bool
     */
    private static function opamp_stable(array $circuit, array $setup, array $states, array $node): bool {
        $out = $setup['pinnet'][$node['id'] . ':out'];
        if ($out === 0) {
            return true;
        }
        $sol = self::solve_step(
            $circuit,
            $setup['pinnet'],
            $setup['netcount'],
            $setup['branches'],
            $states['leds'],
            $states['fuses'],
            null,
            $states['nl'] ? $states['nl'] : null,
            0.0,
            $states['tran'] ?? null,
            $states['ops'],
            $setup['branchidx'][$node['id']],
            $states['regs'],
            $states['thy']
        );
        return $sol === null || $sol[$out - 1] > 0;
    }

    /**
     * Update LED, fuse and op-amp states from a solution.
     *
     * @param array $circuit validated DC circuit
     * @param array $setup result of prepare()
     * @param array $sol solution vector
     * @param array $states leds, fuses, ops, nl and optional tran (by reference: LED, fuse and op-amp states change)
     * @return bool whether any state changed
     */
    private static function update_states(array $circuit, array $setup, array $sol, array &$states): bool {
        $changed = false;
        $pinnet = $setup['pinnet'];
        $tran = $states['tran'] ?? null;
        $leds = &$states['leds'];
        $fuses = &$states['fuses'];
        $netv = static fn(int $net): float => $net === 0 ? 0.0 : $sol[$net - 1];
        foreach ($circuit['nodes'] as $node) {
            $id = $node['id'];
            if ($node['type'] === 'LED') {
                $p = self::props($node);
                $vd = $netv($pinnet[$id . ':a']) - $netv($pinnet[$id . ':k']);
                if (!$leds[$id] && $vd > $p['vf'] + self::LED_EPS) {
                    $leds[$id] = true;
                    $changed = true;
                } else if ($leds[$id] && ($vd - $p['vf']) / $p['rOn'] < -self::LED_EPS) {
                    $leds[$id] = false;
                    $changed = true;
                }
            } else if ($node['type'] === 'OPAMP') {
                $p = self::props($node);
                $vd = $netv($pinnet[$id . ':inp']) - $netv($pinnet[$id . ':inn']);
                $was = $states['ops'][$id];
                $next = opamp_model::next_state(
                    $p,
                    $was,
                    $vd,
                    $netv($pinnet[$id . ':out']),
                    $tran,
                    $tran !== null ? (float) ($tran['op'][$id] ?? 0.0) : 0.0
                );
                if ($was === 0 && !self::opamp_stable($circuit, $setup, $states, $node)) {
                    // A linear solution with net positive feedback exists on paper but is not stable: the output goes to a rail.
                    $next = $vd >= 0 ? 1 : -1;
                } else if ($was !== 0 && $next === 0) {
                    // A rail that is not consistent: the linear region is the next guess unless it is unstable (positive
                    // feedback), then the other rail is.
                    $states['ops'][$id] = 0;
                    $next = self::opamp_stable($circuit, $setup, $states, $node) ? 0 : -$was;
                    $states['ops'][$id] = $was;
                }
                if ($next !== $states['ops'][$id]) {
                    $states['ops'][$id] = $next;
                    $changed = true;
                }
            } else if ($node['type'] === 'REGULATOR') {
                $p = self::props($node);
                $s = regulator_model::sign($p);
                $vgnd = $netv($pinnet[$id . ':gnd']);
                $next = regulator_model::next_state(
                    $p,
                    $states['regs'][$id],
                    $s * ($netv($pinnet[$id . ':in']) - $vgnd),
                    $s * ($netv($pinnet[$id . ':out']) - $vgnd),
                    $s * $sol[$setup['branchidx'][$id]]
                );
                if ($next !== $states['regs'][$id]) {
                    $states['regs'][$id] = $next;
                    $changed = true;
                }
            } else if ($node['type'] === 'FUSE' && !$fuses[$id]) {
                $p = self::props($node);
                $vd = $netv($pinnet[$id . ':a']) - $netv($pinnet[$id . ':b']);
                if (abs($vd / self::R_SWITCH_CLOSED) > $p['ratedCurrent'] * (1 + self::FUSE_EPS)) {
                    $fuses[$id] = true;
                    $changed = true;
                }
            }
        }
        $changed = self::update_gates($circuit, $setup, $sol, $states) || $changed;
        return self::update_thyristors($circuit, $setup, $sol, $states, $changed);
    }

    /**
     * Let the first logic gate whose input levels changed take them over: one gate per pass.
     *
     * @param array $circuit validated circuit
     * @param array $setup result of prepare()
     * @param array $sol solution vector
     * @param array $states thy (by reference)
     * @return bool whether a state changed
     */
    private static function update_gates(array $circuit, array $setup, array $sol, array &$states): bool {
        foreach ($circuit['nodes'] as $node) {
            if ($node['type'] !== 'LOGIC_GATE') {
                continue;
            }
            $vof = self::ground_voltage($node['id'], $setup['pinnet'], $sol);
            if (logic_model::update(self::props($node), $states['thy'][$node['id']], $vof)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Voltage against ground of the pins of one node.
     *
     * @param string $id node id
     * @param array $pinnet net index by pin key
     * @param array $sol solution vector
     * @return callable pin name to volts
     */
    private static function ground_voltage(string $id, array $pinnet, array $sol): callable {
        return static function (string $pin) use ($id, $pinnet, $sol): float {
            $net = $pinnet[$id . ':' . $pin];
            return $net === 0 ? 0.0 : $sol[$net - 1];
        };
    }

    /**
     * Update the thyristor, triac and diac states: gates and turn-on first, turn-off only when nothing else changed.
     *
     * @param array $circuit validated circuit
     * @param array $setup result of prepare()
     * @param array $sol solution vector
     * @param array $states thy and blocked (by reference)
     * @param bool $before whether another state already changed in this pass
     * @return bool whether any state changed
     */
    private static function update_thyristors(array $circuit, array $setup, array $sol, array &$states, bool $before): bool {
        $parts = [];
        foreach ($circuit['nodes'] as $node) {
            if (isset(thyristor_model::PINS[$node['type']])) {
                $parts[] = self::thyristor_part($node, $setup['pinnet'], $sol);
            }
        }
        $changed = $before;
        foreach ($parts as $part) {
            $changed = thyristor_model::trigger($part, $states['thy'][$part['id']], $states['blocked']) || $changed;
        }
        if ($changed) {
            return true;
        }
        foreach ($parts as $part) {
            $changed = thyristor_model::release($part, $states['thy'][$part['id']], $states['blocked']) || $changed;
        }
        return $changed;
    }

    /**
     * A thyristor, triac or diac in the form thyristor_model takes.
     *
     * @param array $node circuit node
     * @param array $pinnet net index by pin key
     * @param array $sol solution vector
     * @return array id, type, p and vof
     */
    private static function thyristor_part(array $node, array $pinnet, array $sol): array {
        $id = $node['id'];
        $netv = static fn(int $net): float => $net === 0 ? 0.0 : $sol[$net - 1];
        $vof = static fn(string $pa, string $pb): float => $netv($pinnet[$id . ':' . $pa]) - $netv($pinnet[$id . ':' . $pb]);
        return ['id' => $id, 'type' => $node['type'], 'p' => self::props($node), 'vof' => $vof];
    }

    /**
     * Junction voltages of a nonlinear part, normalised to NPN / NMOS polarity, from a solution vector.
     *
     * @param array $node circuit node
     * @param array $pinnet net index by pin key
     * @param array $sol solution vector
     * @return float[]
     */
    private static function junction_voltages(array $node, array $pinnet, array $sol): array {
        $id = $node['id'];
        $netv = static fn(int $net): float => $net === 0 ? 0.0 : $sol[$net - 1];
        $vof = static fn(string $pa, string $pb): float => $netv($pinnet[$id . ':' . $pa]) - $netv($pinnet[$id . ':' . $pb]);
        $s = self::polarity($node['type']);
        if (isset(semi_models::TWO_JUNCTION_PINS[$node['type']])) {
            [$control, $output, $common] = semi_models::TWO_JUNCTION_PINS[$node['type']];
            return [$s * $vof($control, $common), $s * $vof($control, $output)];
        }
        if ($node['type'] === 'NMOS' || $node['type'] === 'PMOS') {
            return [$s * $vof('g', 's'), $s * $vof('d', 's')];
        }
        return [$vof('a', 'k')];
    }

    /**
     * Limit the change of the junction voltages of one part between two Newton iterations.
     *
     * @param array $node circuit node
     * @param float[] $vnew voltages from the latest solution
     * @param float[] $vold voltages the latest solution was linearised at
     * @return float[]
     */
    private static function limit_junctions(array $node, array $vnew, array $vold): array {
        $p = self::props($node);
        if ($node['type'] === 'NPN' || $node['type'] === 'PNP') {
            return semi_models::bjt_limit($p, $vnew, $vold);
        }
        if ($node['type'] === 'NJFET' || $node['type'] === 'PJFET') {
            return semi_models::jfet_limit($p, $vnew, $vold);
        }
        if ($node['type'] === 'NMOS' || $node['type'] === 'PMOS') {
            return [semi_models::steplim($vnew[0], $vold[0]), semi_models::steplim($vnew[1], $vold[1])];
        }
        return [semi_models::diode_limit($node['type'], $p, $vnew[0], $vold[0])];
    }

    /**
     * Move the op-amps between linear and saturated states between Newton iterations.
     *
     * @param array $circuit validated circuit
     * @param array $pinnet net index by pin key
     * @param array $sol latest solution
     * @param array $states ops and optional tran (by reference)
     * @return bool true when no state changed
     */
    private static function step_opamps(array $circuit, array $pinnet, array $sol, array &$states): bool {
        $steady = true;
        $tran = $states['tran'] ?? null;
        foreach ($circuit['nodes'] as $node) {
            if ($node['type'] !== 'OPAMP') {
                continue;
            }
            $id = $node['id'];
            $v = static fn(string $pin): float => $pinnet[$id . ':' . $pin] === 0 ? 0.0 : $sol[$pinnet[$id . ':' . $pin] - 1];
            $next = opamp_model::next_state(
                self::props($node),
                $states['ops'][$id],
                $v('inp') - $v('inn'),
                $v('out'),
                $tran,
                $tran !== null ? (float) ($tran['op'][$id] ?? 0.0) : 0.0
            );
            if ($next !== $states['ops'][$id]) {
                $states['ops'][$id] = $next;
                $steady = false;
            }
        }
        return $steady;
    }

    /**
     * Newton-Raphson iteration of the nonlinear parts for fixed LED and fuse states.
     *
     * @param array $circuit validated DC circuit
     * @param array $base pinnet, netcount, branches
     * @param array $states leds, fuses and nl (junction voltages by id, updated in place)
     * @param float $shunt extra conductance from every net to ground
     * @return array sol (or null), noconv, problem
     */
    private static function newton_solve(array $circuit, array $base, array &$states, float $shunt): array {
        $problem = '';
        $vntol = !empty($states['tran']['init']) ? self::VNTOL_INIT : self::VNTOL;
        for ($iter = 0; $iter < self::MAX_NEWTON; $iter++) {
            $sol = self::solve_step(
                $circuit,
                $base['pinnet'],
                $base['netcount'],
                $base['branches'],
                $states['leds'],
                $states['fuses'],
                null,
                $states['nl'],
                $shunt,
                $states['tran'] ?? null,
                $states['ops'],
                -1,
                $states['regs'],
                $states['thy']
            );
            if ($sol === null) {
                return ['sol' => null, 'noconv' => false, 'problem' => ''];
            }
            $done = true;
            $worst = 0.0;
            foreach ($circuit['nodes'] as $node) {
                if (!isset($states['nl'][$node['id']])) {
                    continue;
                }
                $vold = $states['nl'][$node['id']];
                $vnew = self::junction_voltages($node, $base['pinnet'], $sol);
                $vlim = self::limit_junctions($node, $vnew, $vold);
                foreach ($vnew as $k => $unused) {
                    $change = abs($vnew[$k] - $vold[$k]);
                    $tol = $vntol + self::RELTOL * max(abs($vnew[$k]), abs($vold[$k]));
                    if ($vlim[$k] !== $vnew[$k] || $change > $tol) {
                        $done = false;
                        if ($change > $worst) {
                            $worst = $change;
                            $problem = $node['id'];
                        }
                    }
                }
                $states['nl'][$node['id']] = $vlim;
            }
            if (!self::step_opamps($circuit, $base['pinnet'], $sol, $states)) {
                $done = false;
            }
            if ($done) {
                return ['sol' => $sol, 'noconv' => false, 'problem' => ''];
            }
        }
        return ['sol' => null, 'noconv' => true, 'problem' => $problem];
    }

    /**
     * Newton solve with Gmin stepping as the fallback when the direct start does not settle.
     *
     * @param array $circuit validated DC circuit
     * @param array $base pinnet, netcount, branches
     * @param array $states leds, fuses and nl (by reference)
     * @return array sol (or null), noconv, problem
     */
    private static function solve_nonlinear(array $circuit, array $base, array &$states): array {
        $r = self::newton_solve($circuit, $base, $states, 0.0);
        if ($r['sol'] !== null || !$r['noconv']) {
            return $r;
        }
        foreach ($states['nl'] as $id => $v) {
            $states['nl'][$id] = array_fill(0, count($v), 0.0);
        }
        for ($e = -2; $e >= -11; $e--) {
            $r = self::newton_solve($circuit, $base, $states, pow(10, $e));
            if ($r['sol'] === null) {
                return $r;
            }
        }
        return self::newton_solve($circuit, $base, $states, 0.0);
    }

    /**
     * Net structure and branch rows of a circuit. A transient run has no branch row for inductors (companion model).
     *
     * @param array $circuit validated circuit
     * @param bool $transient true when the inductors use the companion model
     * @return array|null pinnet, netcount, branches, branchidx, or null without a ground
     */
    public static function prepare(array $circuit, bool $transient = false): ?array {
        $nets = self::build_nets($circuit);
        if (!$nets['hasGround']) {
            return null;
        }
        $branches = [];
        foreach ($circuit['nodes'] as $node) {
            $ideal = $transient && part_models::is_transformer($node) && self::props($node)['ideal'] === 1;
            if ($ideal || (isset(self::BRANCH_PINS[$node['type']]) && !($transient && $node['type'] === 'INDUCTOR'))) {
                $branches[] = $node;
            }
        }
        $branchidx = [];
        foreach ($branches as $i => $node) {
            $branchidx[$node['id']] = $nets['netCount'] + $i;
        }
        return [
            'pinnet' => $nets['pinNet'], 'netcount' => $nets['netCount'], 'branches' => $branches, 'branchidx' => $branchidx,
        ];
    }

    /**
     * Initial LED, fuse and semiconductor states of a circuit.
     *
     * @param array $circuit validated circuit
     * @return array leds, fuses, nl and ops
     */
    public static function new_states(array $circuit): array {
        $states = ['leds' => [], 'fuses' => [], 'nl' => [], 'ops' => [], 'regs' => [], 'thy' => [], 'blocked' => []];
        foreach ($circuit['nodes'] as $node) {
            if ($node['type'] === 'OPAMP') {
                $states['ops'][$node['id']] = 0;
            } else if ($node['type'] === 'REGULATOR') {
                $states['regs'][$node['id']] = regulator_model::ON;
            } else if ($node['type'] === 'LED') {
                $states['leds'][$node['id']] = false;
            } else if ($node['type'] === 'FUSE') {
                $states['fuses'][$node['id']] = false;
            } else if (isset(thyristor_model::PINS[$node['type']])) {
                $states['thy'][$node['id']] = thyristor_model::new_state();
            } else if ($node['type'] === 'LOGIC_GATE') {
                $states['thy'][$node['id']] = logic_model::new_state();
            } else if (isset(semi_models::PINS[$node['type']])) {
                $two = count(semi_models::PINS[$node['type']]) === 3;
                $states['nl'][$node['id']] = $two ? [0.0, 0.0] : [0.0];
            }
        }
        return $states;
    }

    /**
     * Find the state-consistent solution of one solve (DC, or one transient time point).
     *
     * @param array $circuit validated circuit
     * @param array $setup result of prepare()
     * @param array $states leds, fuses, nl and optional tran (by reference, updated in place)
     * @return array status (ok, short_circuit, no_convergence, open_circuit), sol and problem
     */
    public static function settle(array $circuit, array $setup, array &$states): array {
        $pinnet = $setup['pinnet'];
        $netcount = $setup['netcount'];
        $branches = $setup['branches'];
        $parts = count($states['leds']) + count($states['fuses']) + count($states['ops']) + count($states['regs']);
        $maxiter = max(20, 2 * $parts + 4 * count($states['thy']) + 4);
        $states['blocked'] = [];
        $sol = null;
        for ($iter = 0; $iter < $maxiter; $iter++) {
            if ($states['nl']) {
                $ctx = ['pinnet' => $pinnet, 'netcount' => $netcount, 'branches' => $branches];
                $r = self::solve_nonlinear($circuit, $ctx, $states);
                if ($r['noconv']) {
                    return ['status' => 'no_convergence', 'sol' => null, 'problem' => $r['problem']];
                }
                $sol = $r['sol'];
            } else {
                $sol = self::solve_step(
                    $circuit,
                    $pinnet,
                    $netcount,
                    $branches,
                    $states['leds'],
                    $states['fuses'],
                    null,
                    null,
                    0.0,
                    $states['tran'] ?? null,
                    $states['ops'],
                    -1,
                    $states['regs'],
                    $states['thy']
                );
            }
            if ($sol === null) {
                return ['status' => 'short_circuit', 'sol' => null, 'problem' => ''];
            }
            if (!self::update_states($circuit, $setup, $sol, $states)) {
                break;
            }
        }
        for ($i = 0; $i < $netcount; $i++) {
            if (abs($sol[$i]) > self::OPEN_VOLTAGE) {
                return ['status' => 'open_circuit', 'sol' => null, 'problem' => ''];
            }
        }
        return ['status' => 'ok', 'sol' => $sol, 'problem' => ''];
    }

    /**
     * Voltages, currents, powers and states of every part from a solution of settle().
     *
     * @param array $circuit validated circuit
     * @param array $setup result of prepare()
     * @param array $states leds, fuses and optional tran
     * @param array $sol solution vector
     * @return array result with status ok
     */
    public static function collect(array $circuit, array $setup, array $states, array $sol): array {
        $pinnet = $setup['pinnet'];
        $tran = $states['tran'] ?? null;
        $leds = $states['leds'];
        $fuses = $states['fuses'];
        $pinvoltages = [];
        foreach ($pinnet as $key => $net) {
            $pinvoltages[$key] = self::round6($net === 0 ? 0.0 : $sol[$net - 1]);
        }
        $out = [
            'status' => 'ok', 'voltages' => [], 'currents' => [], 'powers' => [], 'pinVoltages' => $pinvoltages,
            'leds' => [], 'lamps' => [], 'fuses' => [], 'resistances' => [], 'semis' => [], 'opamps' => [],
            'regulators' => [], 'problem' => '',
        ];
        $rctx = [
            'pinnet' => $pinnet, 'netcount' => $setup['netcount'], 'branches' => $setup['branches'], 'leds' => $leds,
            'fuses' => $fuses, 'ops' => $states['ops'],
        ];
        foreach ($circuit['nodes'] as $node) {
            if (isset(thyristor_model::PINS[$node['type']])) {
                $id = $node['id'];
                $r = thyristor_model::read(self::thyristor_part($node, $pinnet, $sol), $states['thy'][$id]);
                $out['voltages'][$id] = self::round6($r['v']);
                $out['currents'][$id] = self::round9($r['i']);
                $out['powers'][$id] = self::round9($r['power']);
                $out['thyristors'][$id] = [
                    'state' => $r['on'] ? 'on' : 'off', 'ia' => self::round9($r['i']), 'ig' => self::round9($r['ig']),
                    'vak' => self::round6($r['v']),
                ];
                continue;
            }
            if ($node['type'] === 'LOGIC_GATE') {
                $id = $node['id'];
                $r = logic_model::read(self::props($node), $states['thy'][$id], self::ground_voltage($id, $pinnet, $sol));
                $out['voltages'][$id] = self::round6($r['v']);
                $out['currents'][$id] = self::round9($r['i']);
                $out['powers'][$id] = self::round9($r['v'] * $r['i']);
                $out['gates'][$id] = ['inputs' => $r['inputs'], 'output' => $r['output'], 'vout' => self::round6($r['v'])];
                continue;
            }
            if ($node['type'] === 'OHMMETER') {
                if ($tran === null) {
                    // In diode test mode the reading is in volts.
                    $out['resistances'][$node['id']] = self::props($node)['mode'] === 1
                        ? self::diode_test($circuit, $node) : self::measure_resistance($circuit, $node, $rctx);
                }
                continue;
            }
            if ($node['type'] === 'REGULATOR') {
                $r = self::read_regulator($node, $pinnet, $sol, $setup['branchidx'], $states['regs'][$node['id']]);
            } else if (part_models::is_transformer($node) && $tran !== null) {
                $r = self::read_transformer($node, $pinnet, $sol, $setup['branchidx'], $tran);
            } else {
                $r = self::read_part($node, $pinnet, $sol, $setup['branchidx'], $leds, $fuses, $tran);
            }
            if ($r === null) {
                continue;
            }
            $id = $node['id'];
            $p = self::props($node);
            $out['voltages'][$id] = $r['v'];
            $out['currents'][$id] = $r['i'];
            self::collect_stored($out, $node, $p, $r);
            if (isset($r['semi'])) {
                $out['semis'][$id] = $r['semi'];
            }
            if (isset($r['regulator'])) {
                $out['regulators'][$id] = $r['regulator'];
            }
            if (isset($r['secondary'])) {
                $out['voltages'][$id . ':s'] = $r['secondary']['v'];
                $out['currents'][$id . ':s'] = $r['secondary']['i'];
                $out['powers'][$id . ':s'] = self::round6($r['secondary']['v'] * $r['secondary']['i']);
                $out['powers'][$id] = self::round6($r['v'] * $r['i']);
            }
            if (isset($r['power'])) {
                $out['powers'][$id] = $r['power'];
            } else if (in_array($node['type'], self::POWER_TYPES, true)) {
                $out['powers'][$id] = self::round6($r['v'] * $r['i']);
            }
            if ($node['type'] === 'OPAMP') {
                $netv = static function (string $pin) use ($pinnet, $id, $sol): float {
                    $net = $pinnet[$id . ':' . $pin];
                    return $net === 0 ? 0.0 : $sol[$net - 1];
                };
                $state = $states['ops'][$id];
                $out['opamps'][$id] = [
                    'state' => $state > 0 ? 'sat_high' : ($state < 0 ? 'sat_low' : 'linear'),
                    'vd' => self::round9($netv('inp') - $netv('inn')),
                    'vout' => self::round6($netv('out')),
                ];
            }
            if ($node['type'] === 'LED') {
                $out['leds'][$id] = ['on' => $leds[$id], 'lit' => $r['i'] >= 0.001, 'overcurrent' => $r['i'] > $p['maxCurrent']];
            } else if ($node['type'] === 'LAMP') {
                $out['lamps'][$id] = [
                    'brightness' => self::round6(min(1.0, $out['powers'][$id] / $p['ratedPower'])),
                    'overload' => $out['powers'][$id] > self::LAMP_OVERLOAD * $p['ratedPower'],
                ];
            } else if ($node['type'] === 'FUSE') {
                $out['fuses'][$id] = ['blown' => $fuses[$id]];
            }
        }
        return $out;
    }

    /**
     * Add the charge and energy of a capacitor and the accuracy of a meter with a measuring range to the result.
     *
     * @param array $out result, updated in place
     * @param array $node circuit node
     * @param array $p its properties
     * @param array $r readings v and i
     */
    private static function collect_stored(array &$out, array $node, array $p, array $r): void {
        $id = $node['id'];
        if ($node['type'] === 'CAPACITOR') {
            $out['charges'][$id] = instruments::precise($p['capacitance'] * $r['v']);
            $out['energies'][$id] = instruments::precise($p['capacitance'] * $r['v'] * $r['v'] / 2);
            return;
        }
        if ($node['type'] !== 'VOLTMETER' && $node['type'] !== 'AMMETER') {
            return;
        }
        $info = instruments::accuracy($p, (float) ($node['type'] === 'VOLTMETER' ? $r['v'] : $r['i']));
        if ($info !== null) {
            $out['meters'][$id] = $info;
        }
    }

    /**
     * Small-signal conductance rows of a diode, bipolar or field-effect transistor at its operating point.
     *
     * @param array $node circuit node
     * @param float[] $v junction voltages normalised to NPN / NMOS polarity
     * @return array list of ['pin' => name, 'terms' => list of ['p' => pin, 'n' => pin, 'g' => conductance]]
     */
    private static function small_signal_rows(array $node, array $v): array {
        $p = self::props($node);
        $type = $node['type'];
        if (isset(semi_models::TWO_JUNCTION_PINS[$type])) {
            $ev = self::two_junction_eval($node, $v);
            [$control, $output, $common] = semi_models::TWO_JUNCTION_PINS[$type];
            $be = ['p' => $control, 'n' => $common];
            $bc = ['p' => $control, 'n' => $output];
            return [
                ['pin' => $output, 'terms' => [$be + ['g' => $ev['dIcBe']], $bc + ['g' => $ev['dIcBc']]]],
                ['pin' => $control, 'terms' => [$be + ['g' => $ev['dIbBe']], $bc + ['g' => $ev['dIbBc']]]],
                ['pin' => $common, 'terms' => [
                    $be + ['g' => -($ev['dIcBe'] + $ev['dIbBe'])], $bc + ['g' => -($ev['dIcBc'] + $ev['dIbBc'])],
                ]],
            ];
        }
        if ($type === 'NMOS' || $type === 'PMOS') {
            $ev = semi_models::mos_eval($p, $v[0], $v[1]);
            $gs = ['p' => 'g', 'n' => 's'];
            $ds = ['p' => 'd', 'n' => 's'];
            return [
                ['pin' => 'd', 'terms' => [$gs + ['g' => $ev['gm']], $ds + ['g' => $ev['gds']]]],
                ['pin' => 's', 'terms' => [$gs + ['g' => -$ev['gm']], $ds + ['g' => -$ev['gds']]]],
            ];
        }
        $ak = ['p' => 'a', 'n' => 'k'];
        $g = semi_models::diode_eval($type, $p, $v[0])[1];
        return [['pin' => 'a', 'terms' => [$ak + ['g' => $g]]], ['pin' => 'k', 'terms' => [$ak + ['g' => -$g]]]];
    }

    /**
     * Operating point for a small-signal (AC) analysis: the DC solution with every generator at its offset, the
     * small-signal rows of the semiconductors and the op-amps that sit at a rail.
     *
     * @param array $circuit validated, expanded circuit
     * @return array status, small (rows by node id) and saturated (ids)
     */
    public static function bias_point(array $circuit): array {
        $quiet = $circuit;
        foreach ($quiet['nodes'] as $k => $node) {
            if ($node['type'] === 'WAVE_SOURCE') {
                $quiet['nodes'][$k]['props'] = array_merge($node['props'] ?? [], ['amplitude' => 0]);
            }
        }
        $setup = self::prepare($quiet, false);
        if ($setup === null) {
            return ['status' => 'no_ground', 'small' => [], 'saturated' => [], 'regs' => []];
        }
        $states = self::new_states($quiet);
        $r = self::settle($quiet, $setup, $states);
        if ($r['status'] !== 'ok') {
            return ['status' => $r['status'], 'small' => [], 'saturated' => [], 'regs' => []];
        }
        $small = [];
        $saturated = [];
        foreach ($quiet['nodes'] as $node) {
            if (isset(semi_models::PINS[$node['type']])) {
                $small[$node['id']] = self::small_signal_rows($node, self::junction_voltages($node, $setup['pinnet'], $r['sol']));
            } else if ($node['type'] === 'OPAMP' && $states['ops'][$node['id']] !== 0) {
                $saturated[] = $node['id'];
            }
        }
        return ['status' => 'ok', 'small' => $small, 'saturated' => $saturated, 'regs' => $states['regs']];
    }

    /**
     * Prepare a validated circuit for an analysis: apply the faults of its parts, then expand the three-phase parts.
     *
     * @param array $input validated circuit
     * @return array circuit the analyses run on
     */
    public static function expand_circuit(array $input): array {
        return three_phase::expand(opto_model::expand(faults::apply(part_models::apply_derived($input))));
    }

    /**
     * Solve a validated DC circuit.
     *
     * @param array $input validated DC circuit
     * @return array status, voltages, currents, powers, pinVoltages, leds, lamps, fuses, resistances, semis and problem
     */
    public static function solve(array $input): array {
        $circuit = self::expand_circuit($input);
        $empty = static fn(string $status): array => [
            'status' => $status, 'voltages' => [], 'currents' => [], 'powers' => [], 'pinVoltages' => [],
            'leds' => [], 'lamps' => [], 'fuses' => [], 'resistances' => [], 'semis' => [], 'opamps' => [],
            'regulators' => [], 'problem' => '',
        ];
        $setup = self::prepare($circuit);
        if ($setup === null) {
            return $empty('no_ground');
        }
        $states = self::new_states($circuit);
        $r = self::settle($circuit, $setup, $states);
        if ($r['status'] !== 'ok') {
            $res = $empty($r['status']);
            $res['problem'] = $r['problem'];
            return $res;
        }
        return self::collect($circuit, $setup, $states, $r['sol']);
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
        $out = [
            'status' => $res['status'],
            'voltages' => $res['voltages'],
            'currents' => $res['currents'],
            'powers' => $res['powers'],
            'leds' => $res['leds'],
            'lamps' => $res['lamps'],
            'fuses' => $res['fuses'],
        ];
        if (!empty($res['resistances'])) {
            $out['resistances'] = $res['resistances'];
        }
        if (!empty($res['semis'])) {
            $out['semis'] = $res['semis'];
        }
        if (!empty($res['opamps'])) {
            $out['opamps'] = $res['opamps'];
        }
        if (!empty($res['regulators'])) {
            $out['regulators'] = $res['regulators'];
        }
        if (!empty($res['thyristors'])) {
            $out['thyristors'] = $res['thyristors'];
        }
        if (!empty($res['gates'])) {
            $out['gates'] = $res['gates'];
        }
        if (!empty($res['meters'])) {
            $out['meters'] = $res['meters'];
        }
        if (!empty($case['run']['stored']) && !empty($res['charges'])) {
            $out['charges'] = $res['charges'];
            $out['energies'] = $res['energies'];
        }
        return $out;
    }
}
