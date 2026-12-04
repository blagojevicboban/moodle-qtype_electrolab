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
 * Linear dependent sources.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_electrolab\local;

/**
 * The PHP mirror of engine/dependent.js.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dependent_sources {
    /** @var array<string, string[]> Pins: control cp and cn, output p and n. */
    public const PINS = [
        'VCVS' => ['cp', 'cn', 'p', 'n'], 'VCCS' => ['cp', 'cn', 'p', 'n'], 'CCCS' => ['cp', 'cn', 'p', 'n'],
    ];

    /** @var array<string, array<string, float|int>> Default properties. */
    public const DEFAULTS = ['VCVS' => ['gain' => 10], 'VCCS' => ['gm' => 0.01], 'CCCS' => ['beta' => 100]];

    /** @var array<string, array<string, float[]>> Allowed ranges. */
    public const RANGES = [
        'VCVS' => ['gain' => [-1e6, 1e6]], 'VCCS' => ['gm' => [-1000.0, 1000.0]], 'CCCS' => ['beta' => [-1e6, 1e6]],
    ];

    /**
     * Add the controlled part of a dependent source to the MNA matrix; other parts are ignored.
     *
     * @param array $a matrix (real part in AC), by reference
     * @param array $pinnet net index by pin key
     * @param array $node circuit node
     * @param int $row index of its branch row, for VCVS and CCCS
     */
    public static function stamp(array &$a, array $pinnet, array $node, int $row = -1): void {
        if (!isset(self::PINS[$node['type']])) {
            return;
        }
        $p = dc_simulator::props($node);
        [$cp, $cn, $out, $ret] = array_map(
            static fn(string $pin): int => $pinnet[$node['id'] . ':' . $pin] - 1,
            self::PINS[$node['type']]
        );
        $add = static function (int $r, int $c, float $k) use (&$a): void {
            if ($r >= 0 && $c >= 0) {
                $a[$r][$c] += $k;
            }
        };
        if ($node['type'] === 'VCVS') {
            $add($row, $cp, -$p['gain']);
            $add($row, $cn, $p['gain']);
        } else if ($node['type'] === 'CCCS') {
            $add($out, $row, $p['beta']);
            $add($ret, $row, -$p['beta']);
        } else {
            $add($out, $cp, $p['gm']);
            $add($out, $cn, -$p['gm']);
            $add($ret, $cp, -$p['gm']);
            $add($ret, $cn, $p['gm']);
        }
    }

    /**
     * Current of the output, from p through the source to n.
     *
     * @param array $node dependent source
     * @param float $control voltage of cp against cn
     * @param float $branch current of the branch row, for VCVS and CCCS
     * @return float amperes
     */
    public static function current(array $node, float $control, float $branch): float {
        $p = dc_simulator::props($node);
        if ($node['type'] === 'VCCS') {
            return $p['gm'] * $control;
        }
        return $node['type'] === 'CCCS' ? $p['beta'] * $branch : $branch;
    }
}
