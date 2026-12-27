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

namespace qtype_electrolab;

use qtype_electrolab\local\verifier;

/**
 * Unit tests of the server-side verifier: grading, partial credit, anti-tampering and limits.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_electrolab\local\verifier
 */
final class verifier_test extends \basic_testcase {
    /**
     * Template of an LED circuit: source, LED and ground are locked, the student adds a resistor and the wires.
     *
     * @return array circuit
     */
    private function template(): array {
        return [
            'schema' => 'electrolab-v1',
            'meta' => ['title' => 'LED'],
            'nodes' => [
                ['id' => 'v1', 'type' => 'VOLTAGE_SOURCE', 'locked' => true, 'props' => ['voltage' => 5]],
                ['id' => 'd1', 'type' => 'LED', 'locked' => true, 'props' => ['vf' => 2, 'rOn' => 20, 'maxCurrent' => 0.03]],
                ['id' => 'gnd', 'type' => 'GROUND', 'locked' => true],
                ['id' => 's1', 'type' => 'SWITCH', 'locked' => true, 'props' => ['closed' => 1]],
            ],
            'wires' => [],
        ];
    }

    /**
     * The right answer: a 150 Ohm resistor in series with the LED.
     *
     * @param float $resistance value of the series resistor
     * @return array circuit
     */
    private function answer(float $resistance = 150): array {
        $good = $this->template();
        $good['nodes'][] = ['id' => 'r1', 'type' => 'RESISTOR', 'props' => ['resistance' => $resistance]];
        $good['wires'] = [
            ['id' => 'w1', 'from' => 'v1:p', 'to' => 'r1:a'],
            ['id' => 'w2', 'from' => 'r1:b', 'to' => 'd1:a'],
            ['id' => 'w3', 'from' => 'd1:k', 'to' => 'v1:n'],
            ['id' => 'w4', 'from' => 'v1:n', 'to' => 'gnd:gnd'],
        ];
        return $good;
    }

    /**
     * The measurement check of the LED question.
     *
     * @param bool $partial score by the share of correct measurements
     * @return array checks
     */
    private function checks(bool $partial = true): array {
        return [[
            'type' => 'dc_measure',
            'partial' => $partial,
            'expectations' => [
                ['node' => 'd1', 'metric' => 'led_lit', 'expected' => true],
                ['node' => 'd1', 'metric' => 'led_safe', 'expected' => true],
                ['node' => 'v1', 'metric' => 'current', 'expected' => 0.017647, 'tolerance' => 0.002],
            ],
        ]];
    }

    /**
     * Ohm's law, LED safety and partial credit.
     */
    public function test_measurement_grading(): void {
        $template = $this->template();
        $checks = $this->checks();
        $this->assertNull(verifier::validate_checks($checks, $template));

        $rep = verifier::grade($template, $checks, json_encode($this->answer()));
        $this->assertNull($rep['error']);
        $this->assertEquals(1.0, $rep['fraction']);
        $this->assertEquals(5, $rep['parts']);

        // No resistor: lit, not safe, current 0.15 A: one of three measurements is right.
        $over = $template;
        $over['wires'] = [
            ['id' => 'w1', 'from' => 'v1:p', 'to' => 'd1:a'],
            ['id' => 'w2', 'from' => 'd1:k', 'to' => 'v1:n'],
            ['id' => 'w3', 'from' => 'v1:n', 'to' => 'gnd:gnd'],
        ];
        $rep = verifier::grade($template, $checks, json_encode($over));
        $this->assertEqualsWithDelta(1 / 3, $rep['fraction'], 0.001);

        // Without partial credit the same answer scores nothing.
        $rep = verifier::grade($template, $this->checks(false), json_encode($over));
        $this->assertEquals(0.0, $rep['fraction']);
    }

    /**
     * A circuit without ground or with a short circuit scores nothing and says why.
     */
    public function test_unsolvable_circuit(): void {
        $template = $this->template();
        $short = $this->answer();
        $short['wires'][] = ['id' => 'w5', 'from' => 'v1:p', 'to' => 'v1:n'];
        $rep = verifier::grade($template, $this->checks(), json_encode($short));
        $this->assertEquals(0.0, $rep['fraction']);
        $this->assertSame('detail_short_circuit', $rep['results'][0]['detail']['key']);
        $noground = $this->answer();
        $noground['wires'] = array_slice($noground['wires'], 0, 3);
        $noground['nodes'] = array_values(array_filter($noground['nodes'], static fn($n) => $n['id'] !== 'gnd'));
        unset($template['nodes'][2]['locked']);
        $rep = verifier::grade($template, $this->checks(), json_encode($noground));
        $this->assertSame('detail_no_ground', $rep['results'][0]['detail']['key']);
    }

    /**
     * Anti-tampering: locked components and wires must stay as the teacher made them.
     */
    public function test_locked_parts(): void {
        $template = $this->template();
        $template['wires'] = [['id' => 'w4', 'from' => 'v1:n', 'to' => 'gnd:gnd', 'locked' => true]];
        $checks = $this->checks();

        $tampered = $this->answer();
        $tampered['nodes'][0]['props']['voltage'] = 3;
        $rep = verifier::grade($template, $checks, json_encode($tampered));
        $this->assertSame('error_locked_node', $rep['error']['key']);

        $removed = $this->answer();
        $removed['nodes'] = array_values(array_filter($removed['nodes'], static fn($n) => $n['id'] !== 'd1'));
        $removed['wires'] = [['id' => 'w4', 'from' => 'v1:n', 'to' => 'gnd:gnd']];
        $rep = verifier::grade($template, $checks, json_encode($removed));
        $this->assertSame('error_locked_node', $rep['error']['key']);

        $unwired = $this->answer();
        $unwired['wires'] = array_slice($unwired['wires'], 0, 3);
        $rep = verifier::grade($template, $checks, json_encode($unwired));
        $this->assertSame('error_locked_wire', $rep['error']['key']);

        $this->assertNull(verifier::grade($template, $checks, json_encode($this->answer()))['error']);
    }

    /**
     * The switch position is runtime state and may differ from the locked template.
     */
    public function test_locked_switch_may_be_toggled(): void {
        $template = $this->template();
        $answer = $this->answer();
        $answer['nodes'][3]['props']['closed'] = 0;
        $this->assertNull(verifier::grade($template, $this->checks(), json_encode($answer))['error']);
    }

