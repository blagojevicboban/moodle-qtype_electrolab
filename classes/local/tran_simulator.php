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
 * ElectroLab transient solver (mirror of filter_electrolab/engine/tran): fixed-step time stepping with companion models.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_electrolab\local;

/**
 * Transient analysis of an ElectroLab circuit and measurements of the resulting waveforms.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tran_simulator {
    /** @var int Most time steps a run may take. */
    public const MAX_STEPS = 20000;
    /** @var float The first solve at t = 0 uses this fraction of the step so that the initial states hold. */
    private const START_FRACTION = 1e-6;

    /**
     * Check the run settings.
     *
     * @param array $opts tstop, dt, method, ic
     * @return string|null error code or null
     */
    public static function validate_options(array $opts): ?string {
        $ok = static fn($v): bool => (is_int($v) || is_float($v)) && is_finite((float) $v) && $v > 0;
        if (!$ok($opts['tstop'] ?? null) || !$ok($opts['dt'] ?? null) || $opts['dt'] > $opts['tstop']) {
            return 'bad_tran';
        }
        $methodok = in_array($opts['method'] ?? 'be', ['be', 'trap'], true);
        if (!$methodok || !in_array($opts['ic'] ?? 'zero', ['zero', 'dc', 'explicit'], true)) {
            return 'bad_tran';
        }
        return (int) round($opts['tstop'] / $opts['dt']) > self::MAX_STEPS ? 'too_many_steps' : null;
    }

    /**
     * Initial capacitor voltages and inductor currents.
     *
     * @param array $circuit validated circuit
     * @param string $ic zero, dc or explicit
     * @return array cap, ind, status and start (LED, fuse, op-amp and junction states of the operating point, or null)
     */
    private static function initial_states(array $circuit, string $ic): array {
        $cap = [];
        $ind = [];
        $tr = [];
        $dc = null;
        if ($ic === 'dc') {
            $setup = dc_simulator::prepare($circuit, false);
            $states = dc_simulator::new_states($circuit);
            $r = dc_simulator::settle($circuit, $setup, $states);
            if ($r['status'] !== 'ok') {
                return ['cap' => $cap, 'ind' => $ind, 'tr' => $tr, 'status' => $r['status']];
            }
            $dc = ['setup' => $setup, 'sol' => $r['sol'], 'states' => $states];
        }
        foreach ($circuit['nodes'] as $node) {
            $p = dc_simulator::props($node);
            $id = $node['id'];
            if ($node['type'] === 'CAPACITOR') {
                $v = $ic === 'explicit' ? (float) $p['v0'] : 0.0;
                if ($dc !== null) {
                    $na = $dc['setup']['pinnet'][$id . ':a'];
                    $nb = $dc['setup']['pinnet'][$id . ':b'];
                    $v = ($na === 0 ? 0.0 : $dc['sol'][$na - 1]) - ($nb === 0 ? 0.0 : $dc['sol'][$nb - 1]);
                }
                $cap[$id] = ['v' => $v, 'i' => 0.0];
            } else if ($node['type'] === 'INDUCTOR') {
                $i = $ic === 'explicit' ? (float) $p['i0'] : 0.0;
                if ($dc !== null) {
                    $i = $dc['sol'][$dc['setup']['branchidx'][$id]];
                }
                $ind[$id] = ['v' => 0.0, 'i' => $i];
            } else if (part_models::is_transformer($node)) {
                [$p1, $p2, $s1, $s2] = part_models::winding_pins($node);
                $tr[$id] = [
                    'v1' => 0.0, 'v2' => 0.0,
                    'i1' => self::winding_current($dc, $id, $p1, $p2), 'i2' => self::winding_current($dc, $id, $s1, $s2),
                ];
            }
        }
        return ['cap' => $cap, 'ind' => $ind, 'tr' => $tr, 'status' => 'ok', 'start' => $dc !== null ? $dc['states'] : null];
    }

    /**
     * Initial current of a transformer winding: in the DC operating point the windings are 1 mOhm wires.
     *
     * @param array|null $dc operating point (setup, sol) or null for zero initial conditions
     * @param string $id node id
     * @param string $a first pin of the winding
     * @param string $b second pin
     * @return float
     */
    private static function winding_current(?array $dc, string $id, string $a, string $b): float {
        if ($dc === null) {
            return 0.0;
        }
        $v = static function (string $pin) use ($dc, $id): float {
            $net = $dc['setup']['pinnet'][$id . ':' . $pin];
            return $net === 0 ? 0.0 : $dc['sol'][$net - 1];
        };
        return ($v($a) - $v($b)) / 0.001;
    }

    /**
     * Run a transient analysis.
     *
     * @param array $circuit circuit (electrolab-v1)
     * @param array $opts tstop, dt, method (be or trap) and ic (zero, dc or explicit)
     * @return array status, t, voltages, currents, powers, net, netOfPin and final (series: one value per time point)
     */
    public static function run(array $circuit, array $opts): array {
        $empty = static fn(string $status): array => [
            'status' => $status, 't' => [], 'voltages' => [], 'currents' => [], 'powers' => [], 'net' => [],
            'netOfPin' => [], 'final' => null,
        ];
        $error = dc_simulator::validate($circuit) ?? self::validate_options($opts);
        if ($error !== null) {
            $res = $empty('invalid');
            $res['error'] = $error;
            return $res;
        }
        $circuit = dc_simulator::expand_circuit($circuit);
        $setup = dc_simulator::prepare($circuit, true);
        if ($setup === null) {
            return $empty('no_ground');
        }
        $init = self::initial_states($circuit, $opts['ic'] ?? 'zero');
        if ($init['status'] !== 'ok') {
            return $empty($init['status']);
        }
        $steps = (int) round($opts['tstop'] / $opts['dt']);
        $method = $opts['method'] ?? 'be';
        $states = $init['start'] ?? dc_simulator::new_states($circuit);
        $states['tran'] = [
            't' => 0.0, 'ts' => 0.0, 'dt' => $opts['dt'] * self::START_FRACTION, 'trap' => false,
            'cap' => $init['cap'], 'ind' => $init['ind'], 'tr' => $init['tr'], 'op' => [], 'init' => true,
        ];
        $out = $empty('ok');
        $out['dt'] = $opts['dt'];
        $out['method'] = $method;
        $out['netOfPin'] = $setup['pinnet'];
        for ($k = 0; $k <= $setup['netcount']; $k++) {
            $out['net'][$k] = [];
        }
        $recorded = [];
        foreach ($circuit['nodes'] as $node) {
            if (!in_array($node['type'], ['GROUND', 'JUNCTION', 'NOTE', 'OHMMETER'], true)) {
                foreach (part_models::is_transformer($node) ? ['', ':s'] : [''] as $side) {
                    $key = $node['id'] . $side;
                    $recorded[] = $key;
                    $out['voltages'][$key] = [];
                    $out['currents'][$key] = [];
                    $out['powers'][$key] = [];
                }
            }
        }
        for ($n = 0; $n <= $steps; $n++) {
            $states['tran']['t'] = $n * $opts['dt'];
            $states['tran']['ts'] = max(0.0, ($n - 1) * $opts['dt']);
            if ($n > 0) {
                $states['tran']['init'] = false;
                $states['tran']['dt'] = (float) $opts['dt'];
                $states['tran']['trap'] = $method === 'trap';
            }
            $r = dc_simulator::settle($circuit, $setup, $states);
            if ($r['status'] !== 'ok') {
                $out['status'] = $r['status'];
                $out['problem'] = $r['problem'];
                $out['failedAt'] = $states['tran']['t'];
                return $out;
            }
            $res = dc_simulator::collect($circuit, $setup, $states, $r['sol']);
            $out['t'][] = $states['tran']['t'];
            $out['net'][0][] = 0.0;
            for ($k = 1; $k <= $setup['netcount']; $k++) {
                $out['net'][$k][] = $r['sol'][$k - 1];
            }
            foreach ($recorded as $id) {
                $out['voltages'][$id][] = $res['voltages'][$id];
                $out['currents'][$id][] = $res['currents'][$id];
                $out['powers'][$id][] = $res['powers'][$id] ?? 0.0;
            }
            foreach ($circuit['nodes'] as $node) {
                $id = $node['id'];
                if ($node['type'] === 'OPAMP') {
                    $net = $setup['pinnet'][$id . ':out'];
                    $states['tran']['op'][$id] = $net === 0 ? 0.0 : $r['sol'][$net - 1];
                } else if ($node['type'] === 'CAPACITOR') {
                    $states['tran']['cap'][$id] = ['v' => $res['voltages'][$id], 'i' => $res['currents'][$id]];
                } else if ($node['type'] === 'INDUCTOR') {
                    $states['tran']['ind'][$id] = ['v' => $res['voltages'][$id], 'i' => $res['currents'][$id]];
                } else if (part_models::is_transformer($node)) {
                    $states['tran']['tr'][$id] = [
                        'v1' => $res['voltages'][$id], 'i1' => $res['currents'][$id],
                        'v2' => $res['voltages'][$id . ':s'], 'i2' => $res['currents'][$id . ':s'],
                    ];
                }
            }
            $out['final'] = $res;
        }
        foreach ($circuit['nodes'] as $node) {
            if ($node['type'] === 'FREQ_COUNTER') {
                $gate = (float) dc_simulator::props($node)['gate'];
                $out['counters'][$node['id']] = instruments::count_frequency($out['t'], $out['voltages'][$node['id']], $gate);
            }
        }
        return $out;
    }

    /**
     * The series a signal specification names.
     *
     * @param array $run result of run()
     * @param string $spec v:ID (voltage across a part), i:ID (current), p:ID (power) or n:ID:PIN (pin potential)
     * @return array|null samples or null for an unknown signal
     */
    public static function signal(array $run, string $spec): ?array {
        $parts = explode(':', $spec);
        $kind = $parts[0];
        $id = $parts[1] ?? '';
        if ($kind === 'n') {
            $net = $run['netOfPin'][$id . ':' . ($parts[2] ?? '')] ?? null;
            return $net === null ? null : $run['net'][$net];
        }
        $table = ['v' => 'voltages', 'i' => 'currents', 'p' => 'powers'][$kind] ?? null;
        if (($parts[2] ?? '') === 's') {
            $id .= ':s';
        }
        return $table !== null && isset($run[$table][$id]) ? $run[$table][$id] : null;
    }

    /**
     * Value of a series at time t, interpolated linearly between samples and clamped at the ends.
     *
     * @param array $t sample times
     * @param array $y samples
     * @param float $at time
     * @return float
     */
    public static function value_at(array $t, array $y, float $at): float {
        $last = count($t) - 1;
        if ($at <= $t[0]) {
            return (float) $y[0];
        }
        if ($at >= $t[$last]) {
            return (float) $y[$last];
        }
        $lo = 0;
        $hi = $last;
        while ($hi - $lo > 1) {
            $mid = ($lo + $hi) >> 1;
            if ($t[$mid] <= $at) {
                $lo = $mid;
            } else {
                $hi = $mid;
            }
        }
        return $y[$lo] + ($y[$hi] - $y[$lo]) * ($at - $t[$lo]) / ($t[$hi] - $t[$lo]);
    }

    /**
     * First time the series crosses a level, interpolated; null when it never does.
     *
     * @param array $t sample times
     * @param array $y samples
     * @param float $level threshold
     * @return float|null
     */
    public static function crossing(array $t, array $y, float $level): ?float {
        for ($k = 1; $k < count($y); $k++) {
            if (($y[$k - 1] - $level) * ($y[$k] - $level) <= 0 && $y[$k - 1] != $y[$k]) {
                return $t[$k - 1] + ($t[$k] - $t[$k - 1]) * ($level - $y[$k - 1]) / ($y[$k] - $y[$k - 1]);
            }
        }
        return null;
    }

    /**
     * Time at which a series leaves its first value (by more than 0.01 percent of its total change, at least 3e-6).
     *
     * @param array $t sample times
     * @param array $y samples
     * @return float
     */
    private static function departure(array $t, array $y): float {
        $n = count($y);
        $level = max(1e-4 * abs($y[$n - 1] - $y[0]), 3e-6);
        $k = 0;
        while ($k < $n - 1 && abs($y[$k + 1] - $y[0]) <= $level) {
            $k++;
        }
        if ($k >= $n - 1) {
            return (float) $t[0];
        }
        $side = $y[$k + 1] <=> $y[0];
        return $t[$k] + ($t[$k + 1] - $t[$k]) * ($y[0] + $side * $level - $y[$k]) / ($y[$k + 1] - $y[$k]);
    }

    /**
     * Measurements of a series: min, max, pp, mean, rms, final, riseTime (10 to 90 percent) and tau (63.2 percent).
     *
     * @param array $t sample times
     * @param array $y samples
     * @return array
     */
    public static function measure(array $t, array $y): array {
        $n = count($y);
        $min = INF;
        $max = -INF;
        $area = 0.0;
        $sq = 0.0;
        for ($k = 0; $k < $n; $k++) {
            $min = min($min, $y[$k]);
            $max = max($max, $y[$k]);
            if ($k > 0) {
                $w = $t[$k] - $t[$k - 1];
                $area += $w * ($y[$k] + $y[$k - 1]) / 2;
                $sq += $w * ($y[$k] * $y[$k] + $y[$k - 1] * $y[$k - 1]) / 2;
            }
        }
        $span = $t[$n - 1] - $t[0];
        $first = $y[0];
        $last = $y[$n - 1];
        $at = static fn(float $f): ?float => self::crossing($t, $y, $first + ($last - $first) * $f);
        $t10 = $at(0.1);
        $t90 = $at(0.9);
        $t632 = $at(1 - exp(-1));
        $start = self::departure($t, $y);
        return [
            'min' => $min, 'max' => $max, 'pp' => $max - $min, 'mean' => $span > 0 ? $area / $span : $first,
            'rms' => $span > 0 ? sqrt($sq / $span) : abs($first), 'final' => $last,
            'riseTime' => $t10 !== null && $t90 !== null ? $t90 - $t10 : null, 'tau' => $t632 === null ? null : $t632 - $start,
        ];
    }

    /**
     * Run one transient golden test case.
     *
     * @param array $case golden test case
     * @return array status, steps and samples (or valid and error)
     */
    public static function run_case(array $case): array {
        $error = dc_simulator::validate($case['circuit']) ?? self::validate_options($case['run']);
        if ($error !== null) {
            return ['valid' => false, 'error' => $error];
        }
        if (($case['run']['type'] ?? '') === 'validate') {
            return ['valid' => true];
        }
        $run = self::run($case['circuit'], $case['run']);
        $out = ['status' => $run['status'], 'steps' => count($run['t']), 'samples' => []];
        foreach ($case['run']['at'] ?? [] as $at) {
            $sample = ['t' => $at, 'voltages' => [], 'currents' => []];
            foreach (array_keys($run['voltages']) as $id) {
                $sample['voltages'][$id] = self::value_at($run['t'], $run['voltages'][$id], (float) $at);
                $sample['currents'][$id] = self::value_at($run['t'], $run['currents'][$id], (float) $at);
            }
            $out['samples'][] = $sample;
        }
        if (!empty($run['counters'])) {
            $out['counters'] = $run['counters'];
        }
        return $out;
    }
}
