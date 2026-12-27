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
 * Pure client-side preview evaluator for qtype_electrolab's "Test checks" button in the question editing form.
 * Actual quiz grading always runs on the PHP server in verifier.php; metrics, measures and default tolerances here follow it.
 *
 * @module     qtype_electrolab/checker-lazy
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Compare a measured number against an expectation. With both an absolute and a percent tolerance the larger one counts.
 *
 * @param {number|null|undefined} actual
 * @param {object} exp expectation object
 * @param {number} defaultTol absolute tolerance used when the expectation has none
 * @param {number} defaultPct percent tolerance used when the expectation has none (0 for none)
 * @returns {boolean}
 */
export function withinTolerance(actual, exp, defaultTol = 0.01, defaultPct = 0) {
    if (typeof actual !== 'number' || !Number.isFinite(actual)) {
        return false;
    }
    const expected = Number(exp.expected);
    const given = (value) => value !== undefined && value !== null && Number.isFinite(Number(value));
    const hasTol = given(exp.tolerance);
    let pct = given(exp.tolerancePct) ? Number(exp.tolerancePct) : null;
    if (!hasTol && pct === null && defaultPct > 0) {
        pct = defaultPct;
    }
    let margin = pct === null ? defaultTol : 0;
    if (hasTol) {
        margin = Number(exp.tolerance);
    }
    if (pct !== null) {
        margin = Math.max(margin, Math.abs(expected) * pct / 100);
    }
    return Math.abs(actual - expected) <= margin + 1e-12;
}

/**
 * Score of a check from its expectations: the share of the fulfilled ones with partial credit, otherwise all or nothing.
 *
 * @param {object} check
 * @param {Function} fulfilled (expectation) => boolean
 * @returns {number}
 */
function scoreExpectations(check, fulfilled) {
    const exps = Array.isArray(check.expectations) ? check.expectations : [];
    if (!exps.length) {
        return 0;
    }
    const ok = exps.filter(fulfilled).length;
    if (ok === exps.length) {
        return 1;
    }
    return check.partial ? ok / exps.length : 0;
}

// Numeric DC metrics and the table of the solver result that holds them.
const DC_TABLES = {
    voltage: 'voltages', current: 'currents', power: 'powers', resistance: 'resistances', 'pin_voltage': 'pinVoltages',
    charge: 'charges', energy: 'energies',
};
// Metrics that are true or false: table and how to read the entry.
const DC_FLAGS = {
    'led_lit': ['leds', (x) => x.lit], 'led_safe': ['leds', (x) => !x.overcurrent],
    'lamp_lit': ['lamps', (x) => x.brightness > 0.01], 'lamp_safe': ['lamps', (x) => !x.overload],
    'fuse_blown': ['fuses', (x) => x.blown],
};
// Metrics that name a state: table and key.
const DC_STATES = {
    region: ['semis', 'region'], 'opamp_state': ['opamps', 'state'], 'regulator_state': ['regulators', 'state'],
    'thyristor_state': ['thyristors', 'state'],
};
const METER_ERRORS = {'abs_error': 'absError', 'rel_error': 'relError'};
const LCR_KEYS = {capacitance: 'capacitance', inductance: 'inductance', impedance: 'mag'};

/**
 * Value of a numeric DC metric.
 *
 * @param {object} circuit
 * @param {object} solved
 * @param {object} exp
 * @param {Function} [lcrReading]
 * @returns {number|null|undefined}
 */
function dcValue(circuit, solved, exp, lcrReading) {
    const {metric, node} = exp;
    if (DC_TABLES[metric]) {
        return solved[DC_TABLES[metric]]?.[node];
    }
    if (METER_ERRORS[metric]) {
        return solved.meters?.[node]?.[METER_ERRORS[metric]];
    }
    if (metric === 'semi_value') {
        const [id, key] = String(node).split(':');
        return solved.semis?.[id]?.[key];
    }
    return LCR_KEYS[metric] && lcrReading ? lcrReading(circuit, node)?.[LCR_KEYS[metric]] : null;
}

/**
 * Evaluate a single DC expectation against a solved circuit.
 *
 * @param {object} circuit
 * @param {object} solved
 * @param {object} exp
 * @param {number} defaultTol
 * @param {Function} [lcrReading]
 * @returns {boolean}
 */
function evalDcExpectation(circuit, solved, exp, defaultTol, lcrReading) {
    const {metric, node} = exp;
    if (DC_FLAGS[metric]) {
        const [table, read] = DC_FLAGS[metric];
        const entry = solved[table]?.[node];
        return Boolean(entry) && Boolean(read(entry)) === Boolean(exp.expected);
    }
    if (DC_STATES[metric]) {
        const [table, key] = DC_STATES[metric];
        const state = solved[table]?.[node]?.[key];
        return state !== undefined && state === String(exp.expected);
    }
    if (metric === 'diode_test') {
        const value = solved.resistances?.[node];
        return exp.expected === 'ol' ? value === null : withinTolerance(value, exp, defaultTol);
    }
    return withinTolerance(dcValue(circuit, solved, exp, lcrReading), exp, defaultTol);
}

/**
 * Evaluate a DC measurement check.
 *
 * @param {object} ctx
 * @param {object} ctx.circuit
 * @param {object|null} ctx.solved
 * @param {object} ctx.check
 * @param {object} ctx.engines
 * @returns {number}
 */
function evalDcCheck({circuit, solved, check, engines}) {
    if (!solved || solved.status !== 'ok') {
        return 0;
    }
    return scoreExpectations(check, (e) => evalDcExpectation(circuit, solved, e, check.tolerance ?? 0.01, engines.lcrReading));
}