    /**
     * A question can limit the component types.
     */
    public function test_allowed_types_constraint(): void {
        $template = $this->template();
        $template['constraints'] = ['allowedTypes' => ['VOLTAGE_SOURCE', 'LED', 'GROUND', 'SWITCH']];
        $rep = verifier::grade($template, $this->checks(), json_encode($this->answer()));
        $this->assertSame('error_forbidden_type', $rep['error']['key']);
        $this->assertSame('RESISTOR', $rep['error']['a']);
    }

    /**
     * Invalid JSON, wrong schema, unknown types and oversized answers are rejected without grading.
     */
    public function test_invalid_circuit_and_size_limit(): void {
        $template = $this->template();
        $rep = verifier::grade($template, $this->checks(), 'not json');
        $this->assertSame('error_circuit', $rep['error']['key']);
        $this->assertEquals(0.0, $rep['fraction']);
        $bad = $this->answer();
        $bad['nodes'][] = ['id' => 'x', 'type' => 'AND'];
        $rep = verifier::grade($template, $this->checks(), json_encode($bad));
        $this->assertSame('unknown_type', $rep['error']['a']);
        $rep = verifier::grade($template, $this->checks(), str_repeat(' ', 262145));
        $this->assertSame('error_answer_size', $rep['error']['key']);
    }

    /**
     * Structural checks: number of components and allowed or forbidden types.
     */
    public function test_structural_checks(): void {
        $template = $this->template();
        $answer = json_encode($this->answer());
        $max = verifier::grade($template, [['type' => 'max_parts', 'max' => 5]], $answer);
        $this->assertEquals(1.0, $max['fraction']);
        $max = verifier::grade($template, [['type' => 'max_parts', 'max' => 4]], $answer);
        $this->assertEquals(0.0, $max['fraction']);
        $allowed = ['type' => 'allowed_parts', 'types' => ['VOLTAGE_SOURCE', 'LED', 'GROUND', 'SWITCH', 'RESISTOR']];
        $this->assertEquals(1.0, verifier::grade($template, [$allowed], $answer)['fraction']);
        $allowed['types'] = ['VOLTAGE_SOURCE', 'LED', 'GROUND', 'SWITCH'];
        $rep = verifier::grade($template, [$allowed], $answer);
        $this->assertEquals(0.0, $rep['fraction']);
        $this->assertSame('RESISTOR', $rep['results'][0]['detail']['a']);
        $check = ['type' => 'forbidden_parts', 'types' => ['RESISTOR']];
        $this->assertEquals(0.0, verifier::grade($template, [$check], $answer)['fraction']);
        $check = ['type' => 'forbidden_parts', 'types' => ['AMMETER']];
        $this->assertEquals(1.0, verifier::grade($template, [$check], $answer)['fraction']);
    }

    /**
     * Weights decide how much each check counts.
     */
    public function test_partial_credit_by_weight(): void {
        $template = $this->template();
        $checks = [
            ['type' => 'max_parts', 'max' => 5, 'weight' => 3],
            ['type' => 'max_parts', 'max' => 1, 'weight' => 1],
        ];
        $rep = verifier::grade($template, $checks, json_encode($this->answer()));
        $this->assertEqualsWithDelta(0.75, $rep['fraction'], 1e-9);
    }

    /**
     * The teacher's checks are validated when the question is saved.
     */
    public function test_validate_checks(): void {
        $template = $this->template();
        $this->assertSame('error_checks_json', verifier::validate_checks('x')['key']);
        $this->assertSame('error_check_type', verifier::validate_checks([['type' => 'truth_table']])['key']);
        $bad = [['type' => 'max_parts', 'max' => 1, 'weight' => 0]];
        $this->assertSame('error_check_weight', verifier::validate_checks($bad)['key']);
        $this->assertSame('error_check_params', verifier::validate_checks([['type' => 'max_parts', 'max' => 'x']])['key']);
        $this->assertSame('error_check_params', verifier::validate_checks([['type' => 'allowed_parts', 'types' => 'x']])['key']);
        $this->assertSame('error_check_params', verifier::validate_checks([['type' => 'dc_measure', 'expectations' => []]])['key']);
        $unknown = [['type' => 'dc_measure', 'expectations' => [['node' => 'zz', 'metric' => 'voltage', 'expected' => 1]]]];
        $this->assertSame('error_check_node', verifier::validate_checks($unknown, $template)['key']);
        $this->assertNull(verifier::validate_checks($unknown));
        $this->assertNull(verifier::validate_checks($this->checks(), $template));
    }
    /**
     * Phase A metrics: power with a percentage tolerance, pin voltage, fuse and lamp states, adjustable wiper.
     */
    public function test_phase_a_metrics(): void {
        $template = [
            'schema' => 'electrolab-v1',
            'nodes' => [
                ['id' => 'v1', 'type' => 'VOLTAGE_SOURCE', 'locked' => true, 'props' => ['voltage' => 12]],
                ['id' => 'f1', 'type' => 'FUSE', 'locked' => true, 'props' => ['ratedCurrent' => 0.5]],
                ['id' => 'l1', 'type' => 'LAMP', 'locked' => true, 'props' => ['resistance' => 60, 'ratedPower' => 2.4]],
                ['id' => 'rv1', 'type' => 'POTENTIOMETER', 'locked' => true, 'props' => ['resistance' => 1000, 'position' => 0.5]],
                ['id' => 'gnd', 'type' => 'GROUND', 'locked' => true],
            ],
            'wires' => [],
        ];
        $answer = $template;
        $answer['wires'] = [
            ['id' => 'w1', 'from' => 'v1:p', 'to' => 'f1:a'],
            ['id' => 'w2', 'from' => 'f1:b', 'to' => 'l1:a'],
            ['id' => 'w3', 'from' => 'l1:b', 'to' => 'v1:n'],
            ['id' => 'w4', 'from' => 'v1:n', 'to' => 'gnd:gnd'],
            ['id' => 'w5', 'from' => 'v1:p', 'to' => 'rv1:a'],
            ['id' => 'w6', 'from' => 'rv1:b', 'to' => 'gnd:gnd'],
        ];
        $checks = [[
            'type' => 'dc_measure',
            'expectations' => [
                ['node' => 'l1', 'metric' => 'power', 'expected' => 2.4, 'tolerancePct' => 1],
                ['node' => 'rv1:w', 'metric' => 'pin_voltage', 'expected' => 6, 'tolerance' => 0.01],
                ['node' => 'f1', 'metric' => 'fuse_blown', 'expected' => false],
                ['node' => 'l1', 'metric' => 'lamp_lit', 'expected' => true],
                ['node' => 'l1', 'metric' => 'lamp_safe', 'expected' => true],
            ],
        ]];
        $this->assertNull(verifier::validate_checks($checks, $template));
        $rep = verifier::grade($template, $checks, json_encode($answer));
        $this->assertNull($rep['error']);
        $this->assertEquals(1.0, $rep['fraction']);

        // The wiper is runtime state: moving it is not tampering, and the grade follows the new position.
        $answer['nodes'][3]['props']['position'] = 0.25;
        $rep = verifier::grade($template, $checks, json_encode($answer));
        $this->assertNull($rep['error']);
        $this->assertEquals(0.0, $rep['fraction']);

        // Ohmmeter: Thevenin resistance with the sources zeroed (R1 600 parallel R2 300 = 200 ohm).
        $ohm = [
            'schema' => 'electrolab-v1',
            'nodes' => [
                ['id' => 'v1', 'type' => 'VOLTAGE_SOURCE', 'locked' => true, 'props' => ['voltage' => 12]],
                ['id' => 'r1', 'type' => 'RESISTOR', 'locked' => true, 'props' => ['resistance' => 600]],
                ['id' => 'r2', 'type' => 'RESISTOR', 'locked' => true, 'props' => ['resistance' => 300]],
                ['id' => 'om1', 'type' => 'OHMMETER'],
                ['id' => 'gnd', 'type' => 'GROUND', 'locked' => true],
            ],
            'wires' => [],
        ];
        $ohmanswer = $ohm;
        $ohmanswer['wires'] = [
            ['id' => 'w1', 'from' => 'v1:p', 'to' => 'r1:a'],
            ['id' => 'w2', 'from' => 'r1:b', 'to' => 'r2:a'],
            ['id' => 'w3', 'from' => 'r2:b', 'to' => 'v1:n'],
            ['id' => 'w4', 'from' => 'v1:n', 'to' => 'gnd:gnd'],
            ['id' => 'w5', 'from' => 'r2:a', 'to' => 'om1:p'],
            ['id' => 'w6', 'from' => 'r2:b', 'to' => 'om1:n'],
        ];
        $ohmchecks = [['type' => 'dc_measure', 'expectations' => [
            ['node' => 'om1', 'metric' => 'resistance', 'expected' => 200, 'tolerancePct' => 1],
        ]]];
        $this->assertNull(verifier::validate_checks($ohmchecks, $ohm));
        $this->assertEquals(1.0, verifier::grade($ohm, $ohmchecks, json_encode($ohmanswer))['fraction']);
        $ohmchecks[0]['expectations'][0]['expected'] = 450;
        $this->assertEquals(0.0, verifier::grade($ohm, $ohmchecks, json_encode($ohmanswer))['fraction']);

        $bad = [['type' => 'dc_measure', 'expectations' => [
            ['node' => 'l1', 'metric' => 'power', 'expected' => 2.4, 'tolerancePct' => -1],
        ]]];
        $this->assertSame('error_check_params', verifier::validate_checks($bad)['key']);
    }

