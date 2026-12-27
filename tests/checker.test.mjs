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
 * Node unit tests for qtype_electrolab/checker-lazy.
 *
 * @module     qtype_electrolab/tests/checker.test
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import {withinTolerance, evaluateChecks} from '../amd/src/checker-lazy.js';

const sampleCircuit = {
    schema: 'electrolab-v1',
    nodes: [
        {id: 'v1', type: 'VOLTAGE_SOURCE', props: {voltage: 5}},
        {id: 'r1', type: 'RESISTOR', props: {resistance: 1000}},
        {id: 'vm1', type: 'VOLTMETER'},
        {id: 'g1', type: 'GROUND'},
        {id: 'n1', type: 'NOTE', label: 'Note'},
    ],
    wires: [],
};

test('withinTolerance handles absolute and percentage tolerances', () => {
    assert.equal(withinTolerance(5.005, {expected: 5, tolerance: 0.01}), true);
    assert.equal(withinTolerance(5.02, {expected: 5, tolerance: 0.01}), false);
    assert.equal(withinTolerance(104, {expected: 100, tolerancePct: 5}), true);
    assert.equal(withinTolerance(106, {expected: 100, tolerancePct: 5}), false);
    assert.equal(withinTolerance(null, {expected: 5}), false);
});

test('evaluateChecks grades structural and DC measurement checks with partial credit', () => {
    const engines = {
        solveCircuit: () => ({
            status: 'ok',
            voltages: {vm1: 5.0},
            currents: {r1: 0.005},
        }),
    };
    const checks = [
        {id: 'C1', type: 'max_parts', max: 4, weight: 1},
        {id: 'C2', type: 'allowed_parts', types: ['VOLTAGE_SOURCE', 'RESISTOR', 'VOLTMETER', 'GROUND'], weight: 1},
        {id: 'C3', type: 'forbidden_parts', types: ['CAPACITOR'], weight: 1},
        {
            id: 'C4',
            type: 'dc_measure',
            weight: 2,
            partial: true,
            expectations: [
                {node: 'vm1', metric: 'voltage', expected: 5.0, tolerance: 0.01},
                {node: 'r1', metric: 'current', expected: 0.01, tolerance: 0.001},
            ],
        },
    ];
    const report = evaluateChecks(sampleCircuit, checks, engines);
    assert.equal(report.total, 4);
    assert.equal(report.passed, 3);
    assert.equal(report.results[3].fraction, 0.5);
    assert.equal(report.percent, 80);
});

test('evaluateChecks fails max_parts and forbidden_parts when violated', () => {
    const report = evaluateChecks(sampleCircuit, [
        {id: 'C1', type: 'max_parts', max: 2, weight: 1},
        {id: 'C2', type: 'forbidden_parts', types: ['RESISTOR'], weight: 1},
    ]);
    assert.equal(report.passed, 0);
    assert.equal(report.percent, 0);
});

test('evaluateChecks reads flags, states, pins and stored values of the DC solution', () => {
    const engines = {solveCircuit: () => ({
        status: 'ok', pinVoltages: {'r1:a': 5}, charges: {c1: 0.001}, leds: {d1: {lit: true, overcurrent: false}},
        lamps: {l1: {brightness: 0.5, overload: true}}, meters: {vm1: {absError: 0.05}}, resistances: {om1: null},
        semis: {q1: {region: 'active', ic: 0.002}},
    })};
    const run = (exp) => evaluateChecks(sampleCircuit, [{type: 'dc_measure', expectations: [exp]}], engines).passed === 1;
    assert.equal(run({node: 'r1:a', metric: 'pin_voltage', expected: 5}), true);
    assert.equal(run({node: 'c1', metric: 'charge', expected: 0.001, tolerancePct: 1}), true);
    assert.equal(run({node: 'd1', metric: 'led_safe', expected: true}), true);
    assert.equal(run({node: 'l1', metric: 'lamp_safe', expected: true}), false);
    assert.equal(run({node: 'vm1', metric: 'abs_error', expected: 0.05, tolerancePct: 1}), true);
    assert.equal(run({node: 'om1', metric: 'diode_test', expected: 'ol'}), true);
    assert.equal(run({node: 'q1', metric: 'region', expected: 'active'}), true);
    assert.equal(run({node: 'q1:ic', metric: 'semi_value', expected: 0.002, tolerancePct: 5}), true);
    // A part that is not on the board never fulfils an expectation, not even "is not lit".
    assert.equal(run({node: 'gone', metric: 'led_lit', expected: false}), false);
});

test('evaluateChecks compares angles on the circle and uses the default percent tolerance', () => {
    const engines = {analyzeAc: () => ({status: 'ok', voltages: {vm1: {mag: 10, deg: -179.5}}})};
    const run = (exp) => evaluateChecks(sampleCircuit, [{type: 'ac_measure', run: {}, expectations: [exp]}], engines).passed === 1;
    assert.equal(run({signal: 'v:vm1', measure: 'deg', expected: 179.5, tolerance: 2}), true);
    assert.equal(run({signal: 'v:vm1', measure: 'mag', expected: 10.15}), true);
    assert.equal(run({signal: 'v:vm1', measure: 'mag', expected: 10.5}), false);
});

test('evaluateChecks skips the checks of what the student enters', () => {
    const report = evaluateChecks(sampleCircuit, [
        {type: 'max_parts', max: 4}, {type: 'predict', items: []}, {type: 'diagnose'}, {type: 'table', points: [{set: {}}]},
    ]);
    assert.equal(report.total, 1);
    assert.equal(report.passed, 1);
    assert.equal(report.percent, 100);
    assert.deepEqual(report.results.map((r) => r.skipped), [false, true, true, true]);
});