/**
 * Evaluate a transient check.
 *
 * @param {object} ctx
 * @param {object} ctx.circuit
 * @param {object} ctx.check
 * @param {object} ctx.engines
 * @returns {number}
 */
function evalTranCheck({circuit, check, engines}) {
    const run = engines.runTransient(circuit, check.run || {});
    if (run.status !== 'ok') {
        return 0;
    }
    const read = (e) => {
        if (e.measure === 'counter') {
            return run.counters?.[String(e.signal).split(':')[1]]?.frequency;
        }
        const y = engines.signal(run, e.signal);
        if (!y) {
            return null;
        }
        if (e.measure === 'at') {
            return engines.valueAt(run.t, y, Number(e.time));
        }
        return engines.measure(run.t, y)[e.measure === 'rise_time' ? 'riseTime' : e.measure];
    };
    return scoreExpectations(check, (e) => withinTolerance(read(e), e, 0, 5));
}

/**
 * Value of an AC expectation at a single frequency.
 *
 * @param {object} point result of analyzeAc
 * @param {object} exp
 * @returns {number|null|undefined}
 */
function acValue(point, exp) {
    const [kind, id, pin] = String(exp.signal || '').split(':');
    const table = {v: 'voltages', i: 'currents', z: 'impedances', p: 'powers'}[kind];
    const entry = point[table]?.[pin ? `${id}:${pin}` : id];
    if (!entry) {
        return null;
    }
    if (exp.measure === 'rms') {
        return entry.mag * Math.SQRT1_2;
    }
    if (exp.measure === 'deg') {
        // Angles repeat every 360 degrees: compare on the circle.
        const expected = Number(exp.expected);
        return expected + ((entry.deg - expected + 540) % 360) - 180;
    }
    return entry[exp.measure];
}

/**
 * Evaluate an AC or frequency-sweep check.
 *
 * @param {object} ctx
 * @param {object} ctx.circuit
 * @param {object} ctx.check
 * @param {object} ctx.engines
 * @returns {number}
 */
function evalAcCheck({circuit, check, engines}) {
    const isSweep = check.run?.type === 'sweep';
    const res = (isSweep ? engines.sweepAc : engines.analyzeAc)(circuit, check.run || {});
    if (res.status !== 'ok') {
        return 0;
    }
    const read = (e) => (isSweep ? engines.acSweepMeasure(res, e.measure, Number(e.at) || 0) : acValue(res, e));
    return scoreExpectations(check, (e) => withinTolerance(read(e), e, 0, 2));
}

/**
 * Evaluate a DC sweep characteristic check.
 *
 * @param {object} ctx
 * @param {object} ctx.circuit
 * @param {object} ctx.check
 * @param {object} ctx.engines
 * @returns {number}
 */
function evalSweepCheck({circuit, check, engines}) {
    const res = engines.runSweep(circuit, check.run || {});
    if (res.status !== 'ok') {
        return 0;
    }
    const read = (e) => engines.sweepMeasure(engines.sweepSignal(res, e.curve || 0, e.x || 'x'),
        engines.sweepSignal(res, e.curve || 0, e.signal), e);
    return scoreExpectations(check, (e) => withinTolerance(read(e), e, 0, 5));
}

const CHECK_HANDLERS = {
    'max_parts': (ctx) => (ctx.realNodes.length <= Number(ctx.check.max) ? 1 : 0),
    'allowed_parts': (ctx) => (ctx.realNodes.every((n) => (ctx.check.types || []).includes(n.type)) ? 1 : 0),
    'forbidden_parts': (ctx) => (ctx.realNodes.some((n) => (ctx.check.types || []).includes(n.type)) ? 0 : 1),
    'dc_measure': evalDcCheck,
    'tran_measure': evalTranCheck,
    'ac_measure': evalAcCheck,
    'dc_sweep_measure': evalSweepCheck,
};
// These checks grade what the student enters (an estimate, a diagnosis, a table), which the board of the author lacks.
const STUDENT_INPUT = ['predict', 'diagnose', 'table'];

/**
 * Evaluate all checks in the question builder against the current circuit on the board. Checks of the input of the student
 * are listed as skipped and do not count.
 *
 * @param {object} circuit electrolab-v1 circuit
 * @param {object[]} checks array of check objects
 * @param {object} engines simulator helper functions
 * @returns {{results: object[], passed: number, total: number, percent: number}}
 */
export function evaluateChecks(circuit, checks, engines = {}) {
    const nodes = Array.isArray(circuit?.nodes) ? circuit.nodes : [];
    const realNodes = nodes.filter((n) => n.type !== 'NOTE' && n.type !== 'JUNCTION');
    const solved = engines.solveCircuit ? engines.solveCircuit(circuit) : null;
    let weightSum = 0;
    let scoreSum = 0;
    const results = (Array.isArray(checks) ? checks : []).map((check) => {
        const weight = Number(check.weight ?? 1);
        const skipped = STUDENT_INPUT.includes(check.type);
        const handler = CHECK_HANDLERS[check.type];
        const fraction = !skipped && handler ? handler({circuit, realNodes, solved, check, engines}) : 0;
        if (!skipped) {
            weightSum += weight;
            scoreSum += weight * fraction;
        }
        return {id: check.id || '', type: check.type, label: check.label || '', weight, fraction, skipped,
            passed: !skipped && fraction >= 1};
    });
    return {
        results,
        passed: results.filter((r) => r.passed).length,
        total: results.filter((r) => !r.skipped).length,
        percent: weightSum > 0 ? Math.round((scoreSum / weightSum) * 100) : 0,
    };
}