    /**
     * Phase S metrics: operating region and a semiconductor operating-point value.
     */
    public function test_semiconductor_metrics(): void {
        $template = [
            'schema' => 'electrolab-v1',
            'nodes' => [
                ['id' => 'v1', 'type' => 'VOLTAGE_SOURCE', 'locked' => true, 'props' => ['voltage' => 5]],
                ['id' => 'r1', 'type' => 'RESISTOR', 'locked' => true, 'props' => ['resistance' => 330]],
                ['id' => 'd1', 'type' => 'DIODE', 'locked' => true,
                    'props' => ['is' => 2.52e-9, 'n' => 1.752, 'maxCurrent' => 0.2, 'temp' => 27]],
                ['id' => 'gnd', 'type' => 'GROUND', 'locked' => true],
            ],
            'wires' => [],
        ];
        $answer = $template;
        $answer['wires'] = [
            ['id' => 'w1', 'from' => 'v1:p', 'to' => 'r1:a'],
            ['id' => 'w2', 'from' => 'r1:b', 'to' => 'd1:a'],
            ['id' => 'w3', 'from' => 'd1:k', 'to' => 'v1:n'],
            ['id' => 'w4', 'from' => 'v1:n', 'to' => 'gnd:gnd'],
        ];
        $checks = [[
            'type' => 'dc_measure',
            'expectations' => [
                ['node' => 'd1', 'metric' => 'region', 'expected' => 'forward'],
                ['node' => 'd1', 'metric' => 'voltage', 'expected' => 0.7, 'tolerance' => 0.05],
            ],
        ]];
        $this->assertNull(verifier::validate_checks($checks, $template));
        $this->assertEquals(1.0, verifier::grade($template, $checks, json_encode($answer))['fraction']);
        $checks[0]['expectations'][0]['expected'] = 'reverse';
        $this->assertEquals(0.0, verifier::grade($template, $checks, json_encode($answer))['fraction']);
    }

    /**
     * Phase D checks: the student chooses the feedback resistor of an inverting amplifier; the check measures the output
     * voltage and whether the op-amp stays out of saturation.
     */
    public function test_opamp_metrics(): void {
        $template = [
            'schema' => 'electrolab-v1',
            'nodes' => [
                ['id' => 'v1', 'type' => 'VOLTAGE_SOURCE', 'locked' => true, 'props' => ['voltage' => 1]],
                ['id' => 'r1', 'type' => 'RESISTOR', 'locked' => true, 'props' => ['resistance' => 1000]],
                ['id' => 'u1', 'type' => 'OPAMP', 'locked' => true, 'props' => []],
                ['id' => 'gnd', 'type' => 'GROUND', 'locked' => true],
            ],
            'wires' => [],
        ];
        $answer = $template;
        $answer['nodes'][] = ['id' => 'r2', 'type' => 'RESISTOR', 'props' => ['resistance' => 10000]];
        $answer['wires'] = [
            ['id' => 'w1', 'from' => 'v1:p', 'to' => 'r1:a'],
            ['id' => 'w2', 'from' => 'r1:b', 'to' => 'u1:inn'],
            ['id' => 'w3', 'from' => 'r2:a', 'to' => 'u1:inn'],
            ['id' => 'w4', 'from' => 'r2:b', 'to' => 'u1:out'],
            ['id' => 'w5', 'from' => 'u1:inp', 'to' => 'gnd:gnd'],
            ['id' => 'w6', 'from' => 'v1:n', 'to' => 'gnd:gnd'],
        ];
        $checks = [[
            'type' => 'dc_measure',
            'expectations' => [
                ['node' => 'u1', 'metric' => 'voltage', 'expected' => -10, 'tolerancePct' => 2],
                ['node' => 'u1', 'metric' => 'opamp_state', 'expected' => 'linear'],
            ],
        ]];
        $this->assertNull(verifier::validate_checks($checks, $template));
        $this->assertEquals(1.0, verifier::grade($template, $checks, json_encode($answer))['fraction']);
        // A feedback resistor of 100 kOhm asks for -100 V: the output stops at the rail.
        $answer['nodes'][4]['props']['resistance'] = 100000;
        $this->assertEquals(0.0, verifier::grade($template, $checks, json_encode($answer))['fraction']);
    }

