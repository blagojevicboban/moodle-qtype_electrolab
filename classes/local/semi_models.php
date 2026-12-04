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
 * ElectroLab semiconductor device models (mirror of filter_electrolab/engine/semi, keep both in step).
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_electrolab\local;

/**
 * Pure functions of the junction voltages of diodes, bipolar and field-effect transistors.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class semi_models {
    /** @var float Boltzmann constant over the electron charge in V/K. */
    private const K_OVER_Q = 8.617333262e-5;
    /** @var float Nominal temperature (27 C) in kelvin. */
    private const T_NOM = 300.15;
    /** @var float Band gap in eV. */
    private const EG = 1.11;
    /** @var float Saturation current temperature exponent. */
    private const XTI = 3;
    /** @var float exp() is continued linearly above this argument. */
    private const EXP_LIMIT = 40;
    /** @var float Emission coefficient of the Zener breakdown knee. */
    private const ZENER_N = 2;

    /** @var array<string, string[]> Transistors with two junction voltages: control, output and common pin. */
    public const TWO_JUNCTION_PINS = [
        'NPN' => ['b', 'c', 'e'], 'PNP' => ['b', 'c', 'e'], 'NJFET' => ['g', 'd', 's'], 'PJFET' => ['g', 'd', 's'],
    ];

    /** @var array<string, string[]> Pins of every semiconductor type. */
    public const PINS = [
        'DIODE' => ['a', 'k'],
        'SCHOTTKY' => ['a', 'k'],
        'ZENER' => ['a', 'k'],
        'NPN' => ['b', 'c', 'e'],
        'PNP' => ['b', 'c', 'e'],
        'NMOS' => ['g', 'd', 's'],
        'PMOS' => ['g', 'd', 's'],
        'NJFET' => ['g', 'd', 's'],
        'PJFET' => ['g', 'd', 's'],
        'PHOTODIODE' => ['a', 'k'],
    ];

    /** @var array<string, array<string, float|int>> Default properties. */
    public const DEFAULTS = [
        'DIODE' => ['is' => 2.52e-9, 'n' => 1.752, 'temp' => 27, 'maxCurrent' => 0.2],
        'SCHOTTKY' => ['is' => 1e-7, 'n' => 1.05, 'temp' => 27, 'maxCurrent' => 1],
        'ZENER' => ['is' => 2.52e-9, 'n' => 1.752, 'temp' => 27, 'vz' => 5.1, 'izt' => 0.005, 'maxPower' => 0.5],
        'NPN' => ['is' => 1e-14, 'bf' => 100, 'br' => 1, 'va' => 0, 'temp' => 27],
        'PNP' => ['is' => 1e-14, 'bf' => 100, 'br' => 1, 'va' => 0, 'temp' => 27],
        'NMOS' => ['vth' => 2, 'k' => 0.02, 'lambda' => 0.01],
        'PMOS' => ['vth' => 2, 'k' => 0.02, 'lambda' => 0.01],
        'NJFET' => ['idss' => 0.003, 'vp' => -2, 'lambda' => 0.01, 'is' => 1e-14],
        'PJFET' => ['idss' => 0.003, 'vp' => 2, 'lambda' => 0.01, 'is' => 1e-14],
        'PHOTODIODE' => ['is' => 2e-9, 'n' => 1.5, 'temp' => 27, 'maxCurrent' => 0.1, 's' => 7e-8, 'lux' => 100],
    ];

    /** @var array<string, array<string, float[]>> Allowed [min, max] of every property. */
    public const RANGES = [
        'DIODE' => ['is' => [1e-18, 1e-3], 'n' => [0.5, 3], 'temp' => [-55, 150], 'maxCurrent' => [0.001, 100]],
        'SCHOTTKY' => ['is' => [1e-18, 1e-3], 'n' => [0.5, 3], 'temp' => [-55, 150], 'maxCurrent' => [0.001, 100]],
        'ZENER' => [
            'is' => [1e-18, 1e-3], 'n' => [0.5, 3], 'temp' => [-55, 150], 'vz' => [1, 200], 'izt' => [0.00001, 1],
            'maxPower' => [0.01, 1000],
        ],
        'NPN' => ['is' => [1e-18, 1e-6], 'bf' => [5, 1000], 'br' => [0.05, 100], 'va' => [0, 1000], 'temp' => [-55, 150]],
        'PNP' => ['is' => [1e-18, 1e-6], 'bf' => [5, 1000], 'br' => [0.05, 100], 'va' => [0, 1000], 'temp' => [-55, 150]],
        'NMOS' => ['vth' => [0.1, 10], 'k' => [0.00001, 100], 'lambda' => [0, 0.5]],
        'PMOS' => ['vth' => [0.1, 10], 'k' => [0.00001, 100], 'lambda' => [0, 0.5]],
        'NJFET' => ['idss' => [0.00001, 1], 'vp' => [-20, -0.1], 'lambda' => [0, 0.5], 'is' => [1e-18, 1e-6]],
        'PJFET' => ['idss' => [0.00001, 1], 'vp' => [0.1, 20], 'lambda' => [0, 0.5], 'is' => [1e-18, 1e-6]],
        'PHOTODIODE' => [
            'is' => [1e-18, 1e-3], 'n' => [0.5, 3], 'temp' => [-55, 150], 'maxCurrent' => [0.001, 100], 's' => [1e-12, 0.001],
            'lux' => [0, 10000],
        ],
    ];

    /**
     * Thermal voltage kT/q in volts.
     *
     * @param float $tempc temperature in degrees Celsius
     * @return float
     */
    public static function thermal_voltage(float $tempc): float {
        return self::K_OVER_Q * ($tempc + 273.15);
    }

    /**
     * Saturation current scaled from 27 C to the given temperature.
     *
     * @param float $is saturation current at 27 C
     * @param float $n emission coefficient
     * @param float $tempc temperature in degrees Celsius
     * @return float
     */
    public static function sat_current(float $is, float $n, float $tempc): float {
        $ratio = ($tempc + 273.15) / self::T_NOM;
        if ($ratio == 1.0) {
            return $is;
        }
        return $is * pow($ratio, self::XTI / $n) * exp(($ratio - 1) * self::EG / ($n * self::thermal_voltage($tempc)));
    }

    /**
     * exp(x) continued linearly above 40 so that Newton never overflows.
     *
     * @param float $x argument
     * @return float[] [value, derivative]
     */
    public static function expc(float $x): array {
        if ($x > self::EXP_LIMIT) {
            $e40 = exp(self::EXP_LIMIT);
            return [$e40 * (1 + $x - self::EXP_LIMIT), $e40];
        }
        $e = exp($x);
        return [$e, $e];
    }

    /**
     * Critical voltage above which a junction step is limited.
     *
     * @param float $nvt n times the thermal voltage
     * @param float $is saturation current
     * @return float
     */
    public static function vcrit(float $nvt, float $is): float {
        return $nvt * log($nvt / (M_SQRT2 * $is));
    }

    /**
     * Limit the change of a junction voltage between Newton iterations (SPICE pnjlim).
     *
     * @param float $vnew proposed voltage
     * @param float $vold previous voltage
     * @param float $vt n times the thermal voltage
     * @param float $vc critical voltage
     * @return float
     */
    public static function pnjlim(float $vnew, float $vold, float $vt, float $vc): float {
        if ($vnew > $vc && abs($vnew - $vold) > 2 * $vt) {
            if ($vold > 0) {
                $arg = ($vnew - $vold) / $vt;
                return $arg > 0 ? $vold + $vt * (2 + log($arg - 2)) : $vold - $vt * (2 + log(2 - $arg));
            }
            return $vt * log($vnew / $vt);
        }
        return $vnew;
    }

    /**
     * Limit a step of a MOSFET control voltage.
     *
     * @param float $vnew proposed voltage
     * @param float $vold previous voltage
     * @return float
     */
    public static function steplim(float $vnew, float $vold): float {
        $lim = 1.5;
        return max($vold - $lim, min($vold + $lim, $vnew));
    }

    /**
     * Current and conductance of a diode, Schottky, Zener or photodiode. The light of a photodiode adds a current of s times
     * lux from the cathode to the anode.
     *
     * @param string $type DIODE, SCHOTTKY, ZENER or PHOTODIODE
     * @param array $p properties
     * @param float $vd anode minus cathode voltage
     * @return float[] [current, conductance]
     */
    public static function diode_eval(string $type, array $p, float $vd): array {
        $nvt = $p['n'] * self::thermal_voltage($p['temp']);
        $is = self::sat_current($p['is'], $p['n'], $p['temp']);
        [$e, $d] = self::expc($vd / $nvt);
        $i = $is * ($e - 1);
        $g = $is * $d / $nvt;
        if ($type === 'ZENER') {
            $bvt = self::ZENER_N * self::thermal_voltage($p['temp']);
            [$be, $bd] = self::expc(-($vd + $p['vz']) / $bvt);
            $i -= $p['izt'] * $be;
            $g += $p['izt'] * $bd / $bvt;
        } else if ($type === 'PHOTODIODE') {
            $i -= $p['s'] * $p['lux'];
        }
        return [$i, $g];
    }

    /**
     * Limit the junction voltage of a diode between iterations.
     *
     * @param string $type DIODE, SCHOTTKY or ZENER
     * @param array $p properties
     * @param float $vnew proposed voltage
     * @param float $vold previous voltage
     * @return float
     */
    public static function diode_limit(string $type, array $p, float $vnew, float $vold): float {
        $nvt = $p['n'] * self::thermal_voltage($p['temp']);
        $is = self::sat_current($p['is'], $p['n'], $p['temp']);
        $v = self::pnjlim($vnew, $vold, $nvt, self::vcrit($nvt, $is));
        if ($type === 'ZENER') {
            $bvt = self::ZENER_N * self::thermal_voltage($p['temp']);
            $w = -($v + $p['vz']);
            $wl = self::pnjlim($w, -($vold + $p['vz']), $bvt, self::vcrit($bvt, $p['izt']));
            if ($wl !== $w) {
                $v = -($wl + $p['vz']);
            }
        }
        return $v;
    }

    /**
     * Ebers-Moll model of a bipolar transistor in NPN polarity.
     *
     * @param array $p properties
     * @param float $vbe base-emitter voltage
     * @param float $vbc base-collector voltage
     * @return array ic, ib and the four derivatives dIcBe, dIcBc, dIbBe, dIbBc
     */
    public static function bjt_eval(array $p, float $vbe, float $vbc): array {
        $vt = self::thermal_voltage($p['temp']);
        $is = self::sat_current($p['is'], 1, $p['temp']);
        [$efe, $efd] = self::expc($vbe / $vt);
        [$ere, $erd] = self::expc($vbc / $vt);
        $ifw = $is * ($efe - 1);
        $ir = $is * ($ere - 1);
        $gf = $is * $efd / $vt;
        $gr = $is * $erd / $vt;
        $q = 1.0;
        $dq = 0.0;
        if ($p['va'] > 0) {
            $q = 1 - $vbc / $p['va'];
            $dq = -1 / $p['va'];
            if ($q < 0.1) {
                $q = 0.1;
                $dq = 0.0;
            }
        }
        $it = ($ifw - $ir) * $q;
        return [
            'ic' => $it - $ir / $p['br'],
            'ib' => $ifw / $p['bf'] + $ir / $p['br'],
            'dIcBe' => $gf * $q,
            'dIcBc' => -$gr * $q + ($ifw - $ir) * $dq - $gr / $p['br'],
            'dIbBe' => $gf / $p['bf'],
            'dIbBc' => $gr / $p['br'],
        ];
    }

    /**
     * Limit the two junction voltages of a bipolar transistor.
     *
     * @param array $p properties
     * @param float[] $vnew proposed [vbe, vbc]
     * @param float[] $vold previous [vbe, vbc]
     * @return float[]
     */
    public static function bjt_limit(array $p, array $vnew, array $vold): array {
        $vt = self::thermal_voltage($p['temp']);
        $vc = self::vcrit($vt, self::sat_current($p['is'], 1, $p['temp']));
        return [self::pnjlim($vnew[0], $vold[0], $vt, $vc), self::pnjlim($vnew[1], $vold[1], $vt, $vc)];
    }

    /**
     * Level 1 MOSFET drain current for vds not negative, NMOS polarity.
     *
     * @param array $p properties
     * @param float $vgs gate-source voltage
     * @param float $vds drain-source voltage
     * @return array ids, gm, gds and region
     */
    private static function mos_forward(array $p, float $vgs, float $vds): array {
        $vov = $vgs - $p['vth'];
        if ($vov <= 0) {
            return ['ids' => 0.0, 'gm' => 0.0, 'gds' => 0.0, 'region' => 'cutoff'];
        }
        $cl = 1 + $p['lambda'] * $vds;
        if ($vds < $vov) {
            $core = $vov * $vds - $vds * $vds / 2;
            return [
                'ids' => $p['k'] * $core * $cl,
                'gm' => $p['k'] * $vds * $cl,
                'gds' => $p['k'] * (($vov - $vds) * $cl + $p['lambda'] * $core),
                'region' => 'triode',
            ];
        }
        return [
            'ids' => $p['k'] / 2 * $vov * $vov * $cl,
            'gm' => $p['k'] * $vov * $cl,
            'gds' => $p['k'] / 2 * $vov * $vov * $p['lambda'],
            'region' => 'saturation',
        ];
    }

    /**
     * MOSFET drain current in NMOS polarity, symmetric in drain and source.
     *
     * @param array $p properties
     * @param float $vgs gate-source voltage (after the polarity sign)
     * @param float $vds drain-source voltage (after the polarity sign)
     * @return array ids (drain to source), gm, gds, region
     */
    public static function mos_eval(array $p, float $vgs, float $vds): array {
        if ($vds >= 0) {
            return self::mos_forward($p, $vgs, $vds);
        }
        $f = self::mos_forward($p, $vgs - $vds, -$vds);
        return ['ids' => -$f['ids'], 'gm' => -$f['gm'], 'gds' => $f['gm'] + $f['gds'], 'region' => $f['region']];
    }

    /**
     * Junction field-effect transistor (Shichman-Hodges) with its two gate junctions, in N-channel polarity. The result has
     * the shape of bjt_eval(), with gate, drain and source in the places of base, collector and emitter.
     *
     * @param array $p properties
     * @param int $s polarity: 1 for NJFET, -1 for PJFET
     * @param float $vgs gate-source voltage (after the polarity sign)
     * @param float $vgd gate-drain voltage (after the polarity sign)
     * @return array ic, ib, the four derivatives and region
     */
    public static function jfet_eval(array $p, int $s, float $vgs, float $vgd): array {
        $vp = $s * $p['vp'];
        $channel = self::mos_eval(
            ['vth' => $vp, 'k' => 2 * $p['idss'] / ($vp * $vp), 'lambda' => $p['lambda']],
            $vgs,
            $vgs - $vgd
        );
        $vt = self::thermal_voltage(27);
        [$ese, $esd] = self::expc($vgs / $vt);
        [$ede, $edd] = self::expc($vgd / $vt);
        $igs = $p['is'] * ($ese - 1);
        $igd = $p['is'] * ($ede - 1);
        $ggs = $p['is'] * $esd / $vt;
        $ggd = $p['is'] * $edd / $vt;
        return [
            'ic' => $channel['ids'] - $igd,
            'ib' => $igs + $igd,
            'dIcBe' => $channel['gm'] + $channel['gds'],
            'dIcBc' => -$channel['gds'] - $ggd,
            'dIbBe' => $ggs,
            'dIbBc' => $ggd,
            'region' => $channel['region'] === 'triode' ? 'ohmic' : $channel['region'],
        ];
    }

    /**
     * Limit the gate junction voltages of a junction field-effect transistor.
     *
     * @param array $p properties
     * @param float[] $vnew proposed [vgs, vgd]
     * @param float[] $vold previous [vgs, vgd]
     * @return float[]
     */
    public static function jfet_limit(array $p, array $vnew, array $vold): array {
        $vt = self::thermal_voltage(27);
        $vc = self::vcrit($vt, $p['is']);
        $out = [];
        foreach ($vnew as $k => $v) {
            $out[] = $v > $vc ? self::pnjlim($v, $vold[$k], $vt, $vc) : self::steplim($v, $vold[$k]);
        }
        return $out;
    }

    /**
     * Region of a bipolar transistor from its polarity-normalised junction voltages.
     *
     * @param float $vbe base-emitter voltage
     * @param float $vbc base-collector voltage
     * @return string cutoff, active, saturation or reverse
     */
    public static function bjt_region(float $vbe, float $vbc): string {
        $beon = $vbe > 0.5;
        $bcon = $vbc > 0.4;
        if ($beon) {
            return $bcon ? 'saturation' : 'active';
        }
        return $bcon ? 'reverse' : 'cutoff';
    }
}
