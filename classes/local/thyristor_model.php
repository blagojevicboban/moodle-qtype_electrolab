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
 * Thyristor, triac and diac models.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_electrolab\local;

/**
 * Triggered state models with a piecewise linear gate diode, the PHP mirror of engine/thyristor.js.
 *
 * A state is ['on' => 0, 1 or -1, 'gate' => 0, 1 or -1]. A part passed to the update methods is an array with id, type,
 * p (properties) and vof (a callable giving the voltage between two pins).
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class thyristor_model {
    /** @var float Conductance of the blocking main path, as a resistance. */
    private const R_BLOCKING = 1e8;
    /** @var float Tolerance of the state change tests. */
    private const EPS = 1e-9;

    /** @var array<string, string[]> Pins. */
    public const PINS = ['SCR' => ['a', 'k', 'g'], 'TRIAC' => ['mt1', 'mt2', 'g'], 'DIAC' => ['a', 'b']];

    /** @var array<string, array<string, float|int>> Default properties. */
    public const DEFAULTS = [
        'SCR' => ['igt' => 0.0002, 'ih' => 0.005, 'vbo' => 400, 'vt' => 1, 'ron' => 0.05, 'vgt' => 0.7, 'rg' => 50],
        'TRIAC' => ['igt' => 0.005, 'ih' => 0.01, 'vbo' => 600, 'vt' => 1.1, 'ron' => 0.05, 'vgt' => 0.7, 'rg' => 50],
        'DIAC' => ['vbo' => 32, 'dv' => 5, 'ih' => 0.001, 'ron' => 10],
    ];

    /** @var array<string, float[]> Allowed ranges of the parts with a gate. */
    private const GATE_RANGES = [
        'igt' => [1e-6, 1.0], 'ih' => [1e-6, 1.0], 'vbo' => [1.0, 1000.0], 'vt' => [0.0, 5.0], 'ron' => [0.001, 1000.0],
        'vgt' => [0.1, 5.0], 'rg' => [1.0, 10000.0],
    ];

    /** @var array<string, array<string, float[]>> Allowed ranges. */
    public const RANGES = [
        'SCR' => self::GATE_RANGES,
        'TRIAC' => self::GATE_RANGES,
        'DIAC' => ['vbo' => [5.0, 200.0], 'dv' => [0.0, 50.0], 'ih' => [1e-6, 1.0], 'ron' => [0.1, 1000.0]],
    ];

    /**
     * The two main terminals: the voltage is measured from the first to the second.
     *
     * @param string $type part type
     * @return string[]
     */
    public static function main_pins(string $type): array {
        return ['SCR' => ['a', 'k'], 'TRIAC' => ['mt2', 'mt1'], 'DIAC' => ['a', 'b']][$type];
    }

    /**
     * Pin the gate current returns through, or null for a diac.
     *
     * @param string $type part type
     * @return string|null
     */
    private static function gate_return(string $type): ?string {
        return ['SCR' => 'k', 'TRIAC' => 'mt1'][$type] ?? null;
    }

    /**
     * Initial state: main path blocking, gate diode open.
     *
     * @return array on and gate
     */
    public static function new_state(): array {
        return ['on' => 0, 'gate' => 0];
    }

    /**
     * Voltage the conducting main path drops at zero current.
     *
     * @param string $type part type
     * @param array $p properties
     * @return float
     */
    private static function drop(string $type, array $p): float {
        return $type === 'DIAC' ? (float) max(0, $p['vbo'] - $p['dv']) : (float) $p['vt'];
    }

    /**
     * Current through the main path from the first main terminal to the second.
     *
     * @param string $type part type
     * @param array $p properties
     * @param array $st state
     * @param float $v voltage across the main path
     * @return float
     */
    private static function main_current(string $type, array $p, array $st, float $v): float {
        return $st['on'] === 0 ? $v / self::R_BLOCKING : ($v - $st['on'] * self::drop($type, $p)) / $p['ron'];
    }

    /**
     * Current into the gate.
     *
     * @param array $p properties
     * @param array $st state
     * @param float $vg gate voltage
     * @return float
     */
    private static function gate_current(array $p, array $st, float $vg): float {
        return $st['gate'] === 0 ? 0.0 : ($vg - $st['gate'] * $p['vgt']) / $p['rg'];
    }

    /**
     * Piecewise linear branches of a part in its present state: the current from `from` to `to` is
     * g * (V(from) - V(to) - offset).
     *
     * @param string $type part type
     * @param array $p properties
     * @param array $st state
     * @return array list of ['from' => pin, 'to' => pin, 'g' => conductance, 'offset' => voltage]
     */
    public static function branches(string $type, array $p, array $st): array {
        [$from, $to] = self::main_pins($type);
        $out = [$st['on'] === 0
            ? ['from' => $from, 'to' => $to, 'g' => 1.0 / self::R_BLOCKING, 'offset' => 0.0]
            : ['from' => $from, 'to' => $to, 'g' => 1.0 / $p['ron'], 'offset' => $st['on'] * self::drop($type, $p)]];
        if ($st['gate'] !== 0) {
            $out[] = ['from' => 'g', 'to' => self::gate_return($type), 'g' => 1.0 / $p['rg'], 'offset' => $st['gate'] * $p['vgt']];
        }
        return $out;
    }

    /**
     * Next state of the gate diode.
     *
     * @param string $type part type
     * @param array $p properties
     * @param array $st state
     * @param float $vg gate voltage
     * @return int
     */
    private static function next_gate(string $type, array $p, array $st, float $vg): int {
        if ($st['gate'] !== 0) {
            return $st['gate'] * self::gate_current($p, $st, $vg) < -self::EPS ? 0 : $st['gate'];
        }
        if ($vg > $p['vgt'] + self::EPS) {
            return 1;
        }
        return $type === 'TRIAC' && $vg < -$p['vgt'] - self::EPS ? -1 : 0;
    }

    /**
     * Direction a blocking part turns on in, or 0: by breakover, or by gate current (a triac in quadrants I to III).
     *
     * @param string $type part type
     * @param array $p properties
     * @param float $v voltage across the main path
     * @param float $ig gate current
     * @return int
     */
    private static function trigger_direction(string $type, array $p, float $v, float $ig): int {
        $dir = $v < 0 ? -1 : 1;
        if ($type === 'SCR') {
            return $v >= $p['vbo'] || ($v > self::EPS && $ig >= $p['igt']) ? 1 : 0;
        }
        if (abs($v) >= $p['vbo']) {
            return $dir;
        }
        if ($type !== 'TRIAC' || abs($ig) < $p['igt'] || abs($v) <= self::EPS) {
            return 0;
        }
        return $v > 0 || $ig < 0 ? $dir : 0;
    }

    /**
     * Update the gate diode and turn a blocking part on.
     *
     * @param array $part id, type, p and vof
     * @param array $st state, updated in place
     * @param array $blocked parts that already dropped out in this solve, keyed by id and direction
     * @return bool whether the state changed
     */
    public static function trigger(array $part, array &$st, array $blocked): bool {
        $type = $part['type'];
        $p = $part['p'];
        $vof = $part['vof'];
        $ref = self::gate_return($type);
        $vg = $ref !== null ? $vof('g', $ref) : 0.0;
        if ($ref !== null) {
            $gate = self::next_gate($type, $p, $st, $vg);
            if ($gate !== $st['gate']) {
                $st['gate'] = $gate;
                return true;
            }
        }
        if ($st['on'] !== 0) {
            return false;
        }
        $ig = $ref !== null ? self::gate_current($p, $st, $vg) : 0.0;
        $dir = self::trigger_direction($type, $p, $vof(...self::main_pins($type)), $ig);
        if ($dir === 0 || isset($blocked[$part['id'] . ':' . $dir])) {
            return false;
        }
        $st['on'] = $dir;
        return true;
    }

    /**
     * Turn a conducting part off when its current is below the holding current.
     *
     * @param array $part id, type, p and vof
     * @param array $st state, updated in place
     * @param array $blocked parts that dropped out in this solve, updated in place
     * @return bool whether the state changed
     */
    public static function release(array $part, array &$st, array &$blocked): bool {
        if ($st['on'] === 0) {
            return false;
        }
        $v = $part['vof'](...self::main_pins($part['type']));
        if ($st['on'] * self::main_current($part['type'], $part['p'], $st, $v) >= $part['p']['ih']) {
            return false;
        }
        $blocked[$part['id'] . ':' . $st['on']] = true;
        $st['on'] = 0;
        return true;
    }

    /**
     * Readings of a part at the solved voltages.
     *
     * @param array $part id, type, p and vof
     * @param array $st state
     * @return array v, i, ig, power and on
     */
    public static function read(array $part, array $st): array {
        $type = $part['type'];
        $p = $part['p'];
        $vof = $part['vof'];
        $v = $vof(...self::main_pins($type));
        $i = self::main_current($type, $p, $st, $v);
        $ref = self::gate_return($type);
        $vg = $ref !== null ? $vof('g', $ref) : 0.0;
        $ig = $ref !== null ? self::gate_current($p, $st, $vg) : 0.0;
        return ['v' => $v, 'i' => $i, 'ig' => $ig, 'power' => $v * $i + $vg * $ig, 'on' => $st['on'] !== 0];
    }
}
