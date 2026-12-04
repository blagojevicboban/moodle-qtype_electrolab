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
 * ElectroLab fault injection (mirror of filter_electrolab/engine/faults, keep both in step).
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_electrolab\local;

/**
 * A node can carry a fault: open detaches one pin of the part, short joins two pins with a wire, drift multiplies the main
 * value of the part. The fault is applied to a copy of the circuit before any analysis (docs/SEMANTICS.md, section 12).
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class faults {
    /** @var string[] Kinds of fault. */
    public const KINDS = ['open', 'short', 'drift'];

    /** @var array<string, string[]> Parts that can be opened or shorted, with their pins (open detaches the second pin). */
    public const PINS = [
        'RESISTOR' => ['a', 'b'], 'POTENTIOMETER' => ['a', 'w', 'b'], 'LAMP' => ['a', 'b'], 'FUSE' => ['a', 'b'],
        'SWITCH' => ['a', 'b'], 'LED' => ['a', 'k'], 'LDR' => ['a', 'b'],
        'PHOTODIODE' => ['a', 'k'], 'PHOTOTRANSISTOR' => ['c', 'e'], 'SCR' => ['a', 'k', 'g'], 'TRIAC' => ['mt1', 'mt2', 'g'],
        'DIAC' => ['a', 'b'], 'CAPACITOR' => ['a', 'b'], 'INDUCTOR' => ['a', 'b'],
        'DIODE' => ['a', 'k'], 'SCHOTTKY' => ['a', 'k'], 'ZENER' => ['a', 'k'], 'NPN' => ['b', 'c', 'e'],
        'PNP' => ['b', 'c', 'e'], 'NMOS' => ['g', 'd', 's'], 'PMOS' => ['g', 'd', 's'],
        'NJFET' => ['g', 'd', 's'], 'PJFET' => ['g', 'd', 's'],
        'VOLTAGE_SOURCE' => ['p', 'n'], 'WAVE_SOURCE' => ['p', 'n'],
        'OPAMP' => ['inp', 'inn', 'out'], 'REGULATOR' => ['in', 'out'], 'THREE_PHASE_SOURCE' => ['a', 'b', 'c', 'n'],
        'THREE_PHASE_LOAD' => ['a', 'b', 'c', 'n'], 'BATTERY' => ['p', 'n'],
    ];

    /** @var string[] Parts that cannot be shorted. */
    public const NO_SHORT = ['VOLTAGE_SOURCE', 'WAVE_SOURCE', 'THREE_PHASE_SOURCE', 'REGULATOR', 'BATTERY'];

    /** @var array<string, array> The value a drift multiplies: property key, minimum and maximum of the result. */
    public const DRIFT = [
        'RESISTOR' => ['resistance', 0.1, 10000000.0], 'POTENTIOMETER' => ['resistance', 1.0, 10000000.0],
        'LAMP' => ['resistance', 0.1, 100000.0], 'CAPACITOR' => ['capacitance', 1e-12, 1.0],
        'INDUCTOR' => ['inductance', 1e-9, 100.0], 'VOLTAGE_SOURCE' => ['voltage', 0.0, 100.0],
        'WAVE_SOURCE' => ['amplitude', 0.0, 1000.0], 'ZENER' => ['vz', 0.5, 200.0], 'LED' => ['vf', 0.1, 10.0],
        'THREE_PHASE_LOAD' => ['resistance', 0.1, 10000000.0], 'THREE_PHASE_SOURCE' => ['vline', 1.0, 1000.0],
        'BATTERY' => ['rint', 0.001, 10000.0],
    ];

    /** @var string[] Two-terminal parts: an open fault turns them into an open switch. */
    public const TWO_TERMINAL = [
        'RESISTOR', 'LAMP', 'FUSE', 'SWITCH', 'LED', 'CAPACITOR', 'INDUCTOR', 'DIODE', 'SCHOTTKY', 'ZENER',
        'DIAC', 'LDR', 'PHOTODIODE',
    ];

    /** @var float[] Allowed range of a drift factor. */
    public const FACTOR = [0.01, 100.0];

    /** @var float Resistance by which a floating op-amp input leaks to ground. */
    public const LEAK = 1e9;

    /**
     * Is the fault of a node absent or valid?
     *
     * @param array $node circuit node
     * @return bool
     */
    public static function valid(array $node): bool {
        if (!array_key_exists('fault', $node)) {
            return true;
        }
        $f = $node['fault'];
        $type = $node['type'] ?? '';
        if (!is_array($f) || array_is_list($f) || !in_array($f['kind'] ?? null, self::KINDS, true)) {
            return false;
        }
        $pins = self::PINS[$type] ?? null;
        if ($f['kind'] === 'drift') {
            $factor = $f['factor'] ?? null;
            return isset(self::DRIFT[$type]) && (is_int($factor) || is_float($factor)) && is_finite((float) $factor)
                && $factor >= self::FACTOR[0] && $factor <= self::FACTOR[1];
        }
        if ($pins === null || ($f['kind'] === 'short' && in_array($type, self::NO_SHORT, true))) {
            return false;
        }
        if (array_key_exists('pin', $f) && !in_array($f['pin'], $pins, true)) {
            return false;
        }
        if ($f['kind'] === 'short' && array_key_exists('pin2', $f)) {
            return in_array($f['pin2'], $pins, true) && $f['pin2'] !== ($f['pin'] ?? $pins[0]);
        }
        return true;
    }

    /**
     * Apply the faults of the nodes to a circuit.
     *
     * An open fault of a two-terminal part replaces it by an open switch, so the terminals stay connected to the board. An
     * open fault of another part inserts an open switch between the pin and the wires that end on it. A short fault adds a
     * wire between two pins of the part. A drift fault multiplies the main value of the part.
     *
     * @param array $circuit validated circuit
     * @return array the same circuit when no node has a fault, otherwise a modified copy
     */
    public static function apply(array $circuit): array {
        $has = false;
        foreach ($circuit['nodes'] as $node) {
            $has = $has || !empty($node['fault']);
        }
        if (!$has) {
            return $circuit;
        }
        $moved = [];
        $extra = [];
        $added = [];
        $ground = null;
        foreach ($circuit['nodes'] as $node) {
            if (($node['type'] ?? '') === 'GROUND') {
                $ground = $node['id'];
                break;
            }
        }        foreach ($circuit['nodes'] as $i => $node) {
            $f = $node['fault'] ?? null;
            if (!$f) {
                continue;
            }
            $id = $node['id'];
            if ($f['kind'] === 'drift') {
                [$key, $min, $max] = self::DRIFT[$node['type']];
                $value = min($max, max($min, (float) dc_simulator::props($node)[$key] * (float) $f['factor']));
                $circuit['nodes'][$i]['props'] = ($node['props'] ?? []) + [];
                $circuit['nodes'][$i]['props'][$key] = $value;
                continue;
            }
            $pins = self::PINS[$node['type']];
            if ($f['kind'] === 'short') {
                $first = $f['pin'] ?? $pins[0];
                $second = $f['pin2'] ?? current(array_filter($pins, static fn($p) => $p !== $first));
                $extra[] = ['id' => $id . '_fault', 'from' => $id . ':' . $first, 'to' => $id . ':' . $second];
            } else if (in_array($node['type'], self::TWO_TERMINAL, true)) {
                $moved[$id . ':' . $pins[1]] = $id . ':b';
                $circuit['nodes'][$i]['type'] = 'SWITCH';
                $circuit['nodes'][$i]['props'] = ['closed' => 0];
            } else {
                $pin = $id . ':' . ($f['pin'] ?? $pins[1]);
                $moved[$pin] = $id . '_open:a';
                $added[] = ['id' => $id . '_open', 'type' => 'SWITCH', 'props' => ['closed' => 0]];
                $extra[] = ['id' => $id . '_fault', 'from' => $id . '_open:b', 'to' => $pin];
                if ($node['type'] === 'OPAMP' && ($f['pin'] ?? $pins[1]) !== 'out' && $ground !== null) {
                    // A floating input would leave the matrix without a DC path: it leaks to ground through 1 GOhm.
                    $added[] = ['id' => $id . '_leak', 'type' => 'RESISTOR', 'props' => ['resistance' => self::LEAK]];
                    $extra[] = ['id' => $id . '_leakw', 'from' => $id . '_leak:a', 'to' => $pin];
                    $extra[] = ['id' => $id . '_leakg', 'from' => $id . '_leak:b', 'to' => $ground . ':gnd'];
                }
            }
        }
        foreach ($circuit['wires'] as $i => $wire) {
            $circuit['wires'][$i]['from'] = $moved[$wire['from']] ?? $wire['from'];
            $circuit['wires'][$i]['to'] = $moved[$wire['to']] ?? $wire['to'];
        }
        $circuit['nodes'] = array_merge($circuit['nodes'], $added);
        $circuit['wires'] = array_merge($circuit['wires'], $extra);
        return $circuit;
    }
}
