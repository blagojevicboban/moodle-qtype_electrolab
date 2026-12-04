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
 * Three-terminal voltage regulator model.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_electrolab\local;

/**
 * State model of a 78xx / 79xx regulator, the PHP mirror of engine/regulator.js.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class regulator_model {
    /** @var int No output. */
    public const OFF = 0;
    /** @var int The output holds its voltage. */
    public const ON = 1;
    /** @var int The output follows the input minus the dropout voltage. */
    public const DROPOUT = 2;
    /** @var int The output current is limited. */
    public const LIMIT = 3;
    /** @var string[] State names, indexed by state. */
    public const NAMES = ['off', 'regulating', 'dropout', 'limit'];
    /** @var float Smallest output voltage that defines the polarity. */
    private const MIN_VOUT = 1.0;
    /** @var float Tolerance of the state change tests. */
    private const STATE_EPS = 1e-6;

    /** @var array<string, string[]> Pins. */
    public const PINS = ['REGULATOR' => ['in', 'gnd', 'out']];

    /** @var array<string, array<string, float|int>> Default properties. */
    public const DEFAULTS = ['REGULATOR' => ['vout' => 5, 'vdrop' => 2, 'iq' => 0.005, 'ilim' => 1.5]];

    /** @var array<string, array<string, float[]>> Allowed ranges. */
    public const RANGES = [
        'REGULATOR' => ['vout' => [-30.0, 30.0], 'vdrop' => [0.0, 10.0], 'iq' => [0.0, 0.1], 'ilim' => [0.001, 10.0]],
    ];

    /**
     * Whether the output voltage is far enough from zero to define the polarity.
     *
     * @param array $p properties with defaults applied
     * @return bool
     */
    public static function ok(array $p): bool {
        return abs($p['vout']) >= self::MIN_VOUT;
    }

    /**
     * Polarity of a regulator.
     *
     * @param array $p properties with defaults applied
     * @return int 1 for a positive regulator, -1 for a negative one
     */
    public static function sign(array $p): int {
        return $p['vout'] < 0 ? -1 : 1;
    }

    /**
     * Next state from the solution of the present state, in values normalised to a positive regulator.
     *
     * @param array $p properties with defaults applied
     * @param int $state present state
     * @param float $vi input voltage against the gnd pin
     * @param float $vo output voltage against the gnd pin
     * @param float $io output current
     * @return int the state to solve next
     */
    public static function next_state(array $p, int $state, float $vi, float $vo, float $io): int {
        $target = abs($p['vout']);
        $room = $vi - $p['vdrop'];
        $follow = $room < $target - self::STATE_EPS ? self::DROPOUT : self::ON;
        if ($state === self::OFF) {
            return $room > $vo + self::STATE_EPS && $room > self::STATE_EPS ? $follow : self::OFF;
        }
        if ($room < -self::STATE_EPS) {
            return self::OFF;
        }
        if ($state === self::LIMIT) {
            return $vo > min($target, $room) + self::STATE_EPS ? $follow : self::LIMIT;
        }
        if ($io > $p['ilim'] + self::STATE_EPS) {
            return self::LIMIT;
        }
        if ($io < -self::STATE_EPS) {
            return self::OFF;
        }
        if ($state === self::ON) {
            return $target > $room + self::STATE_EPS ? self::DROPOUT : self::ON;
        }
        return $room > $target + self::STATE_EPS ? self::ON : self::DROPOUT;
    }
}
