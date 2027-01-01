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
 * Strings for component 'qtype_electrolab', language 'en'.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Lab Tutor hints';
$string['aihints_desc'] = 'Allow students to ask Lab Tutor for progressive hints on this question';
$string['aihints_help'] = 'When enabled and the optional Lab Tutor plugin (local_labtutor) is active on the site, students may ask for progressive hints without seeing the solution.';
$string['builder_add_ac'] = 'Add AC checks from the AC panel now on the board (magnitude and phase of the selected phasors, power factor, -3 dB frequency)';
$string['builder_add_diagnose'] = 'Add a fault diagnosis';
$string['builder_add_measure'] = 'Add measurement check from the circuit now on the board (voltmeters, ammeters, wattmeters, LEDs, lamps, fuses)';
$string['builder_add_predict'] = 'Add a prediction';
$string['builder_add_structural'] = 'Add structural check';
$string['builder_add_sweep'] = 'Add characteristic check';
$string['builder_add_table'] = 'Add measurement table check';
$string['builder_add_tran'] = 'Add waveform check from the oscilloscope probes now on the board (minimum, maximum, final value, RMS, rise time, time constant)';
$string['builder_allowed'] = 'Allowed component types for students (comma separated, empty for all)';
$string['builder_error_ac'] = 'The circuit on the board has no sine generator and reactive part, contains diodes or transistors, or cannot be analysed. Add a wave generator set to sine, a capacitor, inductor or transformer and a ground first.';
$string['builder_error_fault'] = 'A diagnosis needs exactly one part with a fault (set it in the properties of the part), and only one diagnosis check.';
$string['builder_error_measure'] = 'The circuit on the board cannot be solved or has no voltmeter, ammeter or LED. Add a ground and at least one meter first.';
$string['builder_error_number'] = 'Enter a whole number.';
$string['builder_error_predict'] = 'The prediction could not be added.';
$string['builder_error_sweep'] = 'The circuit on the board has no source or potentiometer to sweep, or the sweep cannot be run. Set up the characteristic panel first.';
$string['builder_error_table'] = 'Record the required points in the measurement table of the board first. The check then asks the student for the same points; the table must be visible to the student.';
$string['builder_error_tran'] = 'The circuit on the board has no time-dependent part, cannot be simulated, or has no probe selected in the oscilloscope. Add a capacitor, inductor, wave generator or timed switch, a ground and at least one probe first.';
$string['builder_intro'] = 'Build the starting circuit here and lock what students must not change. Add the checks below.';
$string['builder_list'] = 'Checks of this question';
$string['builder_no_checks'] = 'No checks yet.';
$string['builder_no_meter'] = 'Place a meter on the board and choose it first.';
$string['builder_number'] = 'Number';
$string['builder_partial'] = 'Partial credit by the share of correct measurements';
$string['builder_pick_types'] = 'Pick allowed component types visually';
$string['builder_predict_meter'] = 'Prediction of the reading of';
$string['builder_remove'] = 'Remove';
$string['builder_structural'] = 'Structural check';
$string['builder_test_checks'] = 'Test checks on current circuit';
$string['builder_test_empty'] = 'Add at least one check before testing.';
$string['builder_test_fail'] = 'FAIL';
$string['builder_test_pass'] = 'PASS';
$string['builder_test_skip'] = 'not tested here, it grades what the student enters';
$string['builder_tolerance'] = 'Tolerance (V or A)';
$string['builder_tolerance_pct'] = 'Tolerance (percent of the expected value, optional)';
$string['builder_types'] = 'Component types, comma separated';
$string['builder_weight'] = 'Weight';
$string['check_ac_measure'] = 'AC measurement';
$string['check_allowed_parts'] = 'Only allowed components';
$string['check_dc_measure'] = 'Measurement';
$string['check_dc_sweep_measure'] = 'Characteristic (DC sweep)';
$string['check_diagnose'] = 'Fault diagnosis';
$string['check_forbidden_parts'] = 'Forbidden components';
$string['check_max_parts'] = 'Maximum number of components';
$string['check_predict'] = 'Prediction';
$string['check_table'] = 'Measurement table';
$string['check_tran_measure'] = 'Waveform measurement';
$string['checks'] = 'Checks (JSON)';
$string['checks_help'] = 'A JSON list of weighted checks that the server runs on the submitted circuit: dc_measure, max_parts, allowed_parts and forbidden_parts. The grade is the weighted share of passed checks. Normally you add checks with the builder above and this field follows.';
$string['detail_diagnose_none'] = 'No diagnosis was given';
$string['detail_diagnose_ok'] = 'The faulty part and the kind of fault are correct';
$string['detail_diagnose_part'] = 'The faulty part is correct, the kind of fault is not';
$string['detail_diagnose_wrong'] = 'The part named in the diagnosis is not the faulty one';
$string['detail_invalid'] = 'The circuit or the simulation settings are not valid';
$string['detail_measures'] = '{$a} measurements matched';
$string['detail_no_convergence'] = 'The simulation did not converge';
$string['detail_no_ground'] = 'The circuit has no ground (0 V) reference node';
$string['detail_open_circuit'] = 'A current source has no return path';
$string['detail_parts'] = 'Used {$a} components (used/allowed)';
$string['detail_predictions'] = '{$a} estimates within the tolerance';
$string['detail_short_circuit'] = 'The circuit has a short circuit';
$string['detail_sweep'] = 'The sweep of this check cannot be run on the circuit';
$string['detail_table'] = '{$a} required readings correct';
$string['detail_too_many_points'] = 'The sweep has too many points';
$string['detail_types_bad'] = 'Components that are not allowed: {$a}';
$string['detail_types_ok'] = 'Only allowed components are used';
$string['electrolabheader'] = 'ElectroLab circuit';
$string['error_answer_size'] = 'The circuit is larger than the allowed 64 KB.';
$string['error_check_diagnose'] = 'Check {$a} needs a starting circuit with exactly one part that has a fault.';
$string['error_check_node'] = 'Check {$a} refers to a component that the starting circuit does not contain.';
$string['error_check_params'] = 'Check {$a} has missing or invalid parameters.';
$string['error_check_predict_item'] = 'Check {$a} refers to a prediction that the starting circuit does not define.';
$string['error_check_type'] = 'Check {$a} has an unknown type.';
$string['error_check_weight'] = 'Check {$a} needs a weight above 0.';
$string['error_checks_json'] = 'The checks must be a JSON list.';
$string['error_circuit'] = 'This is not a valid ElectroLab circuit ({$a}).';
$string['error_fault_forged'] = 'A fault was added or changed in the answer: {$a}';
$string['error_forbidden_type'] = 'The circuit uses a component that is not allowed in this question: {$a}';
$string['error_locked_node'] = 'A locked component was changed or removed: {$a}';
$string['error_locked_wire'] = 'A locked wire was removed: {$a}';
$string['error_predict_meta'] = 'The predictions or the diagnosis settings of the starting circuit are not valid: {$a}';
$string['error_table_analyzer'] = 'A table check grades the measurement table, so the student has to see the analyzer panels. Turn this option on or remove the table check.';
$string['noresponse'] = 'No circuit submitted.';
$string['parts_used'] = 'Components used: {$a}';
$string['pleasebuildcircuit'] = 'Please build the circuit.';
$string['pluginname'] = 'ElectroLab circuit';
$string['pluginname_help'] = 'The student builds, completes or repairs an electric circuit in the browser. The server solves the circuit and checks voltages, currents and structure rules.';
$string['pluginnameadding'] = 'Adding a ElectroLab circuit question';
$string['pluginnameediting'] = 'Editing a ElectroLab circuit question';
$string['pluginnamesummary'] = 'The student builds, completes or repairs an electric circuit. The server solves it and checks voltages, currents and structure rules.';
$string['privacy:metadata'] = 'The ElectroLab question type does not store any personal data beyond the answers that Moodle stores for every question.';
$string['showanalyzer'] = 'Show the table of voltages and currents to the student';
$string['showanalyzer_help'] = 'When off, the analyzer panel is hidden during the attempt, which is what you want in an exam.';
$string['startcircuit'] = 'Starting circuit (JSON)';
$string['startcircuit_help'] = 'The electrolab-v1 circuit the student starts from. Components and wires marked as locked cannot be changed or removed, and the server restores them when it grades. The optional constraints.allowedTypes list limits the components the student may use. Normally you edit the circuit in the builder above and this field follows.';
$string['summary'] = 'Circuit with {$a->parts} components: {$a->passed} of {$a->total} checks passed ({$a->percent}%)';