    /**
     * Phase B checks: the student chooses the resistor of an RC circuit; the check measures the waveform.
     */
    public function test_transient_measures(): void {
        $template = [
            'schema' => 'electrolab-v1',
            'nodes' => [
                ['id' => 'v1', 'type' => 'VOLTAGE_SOURCE', 'locked' => true, 'props' => ['voltage' => 5]],
                ['id' => 'c1', 'type' => 'CAPACITOR', 'locked' => true, 'props' => ['capacitance' => 1e-6]],
                ['id' => 'gnd', 'type' => 'GROUND', 'locked' => true],
            ],
            'wires' => [],
        ];
        $answer = $template;
        $answer['nodes'][] = ['id' => 'r1', 'type' => 'RESISTOR', 'props' => ['resistance' => 1000]];
        $answer['wires'] = [
            ['id' => 'w1', 'from' => 'v1:p', 'to' => 'r1:a'],
            ['id' => 'w2', 'from' => 'r1:b', 'to' => 'c1:a'],
            ['id' => 'w3', 'from' => 'c1:b', 'to' => 'v1:n'],
            ['id' => 'w4', 'from' => 'v1:n', 'to' => 'gnd:gnd'],
        ];
        $checks = [[
            'type' => 'tran_measure',
            'run' => ['tstop' => 0.01, 'dt' => 1e-5, 'method' => 'trap', 'ic' => 'zero'],
            'expectations' => [
                ['signal' => 'v:c1', 'measure' => 'at', 'time' => 0.001, 'expected' => 3.16, 'tolerance' => 0.05],
                ['signal' => 'v:c1', 'measure' => 'tau', 'expected' => 0.001, 'tolerancePct' => 5],
                ['signal' => 'i:c1', 'measure' => 'max', 'expected' => 0.005, 'tolerancePct' => 5],
            ],
        ]];
        $this->assertNull(verifier::validate_checks($checks, $template));
        $rep = verifier::grade($template, $checks, json_encode($answer));
        $this->assertNull($rep['error']);
        $this->assertEquals(1.0, $rep['fraction']);

        // A 10 kOhm resistor is ten times too slow.
        $answer['nodes'][3]['props']['resistance'] = 10000;
        $this->assertEquals(0.0, verifier::grade($template, $checks, json_encode($answer))['fraction']);

        $bad = $checks;
        $bad[0]['run']['dt'] = 0;
        $this->assertSame('error_check_params', verifier::validate_checks($bad, $template)['key']);
        $bad = $checks;
        $bad[0]['expectations'][0]['signal'] = 'v:zz';
        $this->assertSame('error_check_node', verifier::validate_checks($bad, $template)['key']);
        $bad = $checks;
        $bad[0]['expectations'][0]['measure'] = 'at';
        unset($bad[0]['expectations'][0]['time']);
        $this->assertSame('error_check_params', verifier::validate_checks($bad, $template)['key']);
    }

    /**
     * Phase T checks: the student connects a three-phase load to a fixed source; the checks read line and phase values
     * and the power.
     */
    public function test_three_phase_measures(): void {
        $template = [
            'schema' => 'electrolab-v1',
            'nodes' => [
                ['id' => 's', 'type' => 'THREE_PHASE_SOURCE', 'locked' => true, 'props' => ['vline' => 400, 'frequency' => 50]],
                ['id' => 'gnd', 'type' => 'GROUND', 'locked' => true],
            ],
            'wires' => [['id' => 'w0', 'from' => 's:n', 'to' => 'gnd:gnd', 'locked' => true]],
        ];
        $answer = $template;
        $answer['nodes'][] = ['id' => 'l', 'type' => 'THREE_PHASE_LOAD', 'props' => ['resistance' => 100]];
        $answer['wires'] = array_merge($answer['wires'], [
            ['id' => 'w1', 'from' => 's:a', 'to' => 'l:a'],
            ['id' => 'w2', 'from' => 's:b', 'to' => 'l:b'],
            ['id' => 'w3', 'from' => 's:c', 'to' => 'l:c'],
        ]);
        $checks = [[
            'type' => 'ac_measure',
            'run' => ['frequency' => 50],
            'expectations' => [
                ['signal' => 'v:s:ab', 'measure' => 'rms', 'expected' => 400, 'tolerancePct' => 1],
                ['signal' => 'v:s:a', 'measure' => 'rms', 'expected' => 230.94, 'tolerancePct' => 1],
                ['signal' => 'i:s:a', 'measure' => 'rms', 'expected' => 2.309, 'tolerancePct' => 1],
                ['signal' => 'i:s:n', 'measure' => 'mag', 'expected' => 0, 'tolerance' => 0.01],
                ['signal' => 'p:s:total', 'measure' => 'p', 'expected' => 1600, 'tolerancePct' => 1],
                ['signal' => 'p:s:total', 'measure' => 'pf', 'expected' => 1, 'tolerance' => 0.01],
            ],
        ]];
        $this->assertNull(verifier::validate_checks($checks, $template));
        $rep = verifier::grade($template, $checks, json_encode($answer));
        $this->assertNull($rep['error']);
        $this->assertEquals(1.0, $rep['fraction']);

        // The load in delta draws three times the power.
        $answer['nodes'][2]['props']['delta'] = 1;
        $this->assertEquals(0.0, verifier::grade($template, $checks, json_encode($answer))['fraction']);
    }

