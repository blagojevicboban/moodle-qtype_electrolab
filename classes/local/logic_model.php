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
 * Logic gate with voltage levels.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_electrolab\local;

/**
 * Behavioural logic gate, the PHP mirror of engine/logic.js. A state is ['a' => 0 or 1, 'b' => 0 or 1].
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class logic_model {
    /** @var array[] Supply range of every family. */
    private const SUPPLY = [[2, 6], [4.5, 5.5], [3, 15]];
    /** @var float Input pull-up resistance of the TTL family. */
    private const TTL_PULL = 11500;
    /** @var float Tolerance of the level tests. */
    private const EPS = 1e-9;

    /** @var array<string, string[]> Pins. */
    public const PINS = ['LOGIC_GATE' => ['a', 'b', 'y']];

    /** @var array<string, array<string, float|int>> Default properties. */
    public const DEFAULTS = ['LOGIC_GATE' => ['kind' => 3, 'family' => 0, 'vcc' => 5]];

    /** @var array<string, array<string, float[]>> Allowed ranges. */
    public const RANGES = ['LOGIC_GATE' => ['kind' => [0.0, 6.0], 'family' => [0.0, 2.0], 'vcc' => [2.0, 15.0]]];

    /**
     * Whether kind and family are whole numbers and the supply voltage suits the family.
     *
     * @param array $p properties with defaults applied, already inside their ranges
     * @return bool
     */
    public static function ok(array $p): bool {
        if (floor((float) $p['kind']) != (float) $p['kind'] || floor((float) $p['family']) != (float) $p['family']) {
            return false;
        }
        [$min, $max] = self::SUPPLY[(int) $p['family']];
        return $p['vcc'] >= $min && $p['vcc'] <= $max;
    }

    /**
     * Voltage levels and resistances of a gate.
     *
     * @param array $p properties
     * @return array vil, vih, vol, voh, rol, roh and pull
     */
    public static function levels(array $p): array {
        if ((int) $p['family'] === 1) {
            return [
                'vil' => 0.8, 'vih' => 2.0, 'vol' => 0.25, 'voh' => $p['vcc'] - 1.6, 'rol' => 25.0, 'roh' => 120.0,
                'pull' => 1.0 / self::TTL_PULL,
            ];
        }
        $r = (int) $p['family'] === 0 ? 50.0 : 400.0;
        return [
            'vil' => 0.3 * $p['vcc'], 'vih' => 0.7 * $p['vcc'], 'vol' => 0.0, 'voh' => (float) $p['vcc'], 'rol' => $r,
            'roh' => $r, 'pull' => 0.0,
        ];
    }

    /**
     * Initial state: both inputs read low.
     *
     * @return array a and b
     */
    public static function new_state(): array {
        return ['a' => 0, 'b' => 0];
    }

    /**
     * Logic function of a gate.
     *
     * @param int $kind 0 NOT, 1 AND, 2 OR, 3 NAND, 4 NOR, 5 XOR, 6 XNOR
     * @param array $st input levels
     * @return int 0 or 1
     */
    public static function output(int $kind, array $st): int {
        $and = min($st['a'], $st['b']);
        $or = max($st['a'], $st['b']);
        $xor = $or - $and;
        return [1 - $st['a'], $and, $or, 1 - $and, 1 - $or, $xor, 1 - $xor][$kind];
    }

    /**
     * Input pins the gate uses.
     *
     * @param array $p properties
     * @return string[]
     */
    private static function inputs(array $p): array {
        return (int) $p['kind'] === 0 ? ['a'] : ['a', 'b'];
    }

    /**
     * Branches of a gate in its present state: a source of v volts against ground behind the conductance g.
     *
     * @param array $p properties
     * @param array $st state
     * @return array list of ['pin' => name, 'g' => conductance, 'v' => voltage], the output first
     */
    public static function branches(array $p, array $st): array {
        $l = self::levels($p);
        $high = self::output((int) $p['kind'], $st) === 1;
        $out = [['pin' => 'y', 'g' => 1.0 / ($high ? $l['roh'] : $l['rol']), 'v' => $high ? $l['voh'] : $l['vol']]];
        if ($l['pull'] > 0) {
            foreach (self::inputs($p) as $pin) {
                $out[] = ['pin' => $pin, 'g' => $l['pull'], 'v' => (float) $p['vcc']];
            }
        }
        return $out;
    }

    /**
     * Take over the input levels of a solution; a voltage between the thresholds keeps the previous level.
     *
     * @param array $p properties
     * @param array $st state, updated in place
     * @param callable $vof voltage of a pin against ground
     * @return bool whether the state changed
     */
    public static function update(array $p, array &$st, callable $vof): bool {
        $l = self::levels($p);
        $changed = false;
        foreach (self::inputs($p) as $pin) {
            $v = $vof($pin);
            $next = $st[$pin];
            if ($v >= $l['vih'] - self::EPS) {
                $next = 1;
            } else if ($v <= $l['vil'] + self::EPS) {
                $next = 0;
            }
            $changed = $changed || $next !== $st[$pin];
            $st[$pin] = $next;
        }
        return $changed;
    }

    /**
     * Readings of a gate at the solved voltages.
     *
     * @param array $p properties
     * @param array $st state
     * @param callable $vof voltage of a pin against ground
     * @return array v, i, inputs ('0', '1' or 'x') and output
     */
    public static function read(array $p, array $st, callable $vof): array {
        $l = self::levels($p);
        $y = self::branches($p, $st)[0];
        $v = $vof('y');
        $inputs = [];
        foreach (self::inputs($p) as $pin) {
            if ($vof($pin) >= $l['vih'] - self::EPS) {
                $inputs[] = '1';
            } else {
                $inputs[] = $vof($pin) <= $l['vil'] + self::EPS ? '0' : 'x';
            }
        }
        return ['v' => $v, 'i' => ($y['v'] - $v) * $y['g'], 'inputs' => $inputs, 'output' => self::output((int) $p['kind'], $st)];
    }
}
