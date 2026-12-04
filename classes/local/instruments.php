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
 * Laboratory instruments.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_electrolab\local;

/**
 * Accuracy of meters with a measuring range, the LCR meter and the frequency counter, the PHP mirror of
 * engine/instruments.js.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class instruments {
    /** @var array<string, string[]> Pins of the parts that are instruments only. */
    public const PINS = ['LCR_METER' => ['p', 'n'], 'FREQ_COUNTER' => ['p', 'n']];

    /** @var array<string, array<string, float|int>> Default properties, the meters included. */
    public const DEFAULTS = [
        'VOLTMETER' => ['display' => 0, 'range' => 0, 'class' => 1.5, 'rv' => 0],
        'AMMETER' => ['display' => 0, 'range' => 0, 'class' => 1.5, 'ri' => 0],
        'LCR_METER' => ['f' => 1000],
        'FREQ_COUNTER' => ['gate' => 0.1],
    ];

    /** @var array<string, array<string, float[]>> Allowed ranges. */
    public const RANGES = [
        'VOLTMETER' => ['range' => [0.0, 1000.0], 'class' => [0.05, 5.0], 'rv' => [0.0, 1e9]],
        'AMMETER' => ['range' => [0.0, 1000.0], 'class' => [0.05, 5.0], 'ri' => [0.0, 1000.0]],
        'LCR_METER' => ['f' => [1.0, 1e7]],
        'FREQ_COUNTER' => ['gate' => [0.001, 100.0]],
    ];

    /**
     * Are the properties valid? The display of a meter is 0 (digital) or 1 (analog).
     *
     * @param array $p properties with defaults applied
     * @return bool
     */
    public static function ok(array $p): bool {
        return !array_key_exists('display', $p) || $p['display'] === 0 || $p['display'] === 1;
    }

    /**
     * Round to 9 significant digits.
     *
     * @param float $v value
     * @return float
     */
    public static function precise(float $v): float {
        return $v == 0 ? 0.0 : (float) sprintf('%.8e', $v);
    }

    /**
     * Current a meter with an internal resistance draws; zero for an ideal one.
     *
     * @param float $v voltage across the meter
     * @param float $rv internal resistance in ohms
     * @return float
     */
    public static function meter_current(float $v, float $rv): float {
        return $rv > 0 ? $v / $rv : 0.0;
    }

    /**
     * Accuracy of a reading of a meter with a measuring range.
     *
     * @param array $p meter properties with defaults applied
     * @param float $reading value shown
     * @return array|null null without a range; absError in the unit of the reading, relError in percent of it
     */
    public static function accuracy(array $p, float $reading): ?array {
        if (!($p['range'] > 0)) {
            return null;
        }
        $abserror = $p['class'] * $p['range'] / 100;
        $size = abs($reading);
        return [
            'range' => $p['range'], 'class' => $p['class'], 'absError' => self::precise($abserror),
            'relError' => $size < 1e-12 ? null : self::precise(100 * $abserror / $size), 'over' => $size > $p['range'],
        ];
    }

    /**
     * Frequency as a counter shows it: rising zero crossings in the last gate time of a run, divided by the gate time.
     *
     * @param float[] $t sample times
     * @param float[] $y samples
     * @param float $gate gate time in seconds
     * @return array count, frequency (both null when the run is shorter than the gate) and resolution
     */
    public static function count_frequency(array $t, array $y, float $gate): array {
        $resolution = self::precise(1 / $gate);
        $end = $t ? $t[count($t) - 1] : 0.0;
        if (!($end >= $gate * (1 - 1e-9))) {
            return ['count' => null, 'frequency' => null, 'resolution' => $resolution];
        }
        $from = $end - $gate * (1 - 1e-9);
        $count = 0;
        for ($k = 1; $k < count($t); $k++) {
            if ($t[$k] > $from && $y[$k - 1] < 0 && $y[$k] >= 0) {
                $count++;
            }
        }
        return ['count' => $count, 'frequency' => self::precise($count / $gate), 'resolution' => $resolution];
    }
}
