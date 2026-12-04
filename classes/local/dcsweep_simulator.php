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
 * ElectroLab DC sweep (mirror of filter_electrolab/engine/dcsweep).
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_electrolab\local;

/**
 * Steps a source or potentiometer, solves the DC operating point at every value and measures the resulting curves.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dcsweep_simulator {
    /** @var int Most points of one curve. */
    public const MAX_POINTS = 2000;
    /** @var int Most values of the second quantity. */
    public const MAX_CURVES = 10;
    /** @var string[] Measurements on a curve. */
    public const MEASURES = ['at', 'slope', 'crossing', 'min', 'max'];
    /** @var array<string, array> The quantity that can be stepped, by part type: property name and its range. */
    public const SWEEPABLE = [
        'VOLTAGE_SOURCE' => ['voltage', 0, 100],
        'CURRENT_SOURCE' => ['current', 0, 10],
        'POTENTIOMETER' => ['position', 0, 1],
        'BATTERY' => ['emf', 0, 100],
    ];

    /**
     * The stepped quantity of a part.
     *
     * @param array $circuit circuit
     * @param mixed $id node id
     * @return array|null [property, minimum, maximum] or null when the part cannot be swept
     */
    private static function sweepable_of(array $circuit, $id): ?array {
        foreach ($circuit['nodes'] ?? [] as $node) {
            if ($node['id'] === $id) {
                return self::SWEEPABLE[$node['type']] ?? null;
            }
        }
        return null;
    }

    /**
     * Is this a finite number within the limits?
     *
     * @param mixed $v candidate
     * @param float $min lowest value
     * @param float $max highest value
     * @return bool
     */
    private static function inside($v, float $min, float $max): bool {
        return (is_int($v) || is_float($v)) && is_finite((float) $v) && $v >= $min && $v <= $max;
    }

    /**
     * Check the second parameter of a sweep.
     *
     * @param array $circuit circuit
     * @param array $opts sweep settings
     * @return bool true without a parameter or with a valid one
     */
    private static function param_ok(array $circuit, array $opts): bool {
        $p = $opts['param'] ?? null;
        if ($p === null) {
            return true;
        }
        $range = is_array($p) && ($p['id'] ?? null) !== $opts['source'] ? self::sweepable_of($circuit, $p['id'] ?? null) : null;
        $values = $range === null ? null : ($p['values'] ?? null);
        if (!is_array($values) || !array_is_list($values) || !$values || count($values) > self::MAX_CURVES) {
            return false;
        }
        foreach ($values as $v) {
            if (!self::inside($v, $range[1], $range[2])) {
                return false;
            }
        }
        return true;
    }

    /**
     * Number of points of a sweep.
     *
     * @param array $opts sweep settings
     * @return int
     */
    public static function point_count(array $opts): int {
        return (int) floor(($opts['stop'] - $opts['start']) / $opts['step'] + 1e-9) + 1;
    }

    /**
     * Check the settings of a sweep.
     *
     * @param array $circuit circuit
     * @param array $opts source, start, stop, step and optionally param
     * @return string|null error code or null
     */
    public static function validate_sweep(array $circuit, array $opts): ?string {
        $range = self::sweepable_of($circuit, $opts['source'] ?? null);
        if ($range === null) {
            return 'bad_sweep';
        }
        $start = $opts['start'] ?? null;
        $stop = $opts['stop'] ?? null;
        $step = $opts['step'] ?? null;
        if (!self::inside($start, $range[1], $range[2]) || !self::inside($stop, $range[1], $range[2])) {
            return 'bad_sweep';
        }
        if (!self::inside($step, -1e12, 1e12) || $step == 0 || !(($stop - $start) / $step > 0)) {
            return 'bad_sweep';
        }
        if (!self::param_ok($circuit, $opts)) {
            return 'bad_sweep';
        }
        return self::point_count($opts) > self::MAX_POINTS ? 'too_many_points' : null;
    }

    /**
     * Overwrite the stepped property of a part, in the circuit and in the copy of its branches that the setup holds.
     *
     * @param array $circuit circuit (by reference)
     * @param array $setup result of dc_simulator::prepare() (by reference)
     * @param string $id node id
     * @param float $value new value
     */
    private static function set_value(array &$circuit, array &$setup, string $id, float $value): void {
        foreach ($circuit['nodes'] as $i => $node) {
            if ($node['id'] === $id) {
                $circuit['nodes'][$i]['props'][self::SWEEPABLE[$node['type']][0]] = $value;
            }
        }
        foreach ($setup['branches'] as $i => $node) {
            if ($node['id'] === $id) {
                $setup['branches'][$i]['props'][self::SWEEPABLE[$node['type']][0]] = $value;
            }
        }
    }

    /**
     * Add the readings of one point to a curve.
     *
     * @param array $curve curve being filled (by reference)
     * @param array $res collected results of the point
     * @param array $sol solution vector
     */
    private static function record(array &$curve, array $res, array $sol): void {
        foreach (array_keys($curve['voltages']) as $id) {
            $curve['voltages'][$id][] = $res['voltages'][$id];
            $curve['currents'][$id][] = $res['currents'][$id];
            $curve['powers'][$id][] = $res['powers'][$id] ?? 0;
        }
        foreach (array_keys($curve['net']) as $k) {
            $curve['net'][$k][] = $k === 0 ? 0 : $sol[$k - 1];
        }
        foreach ($res['semis'] as $id => $semi) {
            foreach ($semi as $key => $value) {
                if (is_int($value) || is_float($value)) {
                    $curve['semis'][$id][$key][] = $value;
                }
            }
        }
    }

    /**
     * Solve all points of one curve; each point starts from the states of the previous one.
     *
     * @param array $circuit expanded circuit
     * @param array $setup result of dc_simulator::prepare()
     * @param array $opts sweep settings
     * @param array $xs values of the swept quantity
     * @param float|null $param value of the second quantity
     * @return array status, problem, failedat and curve
     */
    private static function run_curve(array $circuit, array $setup, array $opts, array $xs, ?float $param): array {
        if ($param !== null) {
            self::set_value($circuit, $setup, $opts['param']['id'], $param);
        }
        $states = dc_simulator::new_states($circuit);
        $curve = null;
        foreach ($xs as $x) {
            self::set_value($circuit, $setup, $opts['source'], $x);
            $r = dc_simulator::settle($circuit, $setup, $states);
            if ($r['status'] !== 'ok') {
                // The previous point is a bad starting guess after a jump: try once more from scratch.
                $states = dc_simulator::new_states($circuit);
                $r = dc_simulator::settle($circuit, $setup, $states);
            }
            if ($r['status'] !== 'ok') {
                return ['status' => $r['status'], 'problem' => $r['problem'], 'failedat' => $x, 'curve' => null];
            }
            $res = dc_simulator::collect($circuit, $setup, $states, $r['sol']);
            if ($curve === null) {
                $empty = array_fill_keys(array_keys($res['voltages']), []);
                $curve = [
                    'param' => $param, 'voltages' => $empty, 'currents' => $empty, 'powers' => $empty,
                    'net' => array_fill(0, $setup['netcount'] + 1, []), 'netOfPin' => $setup['pinnet'], 'semis' => [],
                ];
            }
            self::record($curve, $res, $r['sol']);
        }
        return ['status' => 'ok', 'problem' => '', 'failedat' => 0, 'curve' => $curve];
    }

    /**
     * Run a DC sweep.
     *
     * @param array $input circuit (electrolab-v1)
     * @param array $opts source, start, stop, step and optionally param (id and values)
     * @return array status, x and curves; error, problem and failedat when the run fails
     */
    public static function run(array $input, array $opts): array {
        $empty = static fn(string $status): array => ['status' => $status, 'x' => [], 'curves' => []];
        $error = dc_simulator::validate($input) ?? self::validate_sweep($input, $opts);
        if ($error !== null) {
            return $empty('invalid') + ['error' => $error];
        }
        $circuit = dc_simulator::expand_circuit($input);
        $setup = dc_simulator::prepare($circuit);
        if ($setup === null) {
            return $empty('no_ground');
        }
        $range = self::sweepable_of($input, $opts['source']);
        $xs = [];
        for ($k = 0; $k < self::point_count($opts); $k++) {
            $x = round(($opts['start'] + $k * $opts['step']) * 1e12) / 1e12;
            $xs[] = (float) min($range[2], max($range[1], $x));
        }
        $out = ['status' => 'ok', 'x' => $xs, 'curves' => []];
        foreach (isset($opts['param']) ? $opts['param']['values'] : [null] as $param) {
            $r = self::run_curve($circuit, $setup, $opts, $xs, $param === null ? null : (float) $param);
            if ($r['status'] !== 'ok') {
                return $empty($r['status']) + ['problem' => $r['problem'], 'failedat' => $r['failedat']];
            }
            $out['curves'][] = $r['curve'];
        }
        return $out;
    }

    /**
     * The series a signal specification names on one curve: x, v:ID, i:ID, p:ID, n:ID:PIN or semi:ID:KEY.
     *
     * @param array $run result of run()
     * @param int $index curve index
     * @param string $spec signal
     * @return array|null samples or null for an unknown signal
     */
    public static function signal(array $run, int $index, string $spec): ?array {
        $curve = $run['curves'][$index] ?? null;
        if ($curve === null) {
            return null;
        }
        if ($spec === 'x') {
            return $run['x'];
        }
        $parts = explode(':', $spec);
        if ($parts[0] === 'semi') {
            return $curve['semis'][$parts[1] ?? ''][$parts[2] ?? ''] ?? null;
        }
        return tran_simulator::signal($curve, $spec);
    }

    /**
     * Interpolate B where the series A first reaches a value.
     *
     * @param array $a series searched
     * @param array $b series read
     * @param float $value value of A
     * @return array|null y and slope dB/dA there, or null when A never reaches the value
     */
    private static function locate(array $a, array $b, float $value): ?array {
        for ($k = 1; $k < count($a); $k++) {
            if (($a[$k - 1] - $value) * ($a[$k] - $value) <= 0 && $a[$k - 1] != $a[$k]) {
                $slope = ($b[$k] - $b[$k - 1]) / ($a[$k] - $a[$k - 1]);
                return ['y' => $b[$k - 1] + $slope * ($value - $a[$k - 1]), 'slope' => $slope];
            }
        }
        return null;
    }

    /**
     * A measurement on a curve y(x), interpolated linearly between the points.
     *
     * @param array|null $x abscissa
     * @param array|null $y ordinate
     * @param array $what measure (at, slope, crossing, min or max), at and level
     * @return float|null the value, or null when it does not exist on this curve
     */
    public static function measure(?array $x, ?array $y, array $what): ?float {
        if (!$x || !$y) {
            return null;
        }
        $measure = $what['measure'];
        if ($measure === 'min' || $measure === 'max') {
            return (float) ($measure === 'min' ? min($y) : max($y));
        }
        if ($measure === 'crossing') {
            $hit = self::locate($y, $x, (float) $what['level']);
            return $hit === null ? null : (float) $hit['y'];
        }
        $hit = self::locate($x, $y, (float) $what['at']);
        if ($hit === null) {
            return null;
        }
        return (float) ($measure === 'slope' ? $hit['slope'] : $hit['y']);
    }

    /**
     * Run one golden test case: the values of the listed signals at the listed point indices of every curve.
     *
     * @param array $case golden test case
     * @return array
     */
    public static function run_case(array $case): array {
        $run = self::run($case['circuit'], $case['run']);
        if ($run['status'] !== 'ok') {
            return ['status' => $run['status']] + (isset($run['error']) ? ['error' => $run['error']] : []);
        }
        $points = $case['run']['points'] ?? [0, count($run['x']) - 1];
        $pick = static fn(array $series): array => array_map(static fn($k) => $series[$k], $points);
        $curves = [];
        foreach ($run['curves'] as $i => $curve) {
            $values = [];
            foreach ($case['run']['signals'] as $spec) {
                $series = self::signal($run, $i, $spec);
                $values[] = $series === null ? null : $pick($series);
            }
            $curves[] = ['param' => $curve['param'], 'values' => $values];
        }
        return ['status' => 'ok', 'count' => count($run['x']), 'x' => $pick($run['x']), 'curves' => $curves];
    }
}