    /**
     * Phase C checks: the student chooses the capacitor of an RC low-pass; the checks measure phasors and the sweep.
     */
    public function test_ac_measures(): void {
        $template = [
            'schema' => 'electrolab-v1',
            'nodes' => [
                ['id' => 'g1', 'type' => 'WAVE_SOURCE', 'locked' => true, 'props' => ['amplitude' => 5, 'frequency' => 1591.55]],
                ['id' => 'c1', 'type' => 'CAPACITOR', 'locked' => true, 'props' => ['capacitance' => 1e-7]],
                ['id' => 'gnd', 'type' => 'GROUND', 'locked' => true],
            ],
            'wires' => [],
        ];
        $answer = $template;
        $answer['nodes'][] = ['id' => 'r1', 'type' => 'RESISTOR', 'props' => ['resistance' => 1000]];
        $answer['wires'] = [
            ['id' => 'w1', 'from' => 'g1:p', 'to' => 'r1:a'],
            ['id' => 'w2', 'from' => 'r1:b', 'to' => 'c1:a'],
            ['id' => 'w3', 'from' => 'c1:b', 'to' => 'g1:n'],
            ['id' => 'w4', 'from' => 'g1:n', 'to' => 'gnd:gnd'],
        ];
        $checks = [[
            'type' => 'ac_measure',
            'run' => ['frequency' => 1591.55],
            'expectations' => [
                ['signal' => 'v:c1', 'measure' => 'mag', 'expected' => 3.5355, 'tolerancePct' => 1],
                ['signal' => 'v:c1', 'measure' => 'rms', 'expected' => 2.5, 'tolerancePct' => 1],
                ['signal' => 'v:c1', 'measure' => 'deg', 'expected' => -45, 'tolerance' => 1],
                ['signal' => 'z:c1', 'measure' => 'im', 'expected' => -1000, 'tolerancePct' => 1],
                ['signal' => 'p:g1', 'measure' => 'pf', 'expected' => 0.7071, 'tolerancePct' => 1],
            ],
        ], [
            'type' => 'ac_measure',
            'run' => ['type' => 'sweep', 'fstart' => 10, 'fstop' => 100000, 'perDecade' => 40, 'out' => 'v:c1'],
            'expectations' => [
                ['measure' => 'f3db', 'expected' => 1591.5, 'tolerancePct' => 3],
                ['measure' => 'db', 'at' => 15915, 'expected' => -20.04, 'tolerance' => 0.3],
                ['measure' => 'phase', 'at' => 1591.5, 'expected' => -45, 'tolerance' => 1.5],
            ],
        ]];
        $this->assertNull(verifier::validate_checks($checks, $template));
        $rep = verifier::grade($template, $checks, json_encode($answer));
        $this->assertNull($rep['error']);
        $this->assertEquals(1.0, $rep['fraction']);

        // A 10 kOhm resistor puts the cutoff at 159 Hz.
        $answer['nodes'][3]['props']['resistance'] = 10000;
        $this->assertEquals(0.0, verifier::grade($template, $checks, json_encode($answer))['fraction']);

        $bad = $checks;
        $bad[0]['run']['frequency'] = 0;
        $this->assertSame('error_check_params', verifier::validate_checks($bad, $template)['key']);
        $bad = $checks;
        $bad[0]['expectations'][0]['signal'] = 'v:zz';
        $this->assertSame('error_check_node', verifier::validate_checks($bad, $template)['key']);
        $bad = $checks;
        $bad[0]['expectations'][0]['measure'] = 'p';
        $this->assertSame('error_check_params', verifier::validate_checks($bad, $template)['key']);
        $bad = $checks;
        unset($bad[1]['expectations'][1]['at']);
        $this->assertSame('error_check_params', verifier::validate_checks($bad, $template)['key']);
    }

    /**
     * A divider of two 1 kOhm resistors on 10 V with a voltmeter across the second one. R1 carries the fault.
     *
     * @param array|null $fault fault of R1
     * @param array $meta meta of the circuit
     * @return array circuit
     */
    private function divider(?array $fault, array $meta = []): array {
        $r1 = ['id' => 'r1', 'type' => 'RESISTOR', 'props' => ['resistance' => 1000]];
        if ($fault !== null) {
            $r1['fault'] = $fault;
            $r1['hidden'] = true;
        }
        return [
            'schema' => 'electrolab-v1',
            'meta' => $meta,
            'nodes' => [
                ['id' => 'v1', 'type' => 'VOLTAGE_SOURCE', 'locked' => true, 'props' => ['voltage' => 10]],
                $r1,
                ['id' => 'r2', 'type' => 'RESISTOR', 'props' => ['resistance' => 1000]],
                ['id' => 'vm1', 'type' => 'VOLTMETER'],
                ['id' => 'gnd', 'type' => 'GROUND', 'locked' => true],
            ],
            'wires' => [
                ['id' => 'w1', 'from' => 'v1:p', 'to' => 'r1:a'], ['id' => 'w2', 'from' => 'r1:b', 'to' => 'r2:a'],
                ['id' => 'w3', 'from' => 'r2:b', 'to' => 'gnd:gnd'], ['id' => 'w4', 'from' => 'v1:n', 'to' => 'gnd:gnd'],
                ['id' => 'w5', 'from' => 'vm1:p', 'to' => 'r2:a'], ['id' => 'w6', 'from' => 'vm1:n', 'to' => 'r2:b'],
            ],
        ];
    }

    /**
     * Fault diagnosis: the part and the kind of fault, partial credit, and a student cannot change the fault.
     */
    public function test_fault_diagnosis(): void {
        $template = $this->divider(['kind' => 'drift', 'factor' => 3], ['diagnose' => []]);
        $checks = [['type' => 'diagnose', 'partial' => true]];
        $this->assertNull(verifier::validate_checks($checks, $template));
        $this->assertSame('error_check_diagnose', verifier::validate_checks($checks, $this->divider(null))['key']);

        $answer = $template;
        $answer['meta']['diagnosis'] = ['part' => 'r1', 'kind' => 'high'];
        $this->assertEquals(1.0, verifier::grade($template, $checks, json_encode($answer))['fraction']);
        $answer['meta']['diagnosis'] = ['part' => 'r1', 'kind' => 'open'];
        $this->assertEquals(0.5, verifier::grade($template, $checks, json_encode($answer))['fraction']);
        $answer['meta']['diagnosis'] = ['part' => 'r2', 'kind' => 'high'];
        $this->assertEquals(0.0, verifier::grade($template, $checks, json_encode($answer))['fraction']);
        $answer['meta']['diagnosis'] = ['part' => 'r1'];
        $this->assertEquals(0.0, verifier::grade($template, $checks, json_encode($answer))['fraction']);

        // The kind of a drift below 1 is low, an open part is open.
        $low = $this->divider(['kind' => 'drift', 'factor' => 0.5]);
        $low['meta']['diagnosis'] = ['part' => 'r1', 'kind' => 'low'];
        $this->assertEquals(1.0, verifier::grade($low, $checks, json_encode($low))['fraction']);

        // The student removes the fault, changes the hidden value or puts a fault on another part.
        $cheat = $template;
        unset($cheat['nodes'][1]['fault']);
        $this->assertSame('error_locked_node', verifier::grade($template, $checks, json_encode($cheat))['error']['key']);
        $cheat = $template;
        $cheat['nodes'][1]['props']['resistance'] = 3000;
        $this->assertSame('error_locked_node', verifier::grade($template, $checks, json_encode($cheat))['error']['key']);
        $cheat = $template;
        $cheat['nodes'][2]['fault'] = ['kind' => 'open'];
        $this->assertSame('error_fault_forged', verifier::grade($template, $checks, json_encode($cheat))['error']['key']);
        $cheat = $this->divider(null);
        $cheat['nodes'][2]['fault'] = ['kind' => 'open'];
        $report = verifier::grade($this->divider(null), $checks, json_encode($cheat));
        $this->assertSame('error_fault_forged', $report['error']['key']);
    }

