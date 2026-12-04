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
 * Server-side verifier of ElectroLab answers.
 *
 * The student submits only the JSON of the circuit. This class parses it, checks everything the teacher locked,
 * runs the checks of the question on the same solver as the browser and recomputes the grade, so a forged answer
 * cannot raise it. It uses no Moodle API, so it can run from the command line (tests/verifier_cli.php).
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_electrolab\local;

/**
 * Grades a submitted circuit against the checks of a question.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class verifier {
    /** @var string[] Known check types. */
    public const CHECK_TYPES = [
        'dc_measure', 'max_parts', 'allowed_parts', 'forbidden_parts', 'tran_measure', 'ac_measure', 'predict', 'diagnose',
        'dc_sweep_measure', 'table',
    ];

    /** @var array<string, string> Metrics of a prediction and the table of the solver result that holds them. */
    public const PREDICT_METRICS = [
        'voltage' => 'voltages', 'current' => 'currents', 'power' => 'powers', 'resistance' => 'resistances',
        'pin_voltage' => 'pinVoltages',
    ];

    /** @var string[] Kinds of fault a student can name in a diagnosis. */
    public const DIAGNOSE_KINDS = ['open', 'short', 'high', 'low'];

    /** @var array<string, string[]> Measurements of an ac_measure expectation at one frequency, by kind of signal. */
    public const AC_MEASURES = [
        'v' => ['mag', 'rms', 'deg', 're', 'im'], 'i' => ['mag', 'rms', 'deg', 're', 'im'],
        'z' => ['mag', 'deg', 're', 'im'], 'p' => ['p', 'q', 's', 'pf'],
    ];

    /** @var string[] Measurements of an ac_measure expectation on a frequency sweep. */
    public const AC_SWEEP_MEASURES = ['gain', 'db', 'phase', 'f3db', 'f3dbhigh', 'fpeak', 'bandwidth', 'q'];

    /** @var string[] Measurements of a tran_measure expectation. */
    public const TRAN_MEASURES = ['at', 'min', 'max', 'pp', 'mean', 'rms', 'final', 'rise_time', 'tau', 'counter'];

    /** @var string[] Metrics of a dc_measure expectation that read an instrument or a capacitor. */
    private const INSTRUMENT_METRICS = ['abs_error', 'rel_error', 'charge', 'energy', 'capacitance', 'inductance', 'impedance'];

    /** @var string[] Metrics of a dc_measure expectation. */
    public const METRICS = [
        'voltage', 'current', 'power', 'resistance', 'pin_voltage', 'led_lit', 'led_safe', 'fuse_blown', 'lamp_lit', 'lamp_safe',
        'region', 'semi_value', 'opamp_state', 'regulator_state', 'diode_test',
        'thyristor_state', 'abs_error', 'rel_error', 'charge', 'energy', 'capacitance', 'inductance', 'impedance',
    ];

    /**
     * Notes and junctions only belong to the drawing: they do not count as parts of a circuit.
     *
     * @param array $node circuit node
     * @return bool
     */
    private static function is_drawing_only(array $node): bool {
        return in_array($node['type'] ?? '', ['JUNCTION', 'NOTE'], true);
    }

    /**
     * Do the checks need the analyzer panels during the attempt? A table check grades the measurement table, which the
     * student only has when the analyzer is shown.
     *
     * @param array $checks check definitions
     * @return bool
     */
    public static function needs_analyzer(array $checks): bool {
        foreach ($checks as $check) {
            if (is_array($check) && ($check['type'] ?? '') === 'table') {
                return true;
            }
        }
        return false;
    }

    /**
     * Validate the checks of a question when the teacher saves it.
     *
     * @param mixed $checks decoded JSON
     * @param array|null $template the starting circuit of the question, to verify the node ids
     * @return array|null null when valid, else ['key' => language string key, 'a' => placeholder]
     */
    public static function validate_checks($checks, ?array $template = null): ?array {
        if (!is_array($checks) || !array_is_list($checks) || count($checks) > 100) {
            return ['key' => 'error_checks_json', 'a' => ''];
        }
        $ids = [];
        foreach ($template['nodes'] ?? [] as $node) {
            $ids[$node['id']] = $node['type'];
        }
        foreach ($checks as $i => $check) {
            $label = '#' . ($i + 1);
            $type = is_array($check) ? ($check['type'] ?? '') : '';
            if (!in_array($type, self::CHECK_TYPES, true)) {
                return ['key' => 'error_check_type', 'a' => $label];
            }
            $weight = $check['weight'] ?? 1;
            if (!is_numeric($weight) || $weight <= 0 || $weight > 1000) {
                return ['key' => 'error_check_weight', 'a' => $label];
            }
            $error = self::validate_check_params($check, $ids, $label, $template);
            if ($error !== null) {
                return $error;
            }
        }
        return null;
    }

    /**
     * Validate the parameters of one check.
     *
     * @param array $check the check
     * @param array $ids node types by id of the template (empty when unknown)
     * @param string $label name of the check in messages
     * @param array|null $template the starting circuit of the question (null when unknown)
     * @return array|null error or null
     */
    private static function validate_check_params(array $check, array $ids, string $label, ?array $template = null): ?array {
        $bad = ['key' => 'error_check_params', 'a' => $label];
        switch ($check['type']) {
            case 'predict':
                return self::validate_predict_check($check, $template, $label);
            case 'diagnose':
                $faulty = array_filter($template['nodes'] ?? [], static fn($n) => !empty($n['fault']));
                return $template === null || count($faulty) === 1 ? null : ['key' => 'error_check_diagnose', 'a' => $label];
            case 'max_parts':
                return is_int($check['max'] ?? null) && $check['max'] >= 0 && $check['max'] <= 10000 ? null : $bad;
            case 'allowed_parts':
            case 'forbidden_parts':
                return self::is_id_list($check['types'] ?? null) ? null : $bad;
            case 'tran_measure':
                return self::validate_tran_check($check, $ids, $label);
            case 'ac_measure':
                return self::validate_ac_check($check, $ids, $label);
            case 'dc_sweep_measure':
                return self::validate_sweep_check($check, $ids, $label, $template);
            case 'table':
                return self::validate_table_check($check, $ids, $label);
            default:
                $exps = $check['expectations'] ?? null;
                if (!is_array($exps) || !array_is_list($exps) || !$exps || count($exps) > 64) {
                    return $bad;
                }
                $nodes = [];
                foreach ($exps as $exp) {
                    $metric = is_array($exp) ? ($exp['metric'] ?? '') : '';
                    if (
                        !is_string($exp['node'] ?? null)
                            || !in_array($metric, self::METRICS, true)
                            || !array_key_exists('expected', $exp)
                            || !self::valid_tolerances($exp)
                    ) {
                        return $bad;
                    }
                    $nodes[] = explode(':', $exp['node'], 2)[0];
                }
                return self::unknown_node($nodes, $ids, $label);
        }
    }

    /**
     * Validate the prediction items of the starting circuit (meta.predict) and the diagnosis settings (meta.diagnose).
     *
     * @param array|null $template the starting circuit of the question
     * @return array|null error ['key' => language string key, 'a' => placeholder] or null
     */
    public static function validate_meta(?array $template): ?array {
        $meta = $template['meta'] ?? [];
        $ids = [];
        foreach ($template['nodes'] ?? [] as $node) {
            $ids[$node['id']] = true;
        }
        $seen = [];
        $items = $meta['predict'] ?? [];
        if (!is_array($items) || !array_is_list($items) || count($items) > 20) {
            return ['key' => 'error_predict_meta', 'a' => ''];
        }
        foreach ($items as $item) {
            if (
                !is_array($item) || !is_string($item['id'] ?? null) || $item['id'] === '' || isset($seen[$item['id']])
                    || !is_string($item['label'] ?? null) || !isset(self::PREDICT_METRICS[$item['metric'] ?? ''])
                    || !is_string($item['node'] ?? null) || !isset($ids[$item['node']])
                    || (isset($item['unit']) && !is_string($item['unit']))
            ) {
                return ['key' => 'error_predict_meta', 'a' => is_array($item) ? (string) ($item['id'] ?? '') : ''];
            }
            $seen[$item['id']] = true;
        }
        $diagnose = $meta['diagnose'] ?? null;
        if ($diagnose !== null && (!is_array($diagnose) || isset($diagnose['parts']) && !self::is_id_list($diagnose['parts']))) {
            return ['key' => 'error_predict_meta', 'a' => 'diagnose'];
        }
        return null;
    }

    /**
     * Validate a predict check: the items must name quantities of meta.predict of the starting circuit.
     *
     * @param array $check the check
     * @param array|null $template the starting circuit of the question
     * @param string $label name of the check in messages
     * @return array|null error or null
     */
    private static function validate_predict_check(array $check, ?array $template, string $label): ?array {
        $bad = ['key' => 'error_check_params', 'a' => $label];
        $items = $check['items'] ?? null;
        if (!is_array($items) || !array_is_list($items) || !$items || count($items) > 20) {
            return $bad;
        }
        $known = [];
        foreach ($template['meta']['predict'] ?? [] as $item) {
            $known[$item['id'] ?? ''] = true;
        }
        foreach ($items as $item) {
            if (!is_array($item) || !is_string($item['id'] ?? null) || !self::valid_tolerances($item)) {
                return $bad;
            }
            if ($template !== null && !isset($known[$item['id']])) {
                return ['key' => 'error_check_predict_item', 'a' => $label . ' ' . $item['id']];
            }
        }
        return null;
    }

    /**
     * Validate a tran_measure check: the run settings and the measurements of its expectations.
     *
     * @param array $check the check
     * @param array $ids node types by id of the template (empty when unknown)
     * @param string $label name of the check in messages
     * @return array|null error or null
     */
    private static function validate_tran_check(array $check, array $ids, string $label): ?array {
        $bad = ['key' => 'error_check_params', 'a' => $label];
        $run = $check['run'] ?? null;
        $exps = $check['expectations'] ?? null;
        if (!is_array($run) || tran_simulator::validate_options($run) !== null) {
            return $bad;
        }
        if (!is_array($exps) || !array_is_list($exps) || !$exps || count($exps) > 64) {
            return $bad;
        }
        $nodes = [];
        foreach ($exps as $exp) {
            $spec = is_array($exp) ? ($exp['signal'] ?? null) : null;
            $parts = is_string($spec) ? explode(':', $spec) : [];
            if (
                count($parts) < 2 || !in_array($parts[0], ['v', 'i', 'p', 'n'], true)
                    || !in_array($exp['measure'] ?? '', self::TRAN_MEASURES, true)
                    || !is_numeric($exp['expected'] ?? null)
                    || !self::valid_tolerances($exp)
                    || (($exp['measure'] ?? '') === 'at' && !is_numeric($exp['time'] ?? null))
            ) {
                return $bad;
            }
            $nodes[] = $parts[1];
        }
        return self::unknown_node($nodes, $ids, $label);
    }

    /**
     * Validate an ac_measure check: a single frequency (phasor, impedance and power measurements) or a sweep (gain, phase
     * and -3 dB measurements).
     *
     * @param array $check the check
     * @param array $ids node types by id of the template (empty when unknown)
     * @param string $label name of the check in messages
     * @return array|null error or null
     */
    private static function validate_ac_check(array $check, array $ids, string $label): ?array {
        $bad = ['key' => 'error_check_params', 'a' => $label];
        $run = $check['run'] ?? null;
        $exps = $check['expectations'] ?? null;
        if (!is_array($run) || ac_simulator::validate_options($run) !== null) {
            return $bad;
        }
        if (!is_array($exps) || !array_is_list($exps) || !$exps || count($exps) > 64) {
            return $bad;
        }
        $sweep = ($run['type'] ?? '') === 'sweep';
        $nodes = [];
        if ($sweep) {
            foreach ([$run['out'] ?? '', $run['ref'] ?? ''] as $spec) {
                $parts = explode(':', (string) $spec);
                if ($spec !== '' && count($parts) >= 2) {
                    $nodes[] = $parts[1];
                }
            }
        }
        foreach ($exps as $exp) {
            if (!is_array($exp) || !is_numeric($exp['expected'] ?? null) || !self::valid_tolerances($exp)) {
                return $bad;
            }
            $measure = $exp['measure'] ?? '';
            if ($sweep) {
                $needsat = in_array($measure, ['gain', 'db', 'phase'], true);
                if (!in_array($measure, self::AC_SWEEP_MEASURES, true) || ($needsat && !is_numeric($exp['at'] ?? null))) {
                    return $bad;
                }
                continue;
            }
            $parts = explode(':', (string) ($exp['signal'] ?? ''));
            $known = count($parts) >= 2 && isset(self::AC_MEASURES[$parts[0]]);
            if (!$known || !in_array($measure, self::AC_MEASURES[$parts[0]], true)) {
                return $bad;
            }
            $nodes[] = $parts[1];
        }
        return self::unknown_node($nodes, $ids, $label);
    }

    /**
     * The part a signal specification reads, or null when it is not a signal of a DC solution.
     *
     * @param mixed $spec v:ID, i:ID, p:ID, n:ID:PIN or semi:ID:KEY
     * @return string|null node id
     */
    private static function signal_node($spec): ?string {
        $parts = is_string($spec) ? explode(':', $spec) : [];
        return count($parts) >= 2 && in_array($parts[0], ['v', 'i', 'p', 'n', 'semi'], true) ? $parts[1] : null;
    }

    /**
     * Validate a dc_sweep_measure check: the sweep and the measurements on its curves.
     *
     * @param array $check the check
     * @param array $ids node types by id of the template (empty when unknown)
     * @param string $label name of the check in messages
     * @param array|null $template the starting circuit of the question (null when unknown)
     * @return array|null error or null
     */
    private static function validate_sweep_check(array $check, array $ids, string $label, ?array $template): ?array {
        $bad = ['key' => 'error_check_params', 'a' => $label];
        $run = $check['run'] ?? null;
        $exps = $check['expectations'] ?? null;
        if (!is_array($run) || !is_string($run['source'] ?? null)) {
            return $bad;
        }
        if (!empty($template['nodes']) && dcsweep_simulator::validate_sweep($template, $run) !== null) {
            return $bad;
        }
        if (!is_array($exps) || !array_is_list($exps) || !$exps || count($exps) > 64) {
            return $bad;
        }
        $nodes = [$run['source']];
        foreach ($exps as $exp) {
            if (!is_array($exp) || !self::valid_sweep_expectation($exp)) {
                return $bad;
            }
            $nodes[] = self::signal_node($exp['signal']);
            if (($exp['x'] ?? 'x') !== 'x') {
                $nodes[] = self::signal_node($exp['x']);
            }
        }
        return self::unknown_node($nodes, $ids, $label);
    }

    /**
     * Is one expectation of a dc_sweep_measure check complete?
     *
     * @param array $exp expectation
     * @return bool
     */
    private static function valid_sweep_expectation(array $exp): bool {
        $measure = $exp['measure'] ?? '';
        $needs = ['at' => 'at', 'slope' => 'at', 'crossing' => 'level'][$measure] ?? null;
        $abscissa = $exp['x'] ?? 'x';
        return in_array($measure, dcsweep_simulator::MEASURES, true)
            && ($needs === null || is_numeric($exp[$needs] ?? null))
            && self::signal_node($exp['signal'] ?? null) !== null
            && ($abscissa === 'x' || self::signal_node($abscissa) !== null)
            && is_numeric($exp['expected'] ?? null)
            && self::valid_tolerances($exp);
    }

    /**
     * Validate a table check: the columns of the measurement table and the points the student has to record.
     *
     * @param array $check the check
     * @param array $ids node types by id of the template (empty when unknown)
     * @param string $label name of the check in messages
     * @return array|null error or null
     */
    private static function validate_table_check(array $check, array $ids, string $label): ?array {
        $bad = ['key' => 'error_check_params', 'a' => $label];
        $columns = $check['columns'] ?? null;
        if (!self::is_id_list($columns) || !$columns || count($columns) > 6 || !self::valid_tolerances($check)) {
            return $bad;
        }
        $nodes = [];
        foreach ($columns as $spec) {
            $node = self::signal_node($spec);
            if ($node === null) {
                return $bad;
            }
            $nodes[] = $node;
        }
        $points = $check['points'] ?? null;
        if ($points === null) {
            $rows = $check['rows'] ?? null;
            return is_int($rows) && $rows >= 1 && $rows <= 100 ? self::unknown_node($nodes, $ids, $label) : $bad;
        }
        if (!is_array($points) || !array_is_list($points) || !$points || count($points) > 100) {
            return $bad;
        }
        foreach ($points as $point) {
            $set = is_array($point) ? ($point['set'] ?? null) : null;
            if (!is_array($set) || !$set || count(array_filter($set, 'is_numeric')) !== count($set)) {
                return $bad;
            }
            $nodes = array_merge($nodes, array_map('strval', array_keys($set)));
        }
        return self::unknown_node($nodes, $ids, $label);
    }

    /**
     * Are the optional tolerance and tolerancePct of an expectation non-negative numbers?
     *
     * @param array $exp expectation
     * @return bool
     */
    private static function valid_tolerances(array $exp): bool {
        foreach (['tolerance', 'tolerancePct'] as $key) {
            if (isset($exp[$key]) && (!is_numeric($exp[$key]) || $exp[$key] < 0)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Does a measured value match the expected one within the absolute or the relative tolerance?
     *
     * @param float $measured value from the solver
     * @param float $expected value of the teacher
     * @param array $exp expectation, may carry tolerance (absolute) and tolerancePct (percent of expected)
     * @param float $default absolute tolerance of the check
     * @return bool
     */
    private static function within(float $measured, float $expected, array $exp, float $default): bool {
        $absolute = isset($exp['tolerance']) && is_numeric($exp['tolerance']) ? (float) $exp['tolerance'] : null;
        $percent = isset($exp['tolerancePct']) && is_numeric($exp['tolerancePct']) ? (float) $exp['tolerancePct'] : null;
        $allowed = $absolute ?? ($percent === null ? $default : 0.0);
        if ($percent !== null) {
            $allowed = max($allowed, abs($expected) * $percent / 100.0);
        }
        return abs($measured - $expected) <= $allowed + 1e-12;
    }

    /**
     * Is this a non-empty list of strings?
     *
     * @param mixed $list candidate
     * @return bool
     */
    private static function is_id_list($list): bool {
        $strings = is_array($list) ? array_filter($list, 'is_string') : [];
        return is_array($list) && array_is_list($list) && count($list) <= 64 && count($strings) === count($list);
    }

    /**
     * First node id that the template does not contain (only when the template is known).
     *
     * @param array $wanted node ids used by a check
     * @param array $ids node types by id of the template
     * @param string $label name of the check
     * @return array|null error or null
     */
    private static function unknown_node(array $wanted, array $ids, string $label): ?array {
        if (!$ids) {
            return null;
        }
        foreach ($wanted as $id) {
            if (!isset($ids[$id])) {
                return ['key' => 'error_check_node', 'a' => $label . ' ' . $id];
            }
        }
        return null;
    }

    /**
     * Grade an answer.
     *
     * @param array $template the starting circuit of the question (with locked parts and constraints)
     * @param array $checks the checks of the question
     * @param string $answer the submitted circuit JSON
     * @return array ['fraction' => float, 'error' => array|null, 'results' => array[], 'parts' => int|null]
     */
    public static function grade(array $template, array $checks, string $answer): array {
        $failed = ['fraction' => 0.0, 'results' => [], 'parts' => null];
        if (strlen($answer) > dc_simulator::MAX_BYTES) {
            return $failed + ['error' => ['key' => 'error_answer_size', 'a' => '']];
        }
        $circuit = json_decode($answer, true);
        $code = dc_simulator::validate($circuit);
        if ($code !== null) {
            return $failed + ['error' => ['key' => 'error_circuit', 'a' => $code]];
        }
        $tamper = self::check_template($template, $circuit);
        if ($tamper !== null) {
            return $failed + ['error' => $tamper];
        }
        $solved = dc_simulator::solve($circuit);
        $count = count(array_filter($circuit['nodes'], static fn($n) => !self::is_drawing_only($n)));
        $results = [];
        $earned = 0.0;
        $total = 0.0;
        foreach ($checks as $i => $check) {
            $weight = (float) ($check['weight'] ?? 1);
            $result = self::run_check($check, $circuit, $solved, $count, $template);
            $result += [
                'id' => $check['id'] ?? 'C' . ($i + 1),
                'type' => $check['type'],
                'label' => $check['label'] ?? '',
                'weight' => $weight,
            ];
            $result['passed'] = $result['score'] >= 1.0;
            $earned += $weight * $result['score'];
            $total += $weight;
            $results[] = $result;
        }
        return [
            'fraction' => $total > 0 ? max(0.0, min(1.0, $earned / $total)) : 0.0,
            'error' => null,
            'results' => $results,
            'parts' => $count,
        ];
    }

    /**
     * Everything the teacher fixed must be present and unchanged in the answer.
     *
     * @param array $template starting circuit of the question
     * @param array $circuit the submitted circuit
     * @return array|null error or null
     */
    private static function check_template(array $template, array $circuit): ?array {
        $allowed = $template['constraints']['allowedTypes'] ?? null;
        $byid = [];
        $theirs = [];
        foreach ($template['nodes'] ?? [] as $node) {
            $theirs[$node['id']] = $node;
        }
        foreach ($circuit['nodes'] as $node) {
            $byid[$node['id']] = $node;
            if (is_array($allowed) && !in_array($node['type'], $allowed, true)) {
                return ['key' => 'error_forbidden_type', 'a' => $node['type']];
            }
            // A fault is set by the teacher only: the student cannot add one or change the one in the template.
            if (!empty($node['fault']) && ($theirs[$node['id']]['fault'] ?? null) != $node['fault']) {
                return ['key' => 'error_fault_forged', 'a' => $node['id']];
            }
        }
        foreach ($template['nodes'] ?? [] as $node) {
            // Parts with a hidden fault or hidden values are fixed as if they were locked.
            if (empty($node['locked']) && empty($node['fault']) && empty($node['hidden'])) {
                continue;
            }
            $mine = $byid[$node['id']] ?? null;
            if (
                $mine === null || $mine['type'] !== $node['type'] || self::stable_props($mine) !== self::stable_props($node)
                    || ($mine['fault'] ?? null) != ($node['fault'] ?? null)
            ) {
                return ['key' => 'error_locked_node', 'a' => $node['id']];
            }
        }
        $wires = [];
        foreach ($circuit['wires'] as $wire) {
            $wires[$wire['from'] . '>' . $wire['to']] = true;
        }
        foreach ($template['wires'] ?? [] as $wire) {
            if (!empty($wire['locked']) && !isset($wires[$wire['from'] . '>' . $wire['to']])) {
                return ['key' => 'error_locked_wire', 'a' => $wire['from'] . ' > ' . $wire['to']];
            }
        }
        return null;
    }

    /**
     * The properties of a node that must not change; switch and potentiometer positions and the light are runtime state.
     *
     * @param array $node circuit node
     * @return string canonical JSON
     */
    private static function stable_props(array $node): string {
        $props = $node['props'] ?? [];
        unset($props['closed'], $props['pos'], $props['position'], $props['lux']);
        ksort($props);
        return json_encode($props);
    }

    /**
     * A value of an instrument or a capacitor: the error of a meter with a range, the charge or energy of a capacitor, or a
     * reading of an LCR meter.
     *
     * @param array $circuit validated circuit
     * @param array $solved result of dc_simulator::solve() on that circuit
     * @param string $id node id
     * @param string $metric abs_error, rel_error, charge, energy, capacitance, inductance or impedance
     * @return float|null null when the part has no such value
     */
    private static function instrument_value(array $circuit, array $solved, string $id, string $metric): ?float {
        $tables = [
            'abs_error' => ['meters', 'absError'], 'rel_error' => ['meters', 'relError'], 'charge' => ['charges', null],
            'energy' => ['energies', null],
        ];
        if (isset($tables[$metric])) {
            [$table, $key] = $tables[$metric];
            $value = $solved[$table][$id] ?? null;
            $value = $key === null || $value === null ? $value : $value[$key];
        } else {
            $reading = ac_simulator::lcr_reading($circuit, $id);
            $value = $reading[$metric === 'impedance' ? 'mag' : $metric] ?? null;
        }
        return $value === null ? null : (float) $value;
    }

    /**
     * Run a tran_measure check: one transient run, then every expectation is measured on its signal.
     *
     * @param array $check check definition
     * @param array $circuit validated circuit
     * @return array ['score' => float, 'detail' => array]
     */
    private static function run_tran_check(array $check, array $circuit): array {
        $run = tran_simulator::run($circuit, $check['run']);
        if ($run['status'] !== 'ok') {
            return ['score' => 0.0, 'detail' => ['key' => 'detail_' . $run['status'], 'a' => '']];
        }
        $passed = 0;
        foreach ($check['expectations'] as $exp) {
            $y = tran_simulator::signal($run, $exp['signal']);
            $value = null;
            if ($exp['measure'] === 'counter') {
                $value = $run['counters'][explode(':', $exp['signal'])[1]]['frequency'] ?? null;
            } else if ($y !== null && $exp['measure'] === 'at') {
                $value = tran_simulator::value_at($run['t'], $y, (float) $exp['time']);
            } else if ($y !== null) {
                $m = tran_simulator::measure($run['t'], $y);
                $value = $m[['rise_time' => 'riseTime'][$exp['measure']] ?? $exp['measure']] ?? null;
            }
            $expected = (float) $exp['expected'];
            // Without an explicit tolerance a transient value may be off by 5 percent of the expected value.
            $hastol = isset($exp['tolerance']) || isset($exp['tolerancePct']);
            $allowed = $hastol ? $exp : ['tolerancePct' => 5];
            $passed += $value !== null && self::within((float) $value, $expected, $allowed, 0.0) ? 1 : 0;
        }
        $total = count($check['expectations']);
        $score = $passed === $total ? 1.0 : (!empty($check['partial']) ? $passed / $total : 0.0);
        return ['score' => $score, 'detail' => ['key' => 'detail_measures', 'a' => $passed . '/' . $total]];
    }

    /**
     * Run a predict check: the estimate of the student must be within the tolerance of the value the solver gives for the
     * quantity of the starting circuit (meta.predict). Without a tolerance an estimate may be off by 5 percent.
     *
     * @param array $check check definition
     * @param array $circuit validated circuit of the student
     * @param array $solved result of dc_simulator::solve() on that circuit
     * @param array $template starting circuit of the question
     * @return array ['score' => float, 'detail' => array]
     */
    private static function run_predict_check(array $check, array $circuit, array $solved, array $template): array {
        if ($solved['status'] !== 'ok') {
            return ['score' => 0.0, 'detail' => ['key' => 'detail_' . $solved['status'], 'a' => '']];
        }
        $quantities = [];
        foreach ($template['meta']['predict'] ?? [] as $item) {
            $quantities[$item['id']] = $item;
        }
        $estimates = is_array($circuit['meta']['predictions'] ?? null) ? $circuit['meta']['predictions'] : [];
        $passed = 0;
        foreach ($check['items'] as $item) {
            $quantity = $quantities[$item['id']] ?? null;
            $estimate = $estimates[$item['id']] ?? null;
            $actual = $quantity === null ? null : ($solved[self::PREDICT_METRICS[$quantity['metric']]][$quantity['node']] ?? null);
            $hastol = isset($item['tolerance']) || isset($item['tolerancePct']);
            $allowed = $hastol ? $item : ['tolerancePct' => 5];
            $passed += $actual !== null && (is_int($estimate) || is_float($estimate))
                && self::within((float) $estimate, (float) $actual, $allowed, 0.0) ? 1 : 0;
        }
        $total = count($check['items']);
        $score = $passed === $total ? 1.0 : (!empty($check['partial']) ? $passed / $total : 0.0);
        return ['score' => $score, 'detail' => ['key' => 'detail_predictions', 'a' => $passed . '/' . $total]];
    }

    /**
     * The kind of a fault as a student names it in a diagnosis.
     *
     * @param array $fault fault of a node
     * @return string open, short, high or low
     */
    private static function diagnosis_kind(array $fault): string {
        if ($fault['kind'] === 'drift') {
            return (float) $fault['factor'] > 1.0 ? 'high' : 'low';
        }
        return $fault['kind'];
    }

    /**
     * Run a diagnose check: the student names the faulty part and the kind of fault (meta.diagnosis of the answer). Naming the
     * right part with a wrong kind gives half the score when the check allows partial credit.
     *
     * @param array $check check definition
     * @param array $circuit validated circuit of the student
     * @param array $template starting circuit of the question
     * @return array ['score' => float, 'detail' => array]
     */
    private static function run_diagnose_check(array $check, array $circuit, array $template): array {
        $faulty = null;
        foreach ($template['nodes'] ?? [] as $node) {
            if (!empty($node['fault'])) {
                $faulty = $node;
                break;
            }
        }
        $given = is_array($circuit['meta']['diagnosis'] ?? null) ? $circuit['meta']['diagnosis'] : [];
        $part = is_string($given['part'] ?? null) ? $given['part'] : '';
        $kind = is_string($given['kind'] ?? null) ? $given['kind'] : '';
        if ($faulty === null || $part === '' || $kind === '') {
            return ['score' => 0.0, 'detail' => ['key' => 'detail_diagnose_none', 'a' => '']];
        }
        if ($part !== $faulty['id']) {
            return ['score' => 0.0, 'detail' => ['key' => 'detail_diagnose_wrong', 'a' => '']];
        }
        if ($kind === self::diagnosis_kind($faulty['fault'])) {
            return ['score' => 1.0, 'detail' => ['key' => 'detail_diagnose_ok', 'a' => '']];
        }
        return [
            'score' => !empty($check['partial']) ? 0.5 : 0.0,
            'detail' => ['key' => 'detail_diagnose_part', 'a' => ''],
        ];
    }

    /**
     * Value of one ac_measure expectation at a single frequency.
     *
     * @param array $res result of ac_simulator::analyze()
     * @param array $exp expectation with signal and measure
     * @return float|null null when the signal does not exist
     */
    private static function ac_value(array $res, array $exp): ?float {
        $parts = explode(':', $exp['signal']);
        $key = isset($parts[2]) && $parts[2] !== '' ? $parts[1] . ':' . $parts[2] : $parts[1];
        $kind = $parts[0];
        $table = ['v' => 'voltages', 'i' => 'currents', 'z' => 'impedances', 'p' => 'powers'][$kind];
        $entry = $res[$table][$key] ?? null;
        if ($entry === null) {
            return null;
        }
        if ($exp['measure'] === 'rms') {
            return $entry['mag'] * M_SQRT1_2;
        }
        $value = (float) $entry[$exp['measure']];
        if ($exp['measure'] === 'deg') {
            // Angles repeat every 360 degrees: compare on the circle.
            $value = (float) $exp['expected'] + (fmod($value - (float) $exp['expected'] + 540.0, 360.0) - 180.0);
        }
        return $value;
    }

    /**
     * Run an ac_measure check: one AC analysis or sweep, then every expectation is measured.
     *
     * @param array $check check definition
     * @param array $circuit validated circuit
     * @return array ['score' => float, 'detail' => array]
     */
    private static function run_ac_check(array $check, array $circuit): array {
        $sweep = ($check['run']['type'] ?? '') === 'sweep';
        $res = $sweep ? ac_simulator::sweep($circuit, $check['run']) : ac_simulator::analyze($circuit, $check['run']);
        if ($res['status'] !== 'ok') {
            return ['score' => 0.0, 'detail' => ['key' => 'detail_' . $res['status'], 'a' => '']];
        }
        $passed = 0;
        foreach ($check['expectations'] as $exp) {
            $value = $sweep ? ac_simulator::sweep_measure($res, $exp['measure'], (float) ($exp['at'] ?? 0)) :
                self::ac_value($res, $exp);
            // Without an explicit tolerance an AC value may be off by 2 percent of the expected value.
            $hastol = isset($exp['tolerance']) || isset($exp['tolerancePct']);
            $allowed = $hastol ? $exp : ['tolerancePct' => 2];
            $passed += $value !== null && self::within((float) $value, (float) $exp['expected'], $allowed, 0.0) ? 1 : 0;
        }
        $total = count($check['expectations']);
        $score = $passed === $total ? 1.0 : (!empty($check['partial']) ? $passed / $total : 0.0);
        return ['score' => $score, 'detail' => ['key' => 'detail_measures', 'a' => $passed . '/' . $total]];
    }

    /**
     * Run a dc_sweep_measure check: one sweep, then every expectation is measured on its curve. Without a tolerance a value
     * may be off by 5 percent of the expected value.
     *
     * @param array $check check definition
     * @param array $circuit validated circuit
     * @return array ['score' => float, 'detail' => array]
     */
    private static function run_sweep_check(array $check, array $circuit): array {
        $run = dcsweep_simulator::run($circuit, $check['run']);
        if ($run['status'] !== 'ok') {
            $status = $run['status'] === 'invalid' ? 'sweep' : $run['status'];
            return ['score' => 0.0, 'detail' => ['key' => 'detail_' . $status, 'a' => '']];
        }
        $passed = 0;
        foreach ($check['expectations'] as $exp) {
            $curve = (int) ($exp['curve'] ?? 0);
            $value = dcsweep_simulator::measure(
                dcsweep_simulator::signal($run, $curve, $exp['x'] ?? 'x'),
                dcsweep_simulator::signal($run, $curve, $exp['signal']),
                $exp
            );
            $hastol = isset($exp['tolerance']) || isset($exp['tolerancePct']);
            $allowed = $hastol ? $exp : ['tolerancePct' => 5];
            $passed += $value !== null && self::within($value, (float) $exp['expected'], $allowed, 0.0) ? 1 : 0;
        }
        $total = count($check['expectations']);
        $score = $passed === $total ? 1.0 : (!empty($check['partial']) ? $passed / $total : 0.0);
        return ['score' => $score, 'detail' => ['key' => 'detail_measures', 'a' => $passed . '/' . $total]];
    }

    /**
     * The circuit as it was when a row of the measurement table was recorded.
     *
     * @param array $circuit validated circuit of the student
     * @param array $set value by part id: source values, potentiometer positions and switch positions
     * @param array $template starting circuit of the question
     * @return array|null the circuit, or null when the row changes something the student cannot change
     */
    private static function row_circuit(array $circuit, array $set, array $template): ?array {
        $fixed = [];
        foreach ($template['nodes'] ?? [] as $node) {
            $fixed[$node['id']] = !empty($node['locked']) || !empty($node['fault']) || !empty($node['hidden']);
        }
        $switches = ['SWITCH' => 'closed', 'SWITCH_SPDT' => 'pos'];
        foreach ($circuit['nodes'] as $i => $node) {
            $value = $set[$node['id']] ?? null;
            if ($value === null) {
                continue;
            }
            $key = $switches[$node['type']] ?? (dcsweep_simulator::SWEEPABLE[$node['type']][0] ?? null);
            if ($key === null || !is_numeric($value)) {
                return null;
            }
            // Switches and potentiometers can be operated even when the part is locked; other values cannot.
            $runtime = isset($switches[$node['type']]) || $node['type'] === 'POTENTIOMETER';
            if (!$runtime && !empty($fixed[$node['id']]) && abs(dc_simulator::props($node)[$key] - $value) > 1e-9) {
                return null;
            }
            $circuit['nodes'][$i]['props'][$key] = isset($switches[$node['type']]) ? (int) $value : (float) $value;
        }
        return dc_simulator::validate($circuit) === null ? $circuit : null;
    }

    /**
     * Value of a signal in a DC solution.
     *
     * @param array $solved result of dc_simulator::solve()
     * @param string $spec v:ID, i:ID, p:ID, n:ID:PIN or semi:ID:KEY
     * @return float|int|null
     */
    private static function dc_value(array $solved, string $spec) {
        $parts = explode(':', $spec);
        $id = $parts[1] ?? '';
        if ($parts[0] === 'semi') {
            $value = $solved['semis'][$id][$parts[2] ?? ''] ?? null;
        } else if ($parts[0] === 'n') {
            $value = $solved['pinVoltages'][$id . ':' . ($parts[2] ?? '')] ?? null;
        } else {
            $value = $solved[['v' => 'voltages', 'i' => 'currents', 'p' => 'powers'][$parts[0]]][$id] ?? null;
        }
        return is_int($value) || is_float($value) ? $value : null;
    }

    /**
     * Are the recorded values of a row the ones the solver gives for its settings?
     *
     * @param array $row row of the table of the student
     * @param array $table columns of that table
     * @param array $check check definition
     * @param array $circuit validated circuit of the student
     * @param array $template starting circuit of the question
     * @return bool
     */
    private static function row_correct(array $row, array $table, array $check, array $circuit, array $template): bool {
        $mine = is_array($row['set'] ?? null) ? self::row_circuit($circuit, $row['set'], $template) : null;
        if ($mine === null) {
            return false;
        }
        $solved = dc_simulator::solve($mine);
        if ($solved['status'] !== 'ok') {
            return false;
        }
        $hastol = isset($check['tolerance']) || isset($check['tolerancePct']);
        $allowed = $hastol ? $check : ['tolerancePct' => 5];
        foreach ($check['columns'] as $spec) {
            $at = array_search($spec, $table, true);
            $recorded = $at === false ? null : ($row['values'][$at] ?? null);
            $actual = self::dc_value($solved, $spec);
            if ($actual === null || !(is_int($recorded) || is_float($recorded))) {
                return false;
            }
            // Readings of zero have no percentage: a microvolt or microampere of difference is accepted.
            if (!self::within((float) $recorded, (float) $actual, $allowed, 0.0) && abs($recorded - $actual) > 1e-6) {
                return false;
            }
        }
        return true;
    }

    /**
     * Does a row have the settings of a required point?
     *
     * @param array $row row of the table
     * @param array $set required value by part id
     * @return bool
     */
    private static function row_matches(array $row, array $set): bool {
        foreach ($set as $id => $value) {
            $mine = $row['set'][$id] ?? null;
            if (!is_numeric($mine) || abs($mine - $value) > 1e-9 + 1e-6 * abs($value)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Run a table check: the measurement table of the student (meta.table) must hold correct readings, either at every
     * required point or at a number of different settings.
     *
     * @param array $check check definition
     * @param array $circuit validated circuit of the student
     * @param array $template starting circuit of the question
     * @return array ['score' => float, 'detail' => array]
     */
    private static function run_table_check(array $check, array $circuit, array $template): array {
        $table = $circuit['meta']['table'] ?? null;
        $columns = is_array($table) && is_array($table['columns'] ?? null) ? $table['columns'] : [];
        $rows = is_array($table) && is_array($table['rows'] ?? null) ? array_slice($table['rows'], 0, 100) : [];
        $correct = [];
        foreach ($rows as $row) {
            if (is_array($row) && self::row_correct($row, $columns, $check, $circuit, $template)) {
                $set = $row['set'];
                ksort($set);
                $correct[json_encode($set)] = $row;
            }
        }
        if (isset($check['points'])) {
            $total = count($check['points']);
            $passed = 0;
            foreach ($check['points'] as $point) {
                $passed += array_filter($correct, static fn($row) => self::row_matches($row, $point['set'])) ? 1 : 0;
            }
        } else {
            $total = $check['rows'];
            $passed = min($total, count($correct));
        }
        $score = $passed === $total ? 1.0 : (!empty($check['partial']) ? $passed / $total : 0.0);
        return ['score' => $score, 'detail' => ['key' => 'detail_table', 'a' => $passed . '/' . $total]];
    }

    /**
     * Does the reading of a meter in diode test mode match: a voltage within the tolerance, or `ol` for an open reading?
     *
     * @param array $readings readings of the ohmmeters by id
     * @param array $exp expectation
     * @param float $default absolute tolerance of the check
     * @return bool
     */
    private static function diode_reading_ok(array $readings, array $exp, float $default): bool {
        if (!array_key_exists($exp['node'], $readings)) {
            return false;
        }
        $value = $readings[$exp['node']];
        if ($exp['expected'] === 'ol') {
            return $value === null;
        }
        return $value !== null && self::within((float) $value, (float) $exp['expected'], $exp, $default);
    }

    /**
     * Run one check on a solved circuit.
     *
     * @param array $check check definition
     * @param array $circuit validated circuit
     * @param array $solved result of dc_simulator::solve()
     * @param int $count component count
     * @param array $template starting circuit of the question
     * @return array ['score' => float, 'detail' => array]
     */
    private static function run_check(array $check, array $circuit, array $solved, int $count, array $template = []): array {
        if ($check['type'] === 'predict') {
            return self::run_predict_check($check, $circuit, $solved, $template);
        }
        if ($check['type'] === 'diagnose') {
            return self::run_diagnose_check($check, $circuit, $template);
        }
        if ($check['type'] === 'max_parts') {
            $ok = $count <= $check['max'];
            return ['score' => $ok ? 1.0 : 0.0, 'detail' => ['key' => 'detail_parts', 'a' => $count . '/' . $check['max']]];
        }
        if ($check['type'] === 'allowed_parts' || $check['type'] === 'forbidden_parts') {
            $used = [];
            foreach ($circuit['nodes'] as $node) {
                if (self::is_drawing_only($node)) {
                    continue;
                }
                $listed = in_array($node['type'], $check['types'], true);
                if (($check['type'] === 'allowed_parts') !== $listed) {
                    $used[$node['type']] = true;
                }
            }
            $bad = implode(', ', array_keys($used));
            return [
                'score' => $used ? 0.0 : 1.0,
                'detail' => $used ? ['key' => 'detail_types_bad', 'a' => $bad] : ['key' => 'detail_types_ok', 'a' => ''],
            ];
        }
        if ($check['type'] === 'tran_measure') {
            return self::run_tran_check($check, $circuit);
        }
        if ($check['type'] === 'ac_measure') {
            return self::run_ac_check($check, $circuit);
        }
        if ($check['type'] === 'dc_sweep_measure') {
            return self::run_sweep_check($check, $circuit);
        }
        if ($check['type'] === 'table') {
            return self::run_table_check($check, $circuit, $template);
        }
        if ($solved['status'] !== 'ok') {
            return ['score' => 0.0, 'detail' => ['key' => 'detail_' . $solved['status'], 'a' => '']];
        }
        $defaulttol = isset($check['tolerance']) && is_numeric($check['tolerance']) ? (float) $check['tolerance'] : 0.01;
        $exps = $check['expectations'] ?? [];
        $passed = 0;
        foreach ($exps as $exp) {
            $id = $exp['node'];
            $metric = $exp['metric'];
            $ok = false;
            $numeric = [
                'voltage' => 'voltages', 'current' => 'currents', 'power' => 'powers',
                'resistance' => 'resistances', 'pin_voltage' => 'pinVoltages',
            ];
            if (isset($numeric[$metric])) {
                $table = $solved[$numeric[$metric]];
                $ok = isset($table[$id]) && self::within($table[$id], (float) $exp['expected'], $exp, $defaulttol);
            } else if ($metric === 'diode_test') {
                $ok = self::diode_reading_ok($solved['resistances'], $exp, $defaulttol);
            } else if ($metric === 'led_lit' && isset($solved['leds'][$id])) {
                $ok = $solved['leds'][$id]['lit'] === (bool) $exp['expected'];
            } else if ($metric === 'led_safe' && isset($solved['leds'][$id])) {
                $ok = (!$solved['leds'][$id]['overcurrent']) === (bool) $exp['expected'];
            } else if ($metric === 'fuse_blown' && isset($solved['fuses'][$id])) {
                $ok = $solved['fuses'][$id]['blown'] === (bool) $exp['expected'];
            } else if ($metric === 'lamp_lit' && isset($solved['lamps'][$id])) {
                $ok = ($solved['lamps'][$id]['brightness'] > 0.01) === (bool) $exp['expected'];
            } else if ($metric === 'lamp_safe' && isset($solved['lamps'][$id])) {
                $ok = (!$solved['lamps'][$id]['overload']) === (bool) $exp['expected'];
            } else if ($metric === 'region' && isset($solved['semis'][$id]['region'])) {
                $ok = $solved['semis'][$id]['region'] === (string) $exp['expected'];
            } else if ($metric === 'opamp_state' && isset($solved['opamps'][$id]['state'])) {
                $ok = $solved['opamps'][$id]['state'] === (string) $exp['expected'];
            } else if ($metric === 'regulator_state' && isset($solved['regulators'][$id]['state'])) {
                $ok = $solved['regulators'][$id]['state'] === (string) $exp['expected'];
            } else if ($metric === 'thyristor_state' && isset($solved['thyristors'][$id]['state'])) {
                $ok = $solved['thyristors'][$id]['state'] === (string) $exp['expected'];
            } else if (in_array($metric, self::INSTRUMENT_METRICS, true)) {
                $value = self::instrument_value($circuit, $solved, $id, $metric);
                $ok = $value !== null && self::within($value, (float) $exp['expected'], $exp, $defaulttol);
            } else if ($metric === 'semi_value') {
                [$part, $key] = array_pad(explode(':', $id, 2), 2, '');
                $value = $solved['semis'][$part][$key] ?? null;
                $ok = is_numeric($value) && self::within((float) $value, (float) $exp['expected'], $exp, $defaulttol);
            }
            $passed += $ok ? 1 : 0;
        }
        $total = count($exps);
        $score = $total === 0 ? 0.0 : ($passed === $total ? 1.0 : (!empty($check['partial']) ? $passed / $total : 0.0));
        return ['score' => $score, 'detail' => ['key' => 'detail_measures', 'a' => $passed . '/' . $total]];
    }
}
