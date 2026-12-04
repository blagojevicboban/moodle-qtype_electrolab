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
 * Real generator, temperature dependence of resistors, inductance from geometry and autotransformer.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_electrolab\local;

/**
 * The PHP mirror of engine/parts.js.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class part_models {
    /** @var array<string, string[]> Pins. */
    public const PINS = ['BATTERY' => ['p', 'n'], 'AUTOTRANSFORMER' => ['a', 'tap', 'b']];

    /** @var array<string, array<string, float|int>> Default properties of the new parts. */
    public const DEFAULTS = [
        'BATTERY' => ['emf' => 9, 'rint' => 1],
        'AUTOTRANSFORMER' => ['l' => 1, 'ratio' => 2, 'k' => 0.999, 'ideal' => 0],
    ];

    /** @var array<string, array<string, float[]>> Allowed ranges of the new parts. */
    public const RANGES = [
        'BATTERY' => ['emf' => [0.0, 100.0], 'rint' => [0.001, 10000.0]],
        'AUTOTRANSFORMER' => ['l' => [1e-3, 100.0], 'ratio' => [1.01, 100.0], 'k' => [0.01, 0.9999]],
    ];

    /** @var array<string, array<string, float|int>> Properties added to parts of the base set. */
    public const EXTRA_DEFAULTS = [
        'RESISTOR' => ['alpha' => 0, 'temp' => 20, 'beta' => 0],
        'INDUCTOR' => ['turns' => 0, 'area' => 1e-4, 'length' => 0.1, 'mur' => 1],
    ];

    /** @var array<string, array<string, float[]>> Allowed ranges of the added properties. */
    public const EXTRA_RANGES = [
        'RESISTOR' => ['alpha' => [-0.1, 0.1], 'temp' => [-50.0, 500.0], 'beta' => [0.0, 10000.0]],
        'INDUCTOR' => ['turns' => [0.0, 100000.0], 'area' => [1e-8, 1.0], 'length' => [1e-3, 10.0], 'mur' => [1.0, 100000.0]],
    ];

    /** @var array<string, float[]> Limits of the values computed from temperature or geometry. */
    private const DERIVED_RANGES = ['RESISTOR' => [1e-3, 1e9], 'INDUCTOR' => [1e-12, 1000.0]];

    /**
     * Resistance at the set temperature, linear law or NTC (beta above 0).
     *
     * @param array $p resistor properties with defaults applied
     * @return float ohms
     */
    public static function resistance_at(array $p): float {
        if ($p['beta'] > 0) {
            return $p['resistance'] * exp($p['beta'] * (1 / ($p['temp'] + 273.15) - 1 / 298.15));
        }
        return $p['resistance'] * (1 + $p['alpha'] * ($p['temp'] - 20));
    }

    /**
     * Inductance of a coil: from its geometry when the number of turns is set, otherwise the set value.
     *
     * @param array $p inductor properties with defaults applied
     * @return float henries
     */
    public static function inductance_of(array $p): float {
        if ($p['turns'] > 0) {
            return 4e-7 * M_PI * $p['mur'] * $p['turns'] * $p['turns'] * $p['area'] / $p['length'];
        }
        return (float) $p['inductance'];
    }

    /**
     * Whether the value computed from temperature or geometry can be simulated.
     *
     * @param string $type part type
     * @param array $p properties with defaults applied
     * @return bool
     */
    public static function derived_ok(string $type, array $p): bool {
        if (!isset(self::DERIVED_RANGES[$type])) {
            return true;
        }
        $value = $type === 'RESISTOR' ? self::resistance_at($p) : self::inductance_of($p);
        return $value >= self::DERIVED_RANGES[$type][0] && $value <= self::DERIVED_RANGES[$type][1];
    }

    /**
     * Replace the temperature and geometry properties of resistors and coils by the resulting value.
     *
     * @param array $circuit validated circuit
     * @return array circuit with plain resistances and inductances
     */
    public static function apply_derived(array $circuit): array {
        foreach ($circuit['nodes'] as $index => $node) {
            $type = $node['type'] ?? '';
            if (!isset(self::EXTRA_DEFAULTS[$type])) {
                continue;
            }
            $p = dc_simulator::props($node);
            $resistor = $type === 'RESISTOR';
            $key = $resistor ? 'resistance' : 'inductance';
            $value = $resistor ? self::resistance_at($p) : self::inductance_of($p);
            if ($value == (float) $p[$key]) {
                continue;
            }
            $props = isset($node['props']) && is_array($node['props']) ? $node['props'] : [];
            $props[$key] = $value;
            $circuit['nodes'][$index]['props'] = array_diff_key($props, self::EXTRA_DEFAULTS[$type]);
        }
        return $circuit;
    }

    /**
     * Whether a part is a two-winding transformer for the solver.
     *
     * @param array $node circuit node
     * @return bool
     */
    public static function is_transformer(array $node): bool {
        return $node['type'] === 'TRANSFORMER' || $node['type'] === 'AUTOTRANSFORMER';
    }

    /**
     * Pins of the two windings: dotted 1, other 1, dotted 2, other 2.
     *
     * @param array $node transformer node
     * @return string[]
     */
    public static function winding_pins(array $node): array {
        return $node['type'] === 'AUTOTRANSFORMER' ? ['a', 'tap', 'tap', 'b'] : ['p1', 'p2', 's1', 's2'];
    }

    /**
     * Two-winding parameters of a transformer or autotransformer.
     *
     * @param array $node transformer node
     * @return array l1, ratio, k and ideal
     */
    public static function winding_props(array $node): array {
        $p = dc_simulator::props($node);
        if ($node['type'] !== 'AUTOTRANSFORMER') {
            return $p;
        }
        $share = 1 - 1 / $p['ratio'];
        return ['l1' => $p['l'] * $share * $share, 'ratio' => $p['ratio'] - 1, 'k' => $p['k'], 'ideal' => $p['ideal']];
    }
}
