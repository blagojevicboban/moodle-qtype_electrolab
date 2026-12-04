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
 * ElectroLab AC solver (mirror of filter_electrolab/engine/ac): complex modified nodal analysis of a linear circuit at one
 * frequency (phasors, peak values) and frequency sweeps with -3 dB points.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_electrolab\local;

/**
 * AC analysis of an ElectroLab circuit.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ac_simulator {
    /** @var int Most frequencies a sweep may take. */
    public const MAX_POINTS = 2000;
    /** @var float Lowest frequency in hertz. */
    public const F_MIN = 0.001;
    /** @var float Highest frequency in hertz. */
    public const F_MAX = 1e9;
    /** @var float Conductance to ground of every net. */
    private const GMIN = 1e-12;
    /** @var float Conductance of a closed switch or an intact fuse. */
    private const G_CLOSED = 1000.0;
    /** @var float Smallest accepted pivot. */
    private const PIVOT_EPS = 1e-30;
    /** @var string[] Parts that cannot be linearised (the LED model is piecewise linear). */
    private const NONLINEAR = ['LED', 'SCR', 'TRIAC', 'DIAC', 'LOGIC_GATE'];
    /** @var string[] Parts that need the DC operating point before the small-signal analysis. */
    private const BIASED = [
        'DIODE', 'SCHOTTKY', 'ZENER', 'PHOTODIODE', 'NPN', 'PNP', 'NMOS', 'PMOS', 'NJFET', 'PJFET', 'OPAMP', 'REGULATOR',
    ];
    /** @var array<string, string[]> Parts with a branch current row and the pins of their first current. */
    private const BRANCH_PINS = [
        'VOLTAGE_SOURCE' => ['p', 'n'], 'WAVE_SOURCE' => ['p', 'n'], 'AMMETER' => ['p', 'n'], 'WATTMETER' => ['ip', 'in'],
        'INDUCTOR' => ['a', 'b'], 'TRANSFORMER' => ['p1', 'p2'], 'OPAMP' => ['out', null], 'REGULATOR' => ['in', 'out'],
        'BATTERY' => ['p', 'n'], 'AUTOTRANSFORMER' => ['a', 'tap'], 'VCVS' => ['p', 'n'], 'CCCS' => ['cp', 'cn'],
    ];

    /**
     * Round to 9 decimal places and normalise negative zero.
     *
     * @param float $v number
     * @return float
     */
    private static function round9(float $v): float {
        $r = round($v * 1e9) / 1e9;
        return $r == 0 ? 0.0 : $r;
    }

    /**
     * Round to 9 significant digits.
     *
     * @param float $v number
     * @return float
     */
    private static function sig9(float $v): float {
        if ($v == 0 || !is_finite($v)) {
            return $v == 0 ? 0.0 : $v;
        }
        return (float) sprintf('%.8e', $v);
    }

    /**
     * Check the analysis settings.
     *
     * @param array $opts frequency (point) or type sweep with fstart, fstop, perDecade, out
     * @return string|null error code or null
     */
    public static function validate_options(array $opts): ?string {
        $inrange = static function ($v): bool {
            return (is_int($v) || is_float($v)) && is_finite((float) $v) && $v >= self::F_MIN && $v <= self::F_MAX;
        };
        if (($opts['type'] ?? '') === 'sweep') {
            $bad = !$inrange($opts['fstart'] ?? null) || !$inrange($opts['fstop'] ?? null) || empty($opts['out']);
            if ($bad || $opts['fstart'] >= $opts['fstop']) {
                return 'bad_ac';
            }
            $perdecade = $opts['perDecade'] ?? 20;
            if (!is_int($perdecade) || $perdecade < 1) {
                return 'too_many_points';
            }
            $points = (int) round(log10($opts['fstop'] / $opts['fstart']) * $perdecade) + 1;
            return $points > self::MAX_POINTS ? 'too_many_points' : null;
        }
        return $inrange($opts['frequency'] ?? null) ? null : 'bad_ac';
    }

    /**
     * Solve a complex linear system by Gaussian elimination with partial pivoting.
     *
     * @param array $re real parts of the matrix
     * @param array $im imaginary parts of the matrix
     * @param array $br real parts of the right-hand side
     * @param array $bi imaginary parts of the right-hand side
     * @return array|null [re, im] of the solution or null for a singular matrix
     */
    private static function solve_complex(array $re, array $im, array $br, array $bi): ?array {
        $n = count($br);
        for ($col = 0; $col < $n; $col++) {
            $best = $col;
            $bestmag = hypot($re[$col][$col], $im[$col][$col]);
            for ($r = $col + 1; $r < $n; $r++) {
                $m = hypot($re[$r][$col], $im[$r][$col]);
                if ($m > $bestmag) {
                    $best = $r;
                    $bestmag = $m;
                }
            }
            if ($bestmag < self::PIVOT_EPS) {
                return null;
            }
            if ($best !== $col) {
                [$re[$col], $re[$best]] = [$re[$best], $re[$col]];
                [$im[$col], $im[$best]] = [$im[$best], $im[$col]];
                [$br[$col], $br[$best]] = [$br[$best], $br[$col]];
                [$bi[$col], $bi[$best]] = [$bi[$best], $bi[$col]];
            }
            $pr = $re[$col][$col];
            $pi = $im[$col][$col];
            $den = $pr * $pr + $pi * $pi;
            for ($r = $col + 1; $r < $n; $r++) {
                $fr = ($re[$r][$col] * $pr + $im[$r][$col] * $pi) / $den;
                $fi = ($im[$r][$col] * $pr - $re[$r][$col] * $pi) / $den;
                if ($fr == 0 && $fi == 0) {
                    continue;
                }
                for ($c = $col; $c < $n; $c++) {
                    $re[$r][$c] -= $fr * $re[$col][$c] - $fi * $im[$col][$c];
                    $im[$r][$c] -= $fr * $im[$col][$c] + $fi * $re[$col][$c];
                }
                $br[$r] -= $fr * $br[$col] - $fi * $bi[$col];
                $bi[$r] -= $fr * $bi[$col] + $fi * $br[$col];
            }
        }
        $xr = array_fill(0, $n, 0.0);
        $xi = array_fill(0, $n, 0.0);
        for ($r = $n - 1; $r >= 0; $r--) {
            $sr = $br[$r];
            $si = $bi[$r];
            for ($c = $r + 1; $c < $n; $c++) {
                $sr -= $re[$r][$c] * $xr[$c] - $im[$r][$c] * $xi[$c];
                $si -= $re[$r][$c] * $xi[$c] + $im[$r][$c] * $xr[$c];
            }
            $pr = $re[$r][$r];
            $pi = $im[$r][$r];
            $den = $pr * $pr + $pi * $pi;
            $xr[$r] = ($sr * $pr + $si * $pi) / $den;
            $xi[$r] = ($si * $pr - $sr * $pi) / $den;
        }
        return [$xr, $xi];
    }

    /**
     * Phasor of a value: rectangular and polar (peak magnitude, angle in degrees).
     *
     * @param float $re real part
     * @param float $im imaginary part
     * @return array re, im, mag, deg
     */
    private static function phasor(float $re, float $im): array {
        $mag = hypot($re, $im);
        return [
            're' => self::sig9($re), 'im' => self::sig9($im), 'mag' => self::sig9($mag),
            'deg' => $mag < 1e-15 ? 0.0 : self::round9(atan2($im, $re) * 180 / M_PI),
        ];
    }

    /**
     * Assemble and solve the AC system.
     *
     * @param array $circuit validated circuit
     * @param array $setup result of dc_simulator::prepare()
     * @param float $freq frequency in hertz
     * @param array|null $bias operating point from dc_simulator::bias_point(), or null without semiconductors
     * @return array|null netre, netim and cur (branch phasors by part id) or null if singular
     */
    private static function solve_at(array $circuit, array $setup, float $freq, ?array $bias = null): ?array {
        $pinnet = $setup['pinnet'];
        $netcount = $setup['netcount'];
        $w = 2 * M_PI * $freq;
        $rows = [];
        $next = $netcount;
        foreach ($circuit['nodes'] as $node) {
            if (isset(self::BRANCH_PINS[$node['type']])) {
                $rows[] = ['node' => $node, 'row' => $next];
                $next += part_models::is_transformer($node) ? 2 : 1;
            }
        }
        $size = $next;
        $are = array_fill(0, $size, array_fill(0, $size, 0.0));
        $aim = $are;
        $br = array_fill(0, $size, 0.0);
        $bi = $br;
        $net = static function (array $node, string $pin) use ($pinnet): int {
            return $pinnet[$node['id'] . ':' . $pin];
        };
        $admit = static function (int $na, int $nb, float $g, float $b) use (&$are, &$aim): void {
            foreach ([[$na, $na, 1], [$nb, $nb, 1], [$na, $nb, -1], [$nb, $na, -1]] as [$r, $c, $sign]) {
                if ($r > 0 && $c > 0) {
                    $are[$r - 1][$c - 1] += $sign * $g;
                    $aim[$r - 1][$c - 1] += $sign * $b;
                }
            }
        };
        $couple = static function (int $na, int $nb, int $col) use (&$are): void {
            if ($na > 0) {
                $are[$na - 1][$col] += 1;
            }
            if ($nb > 0) {
                $are[$nb - 1][$col] -= 1;
            }
        };
        $voltagerow = static function (int $row, int $na, int $nb, float $sign) use (&$are): void {
            if ($na > 0) {
                $are[$row][$na - 1] += $sign;
            }
            if ($nb > 0) {
                $are[$row][$nb - 1] -= $sign;
            }
        };
        for ($i = 0; $i < $netcount; $i++) {
            $are[$i][$i] += self::GMIN;
        }
        foreach ($circuit['nodes'] as $node) {
            if ($node['type'] === 'VCCS') {
                dependent_sources::stamp($are, $pinnet, $node);
            }
        }
        foreach ($circuit['nodes'] as $node) {
            $p = dc_simulator::props($node);
            switch ($node['type']) {
                case 'RESISTOR':
                case 'LAMP':
                    $admit($net($node, 'a'), $net($node, 'b'), 1.0 / $p['resistance'], 0.0);
                    break;
                case 'POTENTIOMETER':
                    $admit($net($node, 'a'), $net($node, 'w'), 1.0 / max($p['resistance'] * $p['position'], 0.001), 0.0);
                    $admit($net($node, 'w'), $net($node, 'b'), 1.0 / max($p['resistance'] * (1 - $p['position']), 0.001), 0.0);
                    break;
                case 'CAPACITOR':
                    $admit($net($node, 'a'), $net($node, 'b'), 0.0, $w * $p['capacitance']);
                    break;
                case 'SWITCH':
                case 'SWITCH_TIMED':
                    if ($p['closed'] === 1) {
                        $admit($net($node, 'a'), $net($node, 'b'), self::G_CLOSED, 0.0);
                    }
                    break;
                case 'SWITCH_SPDT':
                    $admit($net($node, 'c'), $net($node, $p['pos'] === 0 ? 'a' : 'b'), self::G_CLOSED, 0.0);
                    break;
                case 'VOLTMETER':
                    $admit($net($node, 'p'), $net($node, 'n'), instruments::meter_current(1.0, (float) $p['rv']), 0.0);
                    break;
                case 'FUSE':
                    $admit($net($node, 'a'), $net($node, 'b'), self::G_CLOSED, 0.0);
                    break;
                default:
                    if ($bias !== null && isset($bias['small'][$node['id']])) {
                        foreach ($bias['small'][$node['id']] as $srow) {
                            $rownet = $net($node, $srow['pin']);
                            if ($rownet <= 0) {
                                continue;
                            }
                            foreach ($srow['terms'] as $t) {
                                $np = $net($node, $t['p']);
                                $nn = $net($node, $t['n']);
                                if ($np > 0) {
                                    $are[$rownet - 1][$np - 1] += $t['g'];
                                }
                                if ($nn > 0) {
                                    $are[$rownet - 1][$nn - 1] -= $t['g'];
                                }
                            }
                        }
                    }
                    break;
            }
        }
        foreach ($rows as $entry) {
            $node = $entry['node'];
            $row = $entry['row'];
            $p = dc_simulator::props($node);
            if (part_models::is_transformer($node)) {
                $windings = part_models::winding_pins($node);
                [$p1, $p2, $s1, $s2] = array_map(static fn(string $pin): int => $net($node, $pin), $windings);
                $p = part_models::winding_props($node);
                $r2 = $row + 1;
                $couple($p1, $p2, $row);
                $couple($s1, $s2, $r2);
                if ($p['ideal'] === 1) {
                    $voltagerow($row, $p1, $p2, 1.0);
                    $voltagerow($row, $s1, $s2, -$p['ratio']);
                    $are[$r2][$row] += $p['ratio'];
                    $are[$r2][$r2] += 1;
                } else {
                    $l1 = $p['l1'];
                    $l2 = $p['l1'] / ($p['ratio'] * $p['ratio']);
                    $m = $p['k'] * sqrt($l1 * $l2);
                    $voltagerow($row, $p1, $p2, 1.0);
                    $aim[$row][$row] -= $w * $l1;
                    $aim[$row][$r2] -= $w * $m;
                    $voltagerow($r2, $s1, $s2, 1.0);
                    $aim[$r2][$row] -= $w * $m;
                    $aim[$r2][$r2] -= $w * $l2;
                }
                continue;
            }
            if ($node['type'] === 'OPAMP') {
                // V(out) - G (V(inp) - V(inn)) = 0 with G = A / (1 + j w / wp): the single-pole open-loop gain.
                $pole = opamp_model::pole($p);
                $x = $pole > 0 ? $w / $pole : 0.0;
                $gr = opamp_model::gain($p) / (1 + $x * $x);
                $gi = -opamp_model::gain($p) * $x / (1 + $x * $x);
                $out = $net($node, 'out');
                $couple($out, 0, $row);
                $voltagerow($row, $out, 0, 1.0);
                foreach ([[$net($node, 'inp'), 1], [$net($node, 'inn'), -1]] as [$n, $sign]) {
                    if ($n > 0) {
                        $are[$row][$n - 1] -= $sign * $gr;
                        $aim[$row][$n - 1] -= $sign * $gi;
                    }
                }
                continue;
            }
            if ($node['type'] === 'REGULATOR') {
                // Small signal: regulating holds out against gnd, dropout holds out against in, otherwise no signal current.
                $out = $net($node, 'out');
                $couple($net($node, 'in'), $out, $row);
                $state = $bias['regs'][$node['id']] ?? regulator_model::ON;
                if ($state === regulator_model::ON) {
                    $voltagerow($row, $out, $net($node, 'gnd'), 1.0);
                } else if ($state === regulator_model::DROPOUT) {
                    $voltagerow($row, $out, $net($node, 'in'), 1.0);
                } else {
                    $are[$row][$row] = 1.0;
                }
                continue;
            }
            [$pinp, $pinn] = self::BRANCH_PINS[$node['type']];
            $np = $net($node, $pinp);
            $nn = $net($node, $pinn);
            $couple($np, $nn, $row);
            $voltagerow($row, $np, $nn, 1.0);
            dependent_sources::stamp($are, $pinnet, $node, $row);
            if ($node['type'] === 'AMMETER') {
                $are[$row][$row] -= $p['ri'];
            } else if ($node['type'] === 'BATTERY') {
                // Small signal: the EMF is constant, only the internal resistance remains.
                $are[$row][$row] -= $p['rint'];
            } else if ($node['type'] === 'INDUCTOR') {
                $aim[$row][$row] -= $w * $p['inductance'];
            } else if ($node['type'] === 'WAVE_SOURCE') {
                $ph = $p['phase'] * M_PI / 180;
                $br[$row] = $p['amplitude'] * cos($ph);
                $bi[$row] = $p['amplitude'] * sin($ph);
            }
        }
        $sol = self::solve_complex($are, $aim, $br, $bi);
        if ($sol === null) {
            return null;
        }
        $cur = [];
        foreach ($rows as $entry) {
            $row = $entry['row'];
            $cur[$entry['node']['id']] = [[$sol[0][$row], $sol[1][$row]]];
            if (part_models::is_transformer($entry['node'])) {
                $cur[$entry['node']['id']][] = [$sol[0][$row + 1], $sol[1][$row + 1]];
            }
        }
        return ['netre' => array_slice($sol[0], 0, $netcount), 'netim' => array_slice($sol[1], 0, $netcount), 'cur' => $cur];
    }

    /**
     * Complex division.
     *
     * @param float[] $a [re, im]
     * @param float[] $b [re, im]
     * @return float[]
     */
    private static function cdiv(array $a, array $b): array {
        $den = $b[0] * $b[0] + $b[1] * $b[1];
        return [($a[0] * $b[0] + $a[1] * $b[1]) / $den, ($a[1] * $b[0] - $a[0] * $b[1]) / $den];
    }

    /**
     * Measurements of every part at one frequency from a solution.
     *
     * @param array $circuit validated circuit
     * @param array $setup result of prepare()
     * @param float $freq frequency in hertz
     * @param array $sol result of solve_at()
     * @return array voltages, currents, impedances, powers, pinvoltages
     */
    private static function read_all(array $circuit, array $setup, float $freq, array $sol): array {
        $w = 2 * M_PI * $freq;
        $vnet = static function (int $net) use ($sol): array {
            return $net === 0 ? [0.0, 0.0] : [$sol['netre'][$net - 1], $sol['netim'][$net - 1]];
        };
        $out = ['voltages' => [], 'currents' => [], 'impedances' => [], 'powers' => [], 'pinvoltages' => []];
        foreach ($setup['pinnet'] as $key => $net) {
            $v = $vnet($net);
            $out['pinvoltages'][$key] = self::phasor($v[0], $v[1]);
        }
        foreach ($circuit['nodes'] as $node) {
            $p = dc_simulator::props($node);
            $id = $node['id'];
            $vof = function (string $pa, string $pb) use ($setup, $id, $vnet): array {
                $a = $vnet($setup['pinnet'][$id . ':' . $pa]);
                $b = $vnet($setup['pinnet'][$id . ':' . $pb]);
                return [$a[0] - $b[0], $a[1] - $b[1]];
            };
            $branch = $sol['cur'][$id] ?? null;
            switch ($node['type']) {
                case 'VCVS':
                case 'VCCS':
                case 'CCCS':
                    $v = $vof('p', 'n');
                    $control = $vof('cp', 'cn');
                    $own = $branch[0] ?? [0.0, 0.0];
                    $i = [
                        dependent_sources::current($node, $control[0], $own[0]),
                        dependent_sources::current($node, $control[1], $own[1]),
                    ];
                    break;
                case 'RESISTOR':
                case 'LAMP':
                    $v = $vof('a', 'b');
                    $i = [$v[0] / $p['resistance'], $v[1] / $p['resistance']];
                    break;
                case 'POTENTIOMETER':
                    $v = $vof('a', 'b');
                    $vaw = $vof('a', 'w');
                    $rg = max($p['resistance'] * $p['position'], 0.001);
                    $i = [$vaw[0] / $rg, $vaw[1] / $rg];
                    break;
                case 'CAPACITOR':
                    $v = $vof('a', 'b');
                    $wc = $w * $p['capacitance'];
                    $i = [-$wc * $v[1], $wc * $v[0]];
                    break;
                case 'INDUCTOR':
                    $v = $vof('a', 'b');
                    $i = $branch[0];
                    break;
                case 'VOLTAGE_SOURCE':
                case 'WAVE_SOURCE':
                case 'BATTERY':
                    $v = $vof('p', 'n');
                    $i = [-$branch[0][0], -$branch[0][1]];
                    break;
                case 'AMMETER':
                    $v = $vof('p', 'n');
                    $i = $branch[0];
                    break;
                case 'VOLTMETER':
                    $v = $vof('p', 'n');
                    $rv = (float) $p['rv'];
                    $i = [instruments::meter_current($v[0], $rv), instruments::meter_current($v[1], $rv)];
                    break;
                case 'WATTMETER':
                    $v = $vof('vp', 'vn');
                    $i = $branch[0];
                    break;
                case 'SWITCH':
                case 'SWITCH_TIMED':
                case 'FUSE':
                    $v = $vof('a', 'b');
                    $on = $node['type'] === 'FUSE' || $p['closed'] === 1;
                    $i = $on ? [$v[0] * self::G_CLOSED, $v[1] * self::G_CLOSED] : [0.0, 0.0];
                    break;
                case 'OPAMP':
                    $vo = $vnet($setup['pinnet'][$id . ':out']);
                    $out['voltages'][$id] = self::phasor($vo[0], $vo[1]);
                    $out['currents'][$id] = self::phasor(-$branch[0][0], -$branch[0][1]);
                    // Output power the op-amp delivers into the circuit: S = V I* / 2.
                    $out['powers'][$id] = self::power_of([
                        ($vo[0] * -$branch[0][0] + $vo[1] * -$branch[0][1]) / 2,
                        ($vo[1] * -$branch[0][0] - $vo[0] * -$branch[0][1]) / 2,
                    ]);
                    continue 2;
                case 'REGULATOR':
                    $v = $vof('out', 'gnd');
                    $i = $branch[0];
                    break;
                case 'TRANSFORMER':
                case 'AUTOTRANSFORMER':
                    [$p1, $p2, $s1, $s2] = part_models::winding_pins($node);
                    $v = $vof($p1, $p2);
                    $i = $branch[0];
                    $vs = $vof($s1, $s2);
                    $out['voltages'][$id . ':s'] = self::phasor($vs[0], $vs[1]);
                    $out['currents'][$id . ':s'] = self::phasor($branch[1][0], $branch[1][1]);
                    break;
                default:
                    continue 2;
            }
            $out['voltages'][$id] = self::phasor($v[0], $v[1]);
            $out['currents'][$id] = self::phasor($i[0], $i[1]);
            $passive = ['RESISTOR', 'LAMP', 'CAPACITOR', 'INDUCTOR', 'POTENTIOMETER', 'SWITCH', 'FUSE'];
            if (in_array($node['type'], $passive, true) && hypot($i[0], $i[1]) > 1e-15) {
                $z = self::cdiv($v, $i);
                $out['impedances'][$id] = [
                    're' => self::sig9($z[0]), 'im' => self::sig9($z[1]), 'mag' => self::sig9(hypot($z[0], $z[1])),
                    'deg' => self::round9(atan2($z[1], $z[0]) * 180 / M_PI),
                ];
            }
            $sre = ($v[0] * $i[0] + $v[1] * $i[1]) / 2;
            $sim = ($v[1] * $i[0] - $v[0] * $i[1]) / 2;
            $apparent = hypot($sre, $sim);
            $out['powers'][$id] = [
                'p' => self::sig9($sre), 'q' => self::sig9($sim), 's' => self::sig9($apparent),
                'pf' => $apparent < 1e-15 ? 1.0 : self::round9($sre / $apparent),
            ];
        }
        return $out;
    }

    /**
     * DC operating point of the semiconductors and op-amps of a circuit, null when it has none.
     *
     * @param array $circuit validated, expanded circuit
     * @return array|null status, small and saturated
     */
    private static function operating_point(array $circuit): ?array {
        foreach ($circuit['nodes'] as $node) {
            if (in_array($node['type'], self::BIASED, true)) {
                return dc_simulator::bias_point($circuit);
            }
        }
        return null;
    }

    /**
     * Error code for parts an AC analysis cannot handle (nonlinear parts, non-sine sources), or null.
     *
     * @param array $circuit validated circuit
     * @return string|null
     */
    private static function unsupported(array $circuit): ?string {
        $error = null;
        foreach ($circuit['nodes'] as $node) {
            if (in_array($node['type'], self::NONLINEAR, true)) {
                $error = 'nonlinear_ac';
            } else if ($node['type'] === 'WAVE_SOURCE' && dc_simulator::props($node)['shape'] != 0) {
                $error = 'ac_shape';
            }
        }
        return $error;
    }

    /**
     * Reading of an LCR meter: every source of the circuit is switched off, a test voltage of the meter frequency is applied
     * to its pins and the impedance seen there is reported as a series resistance and a capacitance or inductance.
     *
     * @param array $input circuit (electrolab-v1)
     * @param string $id LCR meter node id
     * @return array status, frequency, r, x, mag, deg, capacitance, inductance; status ok, open or an analysis error
     */
    public static function lcr_reading(array $input, string $id): array {
        $error = dc_simulator::validate($input);
        $meter = null;
        foreach ($error === null ? $input['nodes'] : [] as $node) {
            if (($node['id'] ?? null) === $id && $node['type'] === 'LCR_METER') {
                $meter = $node;
            }
        }
        if ($meter === null) {
            return ['status' => 'invalid', 'error' => $error ?? 'bad_ac'];
        }
        $f = (float) dc_simulator::props($meter)['f'];
        $off = [
            'VOLTAGE_SOURCE' => ['voltage' => 0], 'CURRENT_SOURCE' => ['current' => 0], 'BATTERY' => ['emf' => 0],
            'WAVE_SOURCE' => ['amplitude' => 0, 'offset' => 0, 'shape' => 0],
        ];
        $circuit = dc_simulator::expand_circuit($input);
        foreach ($circuit['nodes'] as $k => $node) {
            if (isset($off[$node['type']])) {
                $circuit['nodes'][$k]['props'] = array_merge($node['props'] ?? [], $off[$node['type']]);
            }
        }
        $test = $id . '.test';
        $circuit['nodes'][] = ['id' => $test, 'type' => 'WAVE_SOURCE', 'props' => [
            'shape' => 0, 'amplitude' => 1, 'offset' => 0, 'frequency' => $f, 'phase' => 0,
        ]];
        $circuit['wires'][] = ['id' => $test . '.p', 'from' => $test . ':p', 'to' => $id . ':p'];
        $circuit['wires'][] = ['id' => $test . '.n', 'from' => $test . ':n', 'to' => $id . ':n'];
        $unsupported = self::unsupported($circuit);
        if ($unsupported !== null) {
            return ['status' => 'invalid', 'error' => $unsupported];
        }
        $setup = dc_simulator::prepare($circuit, false);
        if ($setup === null) {
            return ['status' => 'no_ground'];
        }
        $bias = self::operating_point($circuit);
        if ($bias !== null && $bias['status'] !== 'ok') {
            return ['status' => $bias['status']];
        }
        $sol = self::solve_at($circuit, $setup, $f, $bias);
        if ($sol === null) {
            return ['status' => 'short_circuit'];
        }
        // The raw branch current: the rounded readings would be too coarse for a few picofarads. The test voltage is 1 V.
        $i = [-$sol['cur'][$test][0][0], -$sol['cur'][$test][0][1]];
        if (hypot($i[0], $i[1]) < 1e-10) {
            return ['status' => 'open'];
        }
        [$r, $x] = self::cdiv([1.0, 0.0], $i);
        $mag = hypot($r, $x);
        $reactive = abs($x) > 1e-6 * $mag;
        $w = 2 * M_PI * $f;
        return [
            'status' => 'ok', 'frequency' => $f, 'r' => abs($r) > 1e-6 * $mag ? self::sig9($r) : 0.0,
            'x' => $reactive ? self::sig9($x) : 0.0, 'mag' => self::sig9($mag), 'deg' => self::round9(atan2($x, $r) * 180 / M_PI),
            'capacitance' => $reactive && $x < 0 ? self::sig9(-1 / ($w * $x)) : null,
            'inductance' => $reactive && $x > 0 ? self::sig9($x / $w) : null,
        ];
    }

    /**
     * Analyse a circuit at one frequency.
     *
     * @param array $circuit circuit (electrolab-v1)
     * @param array $opts frequency
     * @return array status, frequency, voltages, currents, impedances, powers, pinvoltages (and error)
     */
    public static function analyze(array $circuit, array $opts): array {
        $empty = static function (string $status) use ($opts): array {
            return [
                'status' => $status, 'frequency' => $opts['frequency'] ?? 0, 'voltages' => [], 'currents' => [],
                'impedances' => [], 'powers' => [], 'pinvoltages' => [],
            ];
        };
        $error = dc_simulator::validate($circuit) ?? self::validate_options($opts) ?? self::unsupported($circuit);
        if ($error !== null) {
            return ['error' => $error] + $empty('invalid');
        }
        $circuit = dc_simulator::expand_circuit($circuit);
        $setup = dc_simulator::prepare($circuit, false);
        if ($setup === null) {
            return $empty('no_ground');
        }
        $bias = self::operating_point($circuit);
        if ($bias !== null && $bias['status'] !== 'ok') {
            return $empty($bias['status']);
        }
        $sol = self::solve_at($circuit, $setup, (float) $opts['frequency'], $bias);
        if ($sol === null) {
            return $empty('short_circuit');
        }
        $res = ['status' => 'ok'] + self::read_all($circuit, $setup, (float) $opts['frequency'], $sol) + $empty('ok');
        if ($bias !== null && $bias['saturated']) {
            $res['saturated'] = $bias['saturated'];
        }
        if (!empty($circuit['meta']['three'])) {
            self::add_three_phase($circuit['meta']['three'], $res);
        }
        return $res;
    }

    /**
     * Power quantities from a complex power.
     *
     * @param float[] $s active and reactive power
     * @return array p, q, s, pf
     */
    private static function power_of(array $s): array {
        $apparent = hypot($s[0], $s[1]);
        // Solver noise (a billionth of the apparent power) is dropped so that balanced systems show exactly zero reactive power.
        $clean = static fn(float $x): float => abs($x) < 1e-9 * $apparent ? 0.0 : $x;
        return [
            'p' => self::sig9($clean($s[0])), 'q' => self::sig9($clean($s[1])), 's' => self::sig9($apparent),
            'pf' => $apparent < 1e-15 ? 1.0 : self::round9($s[0] / $apparent),
        ];
    }

    /**
     * Add the line and phase quantities of the three-phase parts to the result tables. Keys are ID:a (phase voltage, line
     * current, phase power), ID:ab (line voltage), ID:pa (phase current) and ID:n (neutral current) or ID:total.
     *
     * @param array $parts descriptions of the expanded parts (id, kind, delta, tags, map)
     * @param array $res result of the analysis, extended in place
     */
    private static function add_three_phase(array $parts, array &$res): void {
        $cplx = static fn(array $ph): array => [$ph['re'], $ph['im']];
        $sub = static fn(array $x, array $y): array => [$x[0] - $y[0], $x[1] - $y[1]];
        $add = static fn(array $x, array $y): array => [$x[0] + $y[0], $x[1] + $y[1]];
        $names = ['a', 'b', 'c'];
        $sides = [['a', 'b'], ['b', 'c'], ['c', 'a']];
        foreach ($parts as $part) {
            $id = $part['id'];
            $source = $part['kind'] === 'source';
            $delta = $part['delta'];
            $map = $part['map'];
            $pin = static fn(string $line): array => $cplx($res['pinvoltages'][$map[$line]]);
            $phasev = [];
            $phasei = [];
            $phases = [];
            foreach ($part['tags'] as $k => $tag) {
                if ($source) {
                    $phasev[] = $delta ? $sub($pin($names[$k]), $pin($names[($k + 1) % 3])) : $sub($pin($names[$k]), $pin('n'));
                    $phasei[] = $cplx($res['currents'][$id . '_' . $tag]);
                    $phases[] = [$res['powers'][$id . '_' . $tag]['p'], $res['powers'][$id . '_' . $tag]['q']];
                } else {
                    $elems = [];
                    foreach (['r', 'l', 'c'] as $t) {
                        if (isset($res['currents'][$id . '_' . $t . $tag])) {
                            $elems[] = $id . '_' . $t . $tag;
                        }
                    }
                    $phasev[] = $delta ? $sub($pin($names[$k]), $pin($names[($k + 1) % 3])) : $sub($pin($names[$k]), $pin('n'));
                    $phasei[] = $cplx($res['currents'][$elems[0]]);
                    $sum = [0.0, 0.0];
                    foreach ($elems as $eid) {
                        $sum = [$sum[0] + $res['powers'][$eid]['p'], $sum[1] + $res['powers'][$eid]['q']];
                    }
                    $phases[] = $sum;
                }
            }
            $linei = [];
            foreach ($names as $k => $nm) {
                $linei[] = $delta ? $sub($phasei[$k], $phasei[($k + 2) % 3]) : $phasei[$k];
            }
            foreach ($names as $k => $nm) {
                $linev = $sub($pin($sides[$k][0]), $pin($sides[$k][1]));
                $res['voltages'][$id . ':' . $nm] = self::phasor($phasev[$k][0], $phasev[$k][1]);
                $res['currents'][$id . ':' . $nm] = self::phasor($linei[$k][0], $linei[$k][1]);
                $res['currents'][$id . ':p' . $nm] = self::phasor($phasei[$k][0], $phasei[$k][1]);
                $res['voltages'][$id . ':' . $sides[$k][0] . $sides[$k][1]] = self::phasor($linev[0], $linev[1]);
                $res['powers'][$id . ':' . $nm] = self::power_of($phases[$k]);
            }
            $neutral = [0.0, 0.0];
            $total = [0.0, 0.0];
            $biggest = 0.0;
            foreach ($linei as $k => $x) {
                $neutral = $add($neutral, $x);
                $total = $add($total, $phases[$k]);
                $biggest = max($biggest, hypot($x[0], $x[1]));
            }
            $res['currents'][$id . ':n'] = hypot($neutral[0], $neutral[1]) < 1e-7 * $biggest
                ? self::phasor(0.0, 0.0) : self::phasor($neutral[0], $neutral[1]);
            $res['powers'][$id . ':total'] = self::power_of($total);
        }
    }

    /**
     * Phasor of a signal specification (v:ID, i:ID, n:ID:PIN, v:ID:s for a transformer secondary).
     *
     * @param array $res result of analyze()
     * @param string $spec signal
     * @return array|null phasor
     */
    public static function phasor_of(array $res, string $spec): ?array {
        $parts = explode(':', $spec);
        $kind = $parts[0];
        $id = $parts[1] ?? '';
        $pin = $parts[2] ?? '';
        if ($kind === 'n') {
            return $res['pinvoltages'][$id . ':' . $pin] ?? null;
        }
        $key = $pin !== '' ? $id . ':' . $pin : $id;
        $table = $kind === 'v' ? $res['voltages'] : ($kind === 'i' ? $res['currents'] : []);
        return $table[$key] ?? null;
    }

    /**
     * Frequencies of a logarithmic sweep.
     *
     * @param float $fstart first frequency
     * @param float $fstop last frequency
     * @param int $perdecade points per decade
     * @return float[]
     */
    public static function sweep_frequencies(float $fstart, float $fstop, int $perdecade): array {
        $n = (int) round(log10($fstop / $fstart) * $perdecade);
        $out = [];
        for ($k = 0; $k <= $n; $k++) {
            $out[] = self::sig9($fstart * pow(10, $k / $perdecade));
        }
        $out[count($out) - 1] = $fstop;
        return $out;
    }

    /**
     * Crossings of a level by a gain curve, interpolated linearly in log frequency and in gain.
     *
     * @param float[] $f frequencies
     * @param float[] $g gain values
     * @param float $level threshold
     * @return float[]
     */
    private static function level_crossings(array $f, array $g, float $level): array {
        $out = [];
        for ($k = 1; $k < count($g); $k++) {
            if (($g[$k - 1] - $level) * ($g[$k] - $level) < 0 || ($g[$k] == $level && $g[$k - 1] != $level)) {
                $x = ($level - $g[$k - 1]) / ($g[$k] - $g[$k - 1]);
                $out[] = $f[$k - 1] * pow($f[$k] / $f[$k - 1], $x);
            }
        }
        return $out;
    }

    /**
     * Frequency sweep: gain and phase of an output signal relative to a reference (default: the first AC source).
     *
     * @param array $circuit circuit
     * @param array $opts fstart, fstop, perDecade, out, ref
     * @return array status, f, gain, db, phase, cutoffs, peak, bandwidth, q
     */
    public static function sweep(array $circuit, array $opts): array {
        $base = [
            'status' => 'invalid', 'f' => [], 'gain' => [], 'db' => [], 'phase' => [], 'cutoffs' => [], 'peak' => null,
            'bandwidth' => null, 'q' => null,
        ];
        $opts['type'] = 'sweep';
        $error = dc_simulator::validate($circuit) ?? self::validate_options($opts) ?? self::unsupported($circuit);
        if ($error !== null) {
            return ['error' => $error] + $base;
        }
        $circuit = dc_simulator::expand_circuit($circuit);
        $setup = dc_simulator::prepare($circuit, false);
        if ($setup === null) {
            return ['status' => 'no_ground'] + $base;
        }
        $source = null;
        foreach ($circuit['nodes'] as $node) {
            if ($node['type'] === 'WAVE_SOURCE') {
                $source = $source ?? $node;
            }
        }
        $ref = $opts['ref'] ?? ($source ? 'v:' . $source['id'] : null);
        if (!$ref) {
            return ['error' => 'no_source'] + $base;
        }
        $bias = self::operating_point($circuit);
        if ($bias !== null && $bias['status'] !== 'ok') {
            return ['status' => $bias['status']] + $base;
        }
        $freqs = self::sweep_frequencies((float) $opts['fstart'], (float) $opts['fstop'], (int) ($opts['perDecade'] ?? 20));
        $out = ['status' => 'ok', 'f' => $freqs] + $base;
        if ($bias !== null && $bias['saturated']) {
            $out['saturated'] = $bias['saturated'];
        }
        $lastphase = 0.0;
        foreach ($freqs as $freq) {
            $sol = self::solve_at($circuit, $setup, $freq, $bias);
            if ($sol === null) {
                return ['status' => 'short_circuit', 'f' => $freqs] + $base;
            }
            $res = self::read_all($circuit, $setup, $freq, $sol);
            if (!empty($circuit['meta']['three'])) {
                self::add_three_phase($circuit['meta']['three'], $res);
            }
            $num = self::phasor_of($res, $opts['out']);
            $den = self::phasor_of($res, $ref);
            if ($num === null || $den === null || $den['mag'] < 1e-15) {
                return ['error' => 'bad_signal'] + $base;
            }
            $q = self::cdiv([$num['re'], $num['im']], [$den['re'], $den['im']]);
            $mag = hypot($q[0], $q[1]);
            $deg = atan2($q[1], $q[0]) * 180 / M_PI;
            while ($deg - $lastphase > 180) {
                $deg -= 360;
            }
            while ($deg - $lastphase < -180) {
                $deg += 360;
            }
            $lastphase = $deg;
            $out['gain'][] = self::sig9($mag);
            $out['db'][] = $mag > 0 ? self::round9(20 * log10($mag)) : -400.0;
            $out['phase'][] = self::round9($deg);
        }
        $top = max($out['gain']);
        $peakat = (int) array_search($top, $out['gain'], true);
        $out['peak'] = ['f' => $freqs[$peakat], 'gain' => self::sig9($top), 'db' => self::round9(20 * log10($top))];
        $out['cutoffs'] = array_map([self::class, 'sig9'], self::level_crossings($freqs, $out['gain'], $top * M_SQRT1_2));
        $count = count($out['cutoffs']);
        if ($count >= 2 && $peakat > 0 && $peakat < count($freqs) - 1) {
            $width = $out['cutoffs'][$count - 1] - $out['cutoffs'][0];
            $out['bandwidth'] = self::sig9($width);
            $out['q'] = self::sig9($freqs[$peakat] / $width);
        }
        return $out;
    }

    /**
     * Value of a sweep measurement.
     *
     * @param array $sweep result of sweep()
     * @param string $what gain, db, phase (at a frequency), f3db, f3dbhigh, fpeak, bandwidth, q
     * @param float $at frequency for gain, db and phase
     * @return float|null
     */
    public static function sweep_measure(array $sweep, string $what, float $at = 0.0): ?float {
        if ($sweep['status'] !== 'ok') {
            return null;
        }
        $pick = static function (array $series) use ($sweep, $at): float {
            $f = $sweep['f'];
            $last = count($f) - 1;
            if ($at <= $f[0]) {
                return $series[0];
            }
            if ($at >= $f[$last]) {
                return $series[$last];
            }
            $k = 1;
            while ($f[$k] < $at) {
                $k++;
            }
            $x = log($at / $f[$k - 1]) / log($f[$k] / $f[$k - 1]);
            return $series[$k - 1] + ($series[$k] - $series[$k - 1]) * $x;
        };
        switch ($what) {
            case 'gain':
                return $pick($sweep['gain']);
            case 'db':
                return $pick($sweep['db']);
            case 'phase':
                return $pick($sweep['phase']);
            case 'f3db':
                return $sweep['cutoffs'] ? $sweep['cutoffs'][0] : null;
            case 'f3dbhigh':
                return $sweep['cutoffs'] ? $sweep['cutoffs'][count($sweep['cutoffs']) - 1] : null;
            case 'fpeak':
                return $sweep['peak']['f'];
            case 'bandwidth':
                return $sweep['bandwidth'];
            case 'q':
                return $sweep['q'];
            default:
                return null;
        }
    }

    /**
     * Run one AC golden test case.
     *
     * @param array $case golden test case
     * @return array result (or valid and error)
     */
    public static function run_case(array $case): array {
        if (($case['run']['type'] ?? '') === 'lcr') {
            return self::lcr_reading($case['circuit'], (string) $case['run']['id']);
        }
        $error = dc_simulator::validate($case['circuit']) ?? self::validate_options($case['run']);
        if ($error !== null) {
            return ['valid' => false, 'error' => $error];
        }
        if (($case['run']['type'] ?? '') === 'validate') {
            return ['valid' => true];
        }
        if (($case['run']['type'] ?? '') === 'sweep') {
            $sw = self::sweep($case['circuit'], $case['run']);
            $out = [
                'status' => $sw['status'], 'points' => count($sw['f']), 'cutoffs' => $sw['cutoffs'], 'peak' => $sw['peak'],
                'bandwidth' => $sw['bandwidth'], 'q' => $sw['q'], 'samples' => [],
            ];
            foreach ($case['run']['at'] ?? [] as $at) {
                $out['samples'][] = [
                    'f' => $at, 'gain' => self::sweep_measure($sw, 'gain', (float) $at),
                    'phase' => self::sweep_measure($sw, 'phase', (float) $at),
                ];
            }
            return $out;
        }
        $res = self::analyze($case['circuit'], $case['run']);
        return [
            'status' => $res['status'], 'voltages' => $res['voltages'], 'currents' => $res['currents'],
            'impedances' => $res['impedances'], 'powers' => $res['powers'],
        ];
    }
}