    /**
     * Predict then measure: the estimate is compared with the simulation of the circuit.
     */
    public function test_prediction_grading(): void {
        $meta = ['predict' => [
            ['id' => 'p1', 'label' => 'VM1', 'node' => 'vm1', 'metric' => 'voltage', 'unit' => 'V'],
            ['id' => 'p2', 'label' => 'V1', 'node' => 'v1', 'metric' => 'current', 'unit' => 'A'],
        ]];
        $template = $this->divider(null, $meta);
        $checks = [['type' => 'predict', 'partial' => true, 'items' => [['id' => 'p1'], ['id' => 'p2', 'tolerancePct' => 10]]]];
        $this->assertNull(verifier::validate_meta($template));
        $this->assertNull(verifier::validate_checks($checks, $template));

        $answer = $template;
        $answer['meta']['predictions'] = ['p1' => 5.1, 'p2' => 0.0052];
        $this->assertEquals(1.0, verifier::grade($template, $checks, json_encode($answer))['fraction']);
        $answer['meta']['predictions'] = ['p1' => 5.1, 'p2' => 0.01];
        $this->assertEquals(0.5, verifier::grade($template, $checks, json_encode($answer))['fraction']);
        $answer['meta']['predictions'] = ['p1' => 'x'];
        $this->assertEquals(0.0, verifier::grade($template, $checks, json_encode($answer))['fraction']);
        $answer['meta']['predictions'] = ['p1' => 6.0, 'p2' => 0.005];
        $loose = [['type' => 'predict', 'items' => [['id' => 'p1', 'tolerance' => 1.5]]]];
        $rep = verifier::grade($template, $loose, json_encode($answer));
        $this->assertEquals(1.0, $rep['fraction']);

        // The estimate is compared with the circuit of the student: with R1 at 1 MOhm the voltage is 10 mV and the current 10 uA.
        $broken = $template;
        $broken['nodes'][1]['props']['resistance'] = 1000000;
        $broken['meta']['predictions'] = ['p1' => 0.01, 'p2' => 0.0];
        $this->assertEquals(0.5, verifier::grade($template, $checks, json_encode($broken))['fraction']);

        $unknown = [['type' => 'predict', 'items' => [['id' => 'p9']]]];
        $this->assertSame('error_check_predict_item', verifier::validate_checks($unknown, $template)['key']);
        $empty = [['type' => 'predict', 'items' => []]];
        $this->assertSame('error_check_params', verifier::validate_checks($empty, $template)['key']);
        $bad = $template;
        $bad['meta']['predict'][0]['metric'] = 'luminosity';
        $this->assertSame('error_predict_meta', verifier::validate_meta($bad)['key']);
        $bad = $template;
        $bad['meta']['predict'][1]['node'] = 'zz';
        $this->assertSame('error_predict_meta', verifier::validate_meta($bad)['key']);
        $bad = $template;
        $bad['meta']['predict'][1]['id'] = 'p1';
        $this->assertSame('error_predict_meta', verifier::validate_meta($bad)['key']);
    }

    /**
     * The fault of the template acts on the solver used by the checks of a measurement question.
     */
    public function test_measurement_with_fault(): void {
        $template = $this->divider(['kind' => 'open']);
        $checks = [['type' => 'dc_measure', 'expectations' => [['node' => 'vm1', 'metric' => 'voltage', 'expected' => 0]]]];
        $this->assertEquals(1.0, verifier::grade($template, $checks, json_encode($template))['fraction']);
        $healthy = $this->divider(null);
        $this->assertEquals(0.0, verifier::grade($healthy, $checks, json_encode($healthy))['fraction']);
    }

    /**
     * A resistor of 1 kOhm on an adjustable source, for the sweep and table checks.
     *
     * @param array $meta meta of the circuit
     * @return array circuit
     */
    private function resistor(array $meta = []): array {
        return [
            'schema' => 'electrolab-v1', 'meta' => $meta,
            'nodes' => [
                ['id' => 'v1', 'type' => 'VOLTAGE_SOURCE', 'props' => ['voltage' => 5]],
                ['id' => 'r1', 'type' => 'RESISTOR', 'locked' => true, 'props' => ['resistance' => 1000]],
                ['id' => 'gnd', 'type' => 'GROUND'],
            ],
            'wires' => [
                ['id' => 'w1', 'from' => 'v1:p', 'to' => 'r1:a'],
                ['id' => 'w2', 'from' => 'r1:b', 'to' => 'v1:n'],
                ['id' => 'w3', 'from' => 'v1:n', 'to' => 'gnd:gnd'],
            ],
        ];
    }

    /**
     * Measurements on the curves of a DC sweep.
     */
    public function test_dc_sweep_grading(): void {
        $template = $this->resistor();
        $run = ['source' => 'v1', 'start' => 0, 'stop' => 10, 'step' => 1];
        $checks = [['type' => 'dc_sweep_measure', 'run' => $run, 'partial' => true, 'expectations' => [
            ['signal' => 'i:r1', 'measure' => 'at', 'at' => 2.5, 'expected' => 0.0025],
            ['signal' => 'i:r1', 'measure' => 'slope', 'at' => 4, 'expected' => 0.001],
            ['signal' => 'v:r1', 'x' => 'i:r1', 'measure' => 'crossing', 'level' => 6, 'expected' => 0.006],
            ['signal' => 'i:r1', 'measure' => 'max', 'expected' => 0.02],
        ]]];
        $this->assertNull(verifier::validate_checks($checks, $template));
        $report = verifier::grade($template, $checks, json_encode($template));
        $this->assertEqualsWithDelta(0.75, $report['fraction'], 0.001);
        $bad = $checks;
        $bad[0]['run']['source'] = 'r1';
        $this->assertSame('error_check_params', verifier::validate_checks($bad, $template)['key']);
        $bad = $checks;
        $bad[0]['expectations'][0] = ['signal' => 'i:r1', 'measure' => 'at', 'expected' => 1];
        $this->assertSame('error_check_params', verifier::validate_checks($bad, $template)['key']);
    }

