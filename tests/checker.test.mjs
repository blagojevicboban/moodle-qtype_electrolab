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
