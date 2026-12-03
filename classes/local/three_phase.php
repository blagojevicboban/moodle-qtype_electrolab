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
 * ElectroLab three-phase parts (mirror of filter_electrolab/engine/three, keep both in step).
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_electrolab\local;

/**
 * ElectroLab three-phase parts: a source and a load that are expanded into ordinary sine sources, resistors, inductors and
 * capacitors before any analysis. Mirror of the JavaScript engine/three.js; keep both in step (docs/SEMANTICS.md, section 10).
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class three_phase {
    /** @var string[] Component types of the family. */
    public const TYPES = ['THREE_PHASE_SOURCE', 'THREE_PHASE_LOAD'];

    /** @var array<string, string[]> Pins of the three-phase parts. */
    public const PINS = [
        'THREE_PHASE_SOURCE' => ['a', 'b', 'c', 'n'],
        'THREE_PHASE_LOAD' => ['a', 'b', 'c', 'n'],
    ];

    /** @var array<string, array<string, float|int>> Default property values. */
    public const DEFAULTS = [
        'THREE_PHASE_SOURCE' => ['vline' => 400, 'frequency' => 50, 'sequence' => 0, 'delta' => 0],
        'THREE_PHASE_LOAD' => ['resistance' => 100, 'inductance' => 0, 'capacitance' => 0, 'delta' => 0],
    ];

    /** @var array<string, array<string, float[]>> Allowed range of the numeric properties. */
    public const RANGES = [
        'THREE_PHASE_SOURCE' => ['vline' => [1.0, 1000.0], 'frequency' => [0.001, 1e6]],
        'THREE_PHASE_LOAD' => ['resistance' => [0.1, 10000000.0], 'inductance' => [0.0, 100.0], 'capacitance' => [0.0, 1.0]],
    ];

    /** @var array<string, string[]> Properties that must be 0 or 1. */
    public const SWITCHES = ['THREE_PHASE_SOURCE' => ['sequence', 'delta'], 'THREE_PHASE_LOAD' => ['delta']];

    /** @var float Resistance of the windings of a delta source, so that the loop of sources has a unique solution. */
    private const WINDING = 1e-5;

    /**
     * Property values of a three-phase node with defaults filled in.
     *
     * @param array $node circuit node
     * @return array
     */
    public static function props(array $node): array {
        $p = isset($node['props']) && is_array($node['props']) ? $node['props'] : [];
        $out = [];
        foreach (self::DEFAULTS[$node['type']] ?? [] as $key => $default) {
            $out[$key] = array_key_exists($key, $p) ? $p[$key] : $default;
        }
        return $out;
    }

    /**
     * Expansion of a source: three sine sources in star or delta.
     *
     * @param array $node THREE_PHASE_SOURCE node
     * @return array nodes, wires (pairs), map and tags
     */
    private static function expand_source(array $node): array {
        $p = self::props($node);
        $id = $node['id'];
        $delta = $p['delta'] === 1;
        $tags = $delta ? ['ab', 'bc', 'ca'] : ['a', 'b', 'c'];
        $angles = $p['sequence'] === 0 ? [0, -120, 120] : [0, 120, -120];
        $peak = $delta ? $p['vline'] * M_SQRT2 : $p['vline'] * M_SQRT2 / sqrt(3.0);
        $ahead = $delta ? ($p['sequence'] === 0 ? 30 : -30) : 0;
        $label = $node['label'] ?? $id;
        $nodes = [];
        foreach ($tags as $k => $tag) {
            $nodes[] = [
                'id' => $id . '_' . $tag, 'type' => 'WAVE_SOURCE', 'label' => $label . $tag,
                'props' => [
                    'shape' => 0, 'amplitude' => $peak, 'offset' => 0, 'frequency' => $p['frequency'], 'duty' => 0.5,
                    'phase' => $angles[$k] + $ahead,
                ],
            ];
        }
        $wires = [];
        if ($delta) {
            foreach ($tags as $tag) {
                $nodes[] = [
                    'id' => $id . '_r' . $tag, 'type' => 'RESISTOR', 'label' => $label . $tag,
                    'props' => ['resistance' => self::WINDING],
                ];
                $wires[] = [$id . '_r' . $tag . ':b', $id . '_' . $tag . ':p'];
            }
            $map = ['a' => $id . '_rab:a', 'b' => $id . '_rbc:a', 'c' => $id . '_rca:a', 'n' => ''];
            $wires[] = [$id . '_rbc:a', $id . '_ab:n'];
            $wires[] = [$id . '_rca:a', $id . '_bc:n'];
            $wires[] = [$id . '_rab:a', $id . '_ca:n'];
        } else {
            $map = ['a' => $id . '_a:p', 'b' => $id . '_b:p', 'c' => $id . '_c:p', 'n' => $id . '_a:n'];
            $wires[] = [$id . '_a:n', $id . '_b:n'];
            $wires[] = [$id . '_a:n', $id . '_c:n'];
        }
        return ['nodes' => $nodes, 'wires' => $wires, 'map' => $map, 'tags' => $tags];
    }

    /**
     * Expansion of a load: a series R, L and C in every phase, in star or delta.
     *
     * @param array $node THREE_PHASE_LOAD node
     * @return array nodes, wires (pairs), map and tags
     */
    private static function expand_load(array $node): array {
        $p = self::props($node);
        $id = $node['id'];
        $delta = $p['delta'] === 1;
        $tags = $delta ? ['ab', 'bc', 'ca'] : ['a', 'b', 'c'];
        $label = $node['label'] ?? $id;
        $nodes = [];
        $wires = [];
        $starts = [];
        $ends = [];
        foreach ($tags as $tag) {
            $chain = [['id' => $id . '_r' . $tag, 'type' => 'RESISTOR', 'props' => ['resistance' => $p['resistance']]]];
            if ($p['inductance'] > 0) {
                $chain[] = ['id' => $id . '_l' . $tag, 'type' => 'INDUCTOR', 'props' => ['inductance' => $p['inductance']]];
            }
            if ($p['capacitance'] > 0) {
                $chain[] = ['id' => $id . '_c' . $tag, 'type' => 'CAPACITOR', 'props' => ['capacitance' => $p['capacitance']]];
            }
            foreach ($chain as $i => $el) {
                $nodes[] = ['label' => $label . $tag] + $el;
                if ($i > 0) {
                    $wires[] = [$chain[$i - 1]['id'] . ':b', $el['id'] . ':a'];
                }
            }
            $starts[] = $chain[0]['id'] . ':a';
            $ends[] = $chain[count($chain) - 1]['id'] . ':b';
        }
        if ($delta) {
            $map = ['a' => $starts[0], 'b' => $starts[1], 'c' => $starts[2], 'n' => ''];
            $wires[] = [$ends[0], $starts[1]];
            $wires[] = [$ends[1], $starts[2]];
            $wires[] = [$ends[2], $starts[0]];
        } else {
            $map = ['a' => $starts[0], 'b' => $starts[1], 'c' => $starts[2], 'n' => $ends[0]];
            $wires[] = [$ends[0], $ends[1]];
            $wires[] = [$ends[0], $ends[2]];
        }
        return ['nodes' => $nodes, 'wires' => $wires, 'map' => $map, 'tags' => $tags];
    }

    /**
     * Replace the three-phase parts of a validated circuit by their expansion.
     *
     * @param array $circuit validated circuit
     * @return array the same circuit when it has no three-phase part, otherwise an expanded copy; the descriptions of the
     *     parts (id, kind, delta, tags, map) are in meta.three
     */
    public static function expand(array $circuit): array {
        $has = false;
        foreach ($circuit['nodes'] as $node) {
            $has = $has || in_array($node['type'] ?? '', self::TYPES, true);
        }
        if (!$has) {
            return $circuit;
        }
        $maps = [];
        $info = [];
        $nodes = [];
        $wires = [];
        foreach ($circuit['nodes'] as $node) {
            if (!in_array($node['type'] ?? '', self::TYPES, true)) {
                $nodes[] = $node;
                continue;
            }
            $source = $node['type'] === 'THREE_PHASE_SOURCE';
            $e = $source ? self::expand_source($node) : self::expand_load($node);
            $maps[$node['id']] = $e['map'];
            $info[] = [
                'id' => $node['id'], 'kind' => $source ? 'source' : 'load', 'delta' => self::props($node)['delta'] === 1,
                'tags' => $e['tags'], 'map' => $e['map'],
            ];
            array_push($nodes, ...$e['nodes']);
            foreach ($e['wires'] as $i => $pair) {
                $wires[] = ['id' => $node['id'] . '_w' . ($i + 1), 'from' => $pair[0], 'to' => $pair[1]];
            }
        }
        $move = static function (string $key) use ($maps): string {
            [$id, $pin] = array_pad(explode(':', $key, 2), 2, '');
            return isset($maps[$id]) ? ($maps[$id][$pin] ?? '') : $key;
        };
        foreach ($circuit['wires'] as $wire) {
            $from = $move((string) $wire['from']);
            $to = $move((string) $wire['to']);
            if ($from !== '' && $to !== '' && $from !== $to) {
                $wires[] = ['from' => $from, 'to' => $to] + $wire;
            }
        }
        $circuit['nodes'] = $nodes;
        $circuit['wires'] = $wires;
        $circuit['meta'] = ($circuit['meta'] ?? []) + [];
        $circuit['meta']['three'] = $info;
        return $circuit;
    }
}