    /**
     * The measurement table: correct readings at the required points, nothing for invented numbers.
     */
    public function test_table_grading(): void {
        $template = $this->resistor();
        $checks = [['type' => 'table', 'columns' => ['v:r1', 'i:r1'], 'partial' => true,
            'points' => [['set' => ['v1' => 2]], ['set' => ['v1' => 4]]]]];
        $this->assertNull(verifier::validate_checks($checks, $template));
        $rows = [
            ['set' => ['v1' => 2], 'values' => [0.002, 2]],
            ['set' => ['v1' => 4], 'values' => [0.004, 4]],
        ];
        // The student may order the columns differently.
        $answer = $this->resistor(['table' => ['columns' => ['i:r1', 'v:r1'], 'rows' => $rows]]);
        $this->assertEquals(1.0, verifier::grade($template, $checks, json_encode($answer))['fraction']);
        $answer['meta']['table']['rows'][1]['values'] = [0.007, 4];
        $this->assertEquals(0.5, verifier::grade($template, $checks, json_encode($answer))['fraction']);
        $this->assertEquals(0.0, verifier::grade($template, $checks, json_encode($template))['fraction']);

        // A number of different settings: the same point recorded twice counts once.
        $count = [['type' => 'table', 'columns' => ['v:r1'], 'rows' => 2, 'partial' => true]];
        $this->assertNull(verifier::validate_checks($count, $template));
        $answer['meta']['table'] = ['columns' => ['v:r1'], 'rows' => [
            ['set' => ['v1' => 3], 'values' => [3]], ['set' => ['v1' => 3], 'values' => [3]],
        ]];
        $this->assertEquals(0.5, verifier::grade($template, $count, json_encode($answer))['fraction']);

        // A row cannot change a locked value.
        $locked = $this->resistor();
        $locked['nodes'][0]['locked'] = true;
        $answer['nodes'][0]['locked'] = true;
        $this->assertEquals(0.0, verifier::grade($locked, $count, json_encode($answer))['fraction']);
        $empty = [['type' => 'table', 'columns' => []]];
        $this->assertSame('error_check_params', verifier::validate_checks($empty, $template)['key']);
    }

    /**
     * The diode test of a multimeter: a voltage for a conducting junction, ol for the reverse direction.
     */
    public function test_diode_test_grading(): void {
        $meter = static fn(string $plus, string $minus): array => [
            'schema' => 'electrolab-v1', 'meta' => [],
            'nodes' => [
                ['id' => 'om', 'type' => 'OHMMETER', 'props' => ['mode' => 1]],
                ['id' => 'q1', 'type' => 'NPN'],
                ['id' => 'gnd', 'type' => 'GROUND'],
            ],
            'wires' => [
                ['id' => 'w1', 'from' => 'om:p', 'to' => 'q1:' . $plus],
                ['id' => 'w2', 'from' => 'om:n', 'to' => 'q1:' . $minus],
                ['id' => 'w3', 'from' => 'q1:e', 'to' => 'gnd:gnd'],
            ],
        ];
        $voltage = [['type' => 'dc_measure', 'expectations' => [
            ['node' => 'om', 'metric' => 'diode_test', 'expected' => 0.7, 'tolerance' => 0.1],
        ]]];
        $open = [['type' => 'dc_measure', 'expectations' => [['node' => 'om', 'metric' => 'diode_test', 'expected' => 'ol']]]];
        $this->assertNull(verifier::validate_checks($voltage, $meter('b', 'e')));
        $forward = json_encode($meter('b', 'e'));
        $reverse = json_encode($meter('e', 'b'));
        $this->assertEquals(1.0, verifier::grade($meter('b', 'e'), $voltage, $forward)['fraction']);
        $this->assertEquals(0.0, verifier::grade($meter('b', 'e'), $open, $forward)['fraction']);
        $this->assertEquals(1.0, verifier::grade($meter('e', 'b'), $open, $reverse)['fraction']);
        $this->assertEquals(0.0, verifier::grade($meter('e', 'b'), $voltage, $reverse)['fraction']);
    }

    /**
     * Instrument values: the error of a meter with a class, the reading of an LCR meter and of a frequency counter.
     */
    public function test_instrument_grading(): void {
        $circuit = [
            'schema' => 'electrolab-v1', 'meta' => [],
            'nodes' => [
                ['id' => 'g1', 'type' => 'WAVE_SOURCE', 'props' => ['amplitude' => 5, 'frequency' => 500]],
                ['id' => 'r1', 'type' => 'RESISTOR'],
                ['id' => 'fc', 'type' => 'FREQ_COUNTER'],
                ['id' => 'v1', 'type' => 'VOLTAGE_SOURCE', 'props' => ['voltage' => 5]],
                ['id' => 'vm', 'type' => 'VOLTMETER', 'props' => ['range' => 10, 'class' => 1.5]],
                ['id' => 'lc', 'type' => 'LCR_METER'],
                ['id' => 'c1', 'type' => 'CAPACITOR', 'props' => ['capacitance' => 2.2e-6]],
                ['id' => 'gnd', 'type' => 'GROUND'],
            ],
            'wires' => [
                ['id' => 'w1', 'from' => 'g1:p', 'to' => 'r1:a'],
                ['id' => 'w2', 'from' => 'r1:b', 'to' => 'fc:p'],
                ['id' => 'w3', 'from' => 'fc:n', 'to' => 'gnd:gnd'],
                ['id' => 'w4', 'from' => 'g1:n', 'to' => 'gnd:gnd'],
                ['id' => 'w5', 'from' => 'v1:p', 'to' => 'vm:p'],
                ['id' => 'w6', 'from' => 'vm:n', 'to' => 'gnd:gnd'],
                ['id' => 'w7', 'from' => 'v1:n', 'to' => 'gnd:gnd'],
                ['id' => 'w8', 'from' => 'lc:p', 'to' => 'c1:a'],
                ['id' => 'w9', 'from' => 'c1:b', 'to' => 'lc:n'],
                ['id' => 'w10', 'from' => 'lc:n', 'to' => 'gnd:gnd'],
            ],
        ];
        $checks = [
            ['type' => 'dc_measure', 'expectations' => [
                ['node' => 'vm', 'metric' => 'abs_error', 'expected' => 0.15],
                ['node' => 'vm', 'metric' => 'rel_error', 'expected' => 3],
                ['node' => 'lc', 'metric' => 'capacitance', 'expected' => 2.2e-6, 'tolerancePct' => 1],
                ['node' => 'c1', 'metric' => 'charge', 'expected' => 0],
            ]],
            ['type' => 'tran_measure', 'run' => ['tstop' => 0.2, 'dt' => 0.0001, 'method' => 'trap', 'ic' => 'zero'],
                'expectations' => [['signal' => 'v:fc', 'measure' => 'counter', 'expected' => 500]]],
        ];
        $this->assertNull(verifier::validate_checks($checks, $circuit));
        $this->assertEquals(1.0, verifier::grade($circuit, $checks, json_encode($circuit))['fraction']);
        $checks[0]['expectations'][0]['expected'] = 0.5;
        $this->assertEquals(0.5, verifier::grade($circuit, $checks, json_encode($circuit))['fraction']);
    }

