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
 * Optoelectronic parts.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_electrolab\local;

/**
 * Light dependent resistor, phototransistor and optocoupler: replaced by ordinary parts before an analysis, the PHP mirror
 * of engine/opto.js. The photodiode is a semiconductor of its own, see semi_models.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class opto_model {
    /** @var float Smallest resistance of a light dependent resistor. */
    private const MIN_RESISTANCE = 0.1;

    /** @var array<string, string[]> Pins. */
    public const PINS = ['LDR' => ['a', 'b'], 'PHOTOTRANSISTOR' => ['c', 'e'], 'OPTOCOUPLER' => ['a', 'k', 'c', 'e']];

    /** @var array<string, array<string, float|int>> Default properties. */
    public const DEFAULTS = [
        'LDR' => ['r10' => 10000, 'gamma' => 0.7, 'rdark' => 1000000, 'lux' => 100],
        'PHOTOTRANSISTOR' => ['is' => 1e-14, 'bf' => 400, 'br' => 1, 'va' => 0, 'temp' => 27, 's' => 5e-9, 'lux' => 100],
        'OPTOCOUPLER' => [
            'vf' => 1.2, 'rOn' => 15, 'maxCurrent' => 0.05, 'ctr' => 1, 'is' => 1e-14, 'bf' => 300, 'br' => 1, 'va' => 0,
            'temp' => 27,
        ],
    ];

    /** @var array<string, float[]> Allowed ranges of the transistor inside a part. */
    private const BJT_RANGES = [
        'is' => [1e-18, 1e-6], 'bf' => [5.0, 1000.0], 'br' => [0.05, 100.0], 'va' => [0.0, 1000.0], 'temp' => [-55.0, 150.0],
    ];

    /** @var array<string, array<string, float[]>> Allowed ranges. */
    public const RANGES = [
        'LDR' => ['r10' => [10.0, 1e7], 'gamma' => [0.1, 1.5], 'rdark' => [1000.0, 1e9], 'lux' => [0.0, 10000.0]],
        'PHOTOTRANSISTOR' => self::BJT_RANGES + ['s' => [1e-12, 0.001], 'lux' => [0.0, 10000.0]],
        'OPTOCOUPLER' => self::BJT_RANGES
            + ['vf' => [0.1, 10.0], 'rOn' => [1.0, 10000.0], 'maxCurrent' => [0.001, 1.0], 'ctr' => [0.01, 10.0]],
    ];

    /**
     * Resistance of a light dependent resistor: R10 (E / 10 lx) ^ -gamma, never above the dark resistance.
     *
     * @param array $p properties with defaults applied
     * @return float ohms
     */
    public static function ldr_resistance(array $p): float {
        if ($p['lux'] <= 0) {
            return (float) $p['rdark'];
        }
        return max(self::MIN_RESISTANCE, min((float) $p['rdark'], $p['r10'] * pow($p['lux'] / 10, -$p['gamma'])));
    }

    /**
     * Parts and wires that replace one optoelectronic part. The transistor keeps the id of the part.
     *
     * @param array $node optoelectronic part
     * @param array $p its properties with defaults applied
     * @return array [nodes, wires as [from, to], moved pins of the part]
     */
    private static function replacement(array $node, array $p): array {
        $id = $node['id'];
        if ($node['type'] === 'LDR') {
            $resistor = ['id' => $id, 'type' => 'RESISTOR', 'props' => ['resistance' => self::ldr_resistance($p)]];
            return [[$resistor], [], []];
        }
        $transistor = ['id' => $id, 'type' => 'NPN', 'props' => array_intersect_key($p, self::BJT_RANGES)];
        if ($node['type'] === 'PHOTOTRANSISTOR') {
            // The photocurrent is the base current; it leaves through the emitter, so both leads carry the same current.
            $source = ['id' => $id . '.ph', 'type' => 'CURRENT_SOURCE', 'props' => ['current' => $p['s'] * $p['lux']]];
            return [[$transistor, $source], [[$id . '.ph:p', $id . ':b'], [$id . '.ph:n', $id . ':e']], []];
        }
        // The LED current is measured by a current controlled source that drives CTR / beta of it into the base.
        $led = ['id' => $id . '.led', 'type' => 'LED', 'props' => [
            'vf' => $p['vf'], 'rOn' => $p['rOn'], 'maxCurrent' => $p['maxCurrent'],
        ]];
        $source = ['id' => $id . '.f', 'type' => 'CCCS', 'props' => ['beta' => $p['ctr'] / $p['bf']]];
        return [
            [$transistor, $led, $source],
            [[$id . '.led:k', $id . '.f:cp'], [$id . '.f:p', $id . ':e'], [$id . '.f:n', $id . ':b']],
            [$id . ':a' => $id . '.led:a', $id . ':k' => $id . '.f:cn'],
        ];
    }

    /**
     * Replace the light dependent resistors, phototransistors and optocouplers of a circuit by ordinary parts.
     *
     * @param array $circuit validated circuit
     * @return array the same circuit when it has no such part, otherwise a modified copy
     */
    public static function expand(array $circuit): array {
        $nodes = [];
        $added = [];
        $moved = [];
        $found = false;
        foreach ($circuit['nodes'] as $node) {
            if (!isset(self::PINS[$node['type']])) {
                $nodes[] = $node;
                continue;
            }
            $found = true;
            [$parts, $wires, $pins] = self::replacement($node, dc_simulator::props($node));
            array_push($nodes, ...$parts);
            foreach ($wires as $i => [$from, $to]) {
                $added[] = ['id' => $node['id'] . '.w' . ($i + 1), 'from' => $from, 'to' => $to];
            }
            $moved += $pins;
        }
        if (!$found) {
            return $circuit;
        }
        $wires = [];
        foreach ($circuit['wires'] as $wire) {
            $wire['from'] = $moved[$wire['from']] ?? $wire['from'];
            $wire['to'] = $moved[$wire['to']] ?? $wire['to'];
            $wires[] = $wire;
        }
        $circuit['nodes'] = $nodes;
        $circuit['wires'] = array_merge($wires, $added);
        return $circuit;
    }
}
