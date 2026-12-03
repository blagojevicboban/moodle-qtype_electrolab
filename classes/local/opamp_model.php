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
 * ElectroLab operational amplifier model (mirror of filter_electrolab/engine/opamp, keep both in step).
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_electrolab\local;

/**
 * Pure functions of the op-amp: gain, pole, and the state machine of the linear and the two saturated states.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class opamp_model {
    /** @var float Gain of an op-amp marked ideal. */
    public const IDEAL_GAIN = 1e9;
    /** @var float Tolerance of the state change tests in volts. */
    private const STATE_EPS = 1e-9;

    /** @var array<string, string[]> Pins. */
    public const PINS = ['OPAMP' => ['inp', 'inn', 'out']];

    /** @var array<string, array<string, float|int>> Default properties. */
    public const DEFAULTS = ['OPAMP' => ['gain' => 1e5, 'gbw' => 1e6, 'vpos' => 12, 'vneg' => -12, 'ideal' => 0]];

    /** @var array<string, array<string, float[]>> Allowed ranges of the numeric properties. */
    public const RANGES = [
        'OPAMP' => ['gain' => [10.0, 1e9], 'gbw' => [1.0, 1e12], 'vpos' => [-100.0, 100.0], 'vneg' => [-100.0, 100.0]],
    ];

    /**
     * Open-loop DC gain.
     *
     * @param array $p properties with defaults applied
     * @return float
     */
    public static function gain(array $p): float {
        return $p['ideal'] === 1 ? self::IDEAL_GAIN : (float) $p['gain'];
    }

    /**
     * Pole angular frequency in rad/s, 0 for an ideal op-amp.
     *
     * @param array $p properties with defaults applied
     * @return float
     */
    public static function pole(array $p): float {
        return $p['ideal'] === 1 ? 0.0 : 2 * M_PI * $p['gbw'] / $p['gain'];
    }

    /**
     * Backward-Euler lag factor dt * pole of a transient step, 0 without lag (DC, ideal, first point).
     *
     * @param array $p properties with defaults applied
     * @param array|null $tran transient context or null
     * @return float
     */
    public static function lag_factor(array $p, ?array $tran): float {
        return ($tran !== null && empty($tran['init'])) ? $tran['dt'] * self::pole($p) : 0.0;
    }

    /**
     * Unclamped linear-region output at the present input difference.
     *
     * @param array $p properties with defaults applied
     * @param float $vd input difference
     * @param array|null $tran transient context or null
     * @param float $vprev output of the previous time step
     * @return float
     */
    public static function linear(array $p, float $vd, ?array $tran, float $vprev): float {
        $a = self::gain($p);
        $k = self::lag_factor($p, $tran);
        return $k == 0.0 ? $a * $vd : ($vprev + $k * $a * $vd) / (1 + $k);
    }

    /**
     * Next state from the solution of the present one: 0 linear, 1 saturated high, -1 saturated low.
     *
     * @param array $p properties with defaults applied
     * @param int $state present state
     * @param float $vd input difference of the solution
     * @param float $vout output voltage of the solution
     * @param array|null $tran transient context or null
     * @param float $vprev output of the previous time step
     * @return int the state to solve next; a saturated state that is not consistent gives 0 and the caller decides with a
     *     stability test whether the other rail is the better guess
     */
    public static function next_state(array $p, int $state, float $vd, float $vout, ?array $tran, float $vprev): int {
        if ($state === 0) {
            if ($vout > $p['vpos'] + self::STATE_EPS) {
                return 1;
            }
            return $vout < $p['vneg'] - self::STATE_EPS ? -1 : 0;
        }
        $lin = self::linear($p, $vd, $tran, $vprev);
        if (($state === 1 && $lin < $p['vpos'] - self::STATE_EPS) || ($state === -1 && $lin > $p['vneg'] + self::STATE_EPS)) {
            return 0;
        }
        return $state;
    }

    /**
     * Whether the supply rails are consistent.
     *
     * @param array $p properties with defaults applied
     * @return bool
     */
    public static function rails_ok(array $p): bool {
        return $p['vneg'] < $p['vpos'];
    }
}