    /**
     * The state of a thyristor: on only with gate current.
     */
    public function test_thyristor_state_grading(): void {
        $circuit = static fn(int $closed): array => [
            'schema' => 'electrolab-v1', 'meta' => [],
            'nodes' => [
                ['id' => 'v1', 'type' => 'VOLTAGE_SOURCE', 'props' => ['voltage' => 12]],
                ['id' => 'rl', 'type' => 'RESISTOR', 'props' => ['resistance' => 120]],
                ['id' => 's1', 'type' => 'SWITCH', 'props' => ['closed' => $closed]],
                ['id' => 'rg', 'type' => 'RESISTOR', 'props' => ['resistance' => 2200]],
                ['id' => 't1', 'type' => 'SCR'],
                ['id' => 'gnd', 'type' => 'GROUND'],
            ],
            'wires' => [
                ['id' => 'w1', 'from' => 'v1:p', 'to' => 'rl:a'],
                ['id' => 'w2', 'from' => 'rl:b', 'to' => 't1:a'],
                ['id' => 'w3', 'from' => 'v1:p', 'to' => 's1:a'],
                ['id' => 'w4', 'from' => 's1:b', 'to' => 'rg:a'],
                ['id' => 'w5', 'from' => 'rg:b', 'to' => 't1:g'],
                ['id' => 'w6', 'from' => 't1:k', 'to' => 'gnd:gnd'],
                ['id' => 'w7', 'from' => 'v1:n', 'to' => 'gnd:gnd'],
            ],
        ];
        $expected = ['node' => 't1', 'metric' => 'thyristor_state', 'expected' => 'on'];
        $checks = [['type' => 'dc_measure', 'expectations' => [$expected]]];
        $this->assertNull(verifier::validate_checks($checks, $circuit(0)));
        $this->assertEquals(1.0, verifier::grade($circuit(0), $checks, json_encode($circuit(1)))['fraction']);
        $this->assertEquals(0.0, verifier::grade($circuit(0), $checks, json_encode($circuit(0)))['fraction']);
    }

    /**
     * The light on a part is changed by the student, its other properties are not.
     */
    public function test_light_is_runtime_state(): void {
        $circuit = static fn(int $lux, int $r10): array => [
            'schema' => 'electrolab-v1', 'meta' => [],
            'nodes' => [
                ['id' => 'v1', 'type' => 'VOLTAGE_SOURCE', 'props' => ['voltage' => 9]],
                ['id' => 'r1', 'type' => 'RESISTOR', 'props' => ['resistance' => 10000]],
                ['id' => 'ld', 'type' => 'LDR', 'locked' => true, 'props' => ['lux' => $lux, 'r10' => $r10]],
                ['id' => 'gnd', 'type' => 'GROUND'],
            ],
            'wires' => [
                ['id' => 'w1', 'from' => 'v1:p', 'to' => 'r1:a'],
                ['id' => 'w2', 'from' => 'r1:b', 'to' => 'ld:a'],
                ['id' => 'w3', 'from' => 'ld:b', 'to' => 'gnd:gnd'],
                ['id' => 'w4', 'from' => 'v1:n', 'to' => 'gnd:gnd'],
            ],
        ];
        $expected = ['node' => 'ld', 'metric' => 'voltage', 'expected' => 4.5];
        $checks = [['type' => 'dc_measure', 'expectations' => [$expected]]];
        $template = $circuit(100, 10000);
        $this->assertEquals(1.0, verifier::grade($template, $checks, json_encode($circuit(10, 10000)))['fraction']);
        $this->assertEquals(0.0, verifier::grade($template, $checks, json_encode($circuit(10, 20000)))['fraction']);
    }

    /**
     * Only a table check needs the analyzer panels during the attempt.
     *
     * @covers \qtype_electrolab\local\verifier::needs_analyzer
     */
    public function test_needs_analyzer(): void {
        $this->assertTrue(verifier::needs_analyzer([['type' => 'dc'], ['type' => 'table']]));
        $this->assertFalse(verifier::needs_analyzer([['type' => 'dc']]));
        $this->assertFalse(verifier::needs_analyzer([]));
    }

    /**
     * Junctions only belong to the drawing: they do not count as parts.
     */
    public function test_junctions_are_not_parts(): void {
        $circuit = [
            'schema' => 'electrolab-v1',
            'nodes' => [
                ['id' => 'v1', 'type' => 'VOLTAGE_SOURCE', 'props' => ['voltage' => 5]],
                ['id' => 'r1', 'type' => 'RESISTOR', 'props' => ['resistance' => 100]],
                ['id' => 'j1', 'type' => 'JUNCTION'],
                ['id' => 'gnd', 'type' => 'GROUND'],
            ],
            'wires' => [
                ['id' => 'w1', 'from' => 'v1:p', 'to' => 'j1:n'],
                ['id' => 'w2', 'from' => 'j1:n', 'to' => 'r1:a'],
                ['id' => 'w3', 'from' => 'r1:b', 'to' => 'v1:n'],
                ['id' => 'w4', 'from' => 'v1:n', 'to' => 'gnd:gnd'],
            ],
        ];
        $checks = [
            ['type' => 'max_parts', 'max' => 3],
            ['type' => 'allowed_parts', 'types' => ['VOLTAGE_SOURCE', 'RESISTOR', 'GROUND']],
        ];
        $report = verifier::grade($circuit, $checks, json_encode($circuit));
        $this->assertEquals(1.0, $report['fraction']);
        $this->assertEquals(3, $report['parts']);
    }
}
