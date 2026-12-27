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
 * Actual quiz grading always runs on the PHP server in verifier.php.
 *
 * @module     qtype_electrolab/checker-lazy
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Compare a measured number against an expectation with absolute or percent tolerance.
 *
 * @param {number|null|undefined} actual
 * @param {object} exp expectation object
 * @param {number} defaultTol default absolute tolerance
 * @returns {boolean}
 */
export function withinTolerance(actual, exp, defaultTol = 0.01) {
    if (typeof actual !== 'number' || !Number.isFinite(actual)) {
        return false;
    }
    const expected = Number(exp.expected);
    if (exp.tolerancePct > 0) {
        const margin = Math.max(Math.abs(expected) * (exp.tolerancePct / 100), 1e-9);
        return Math.abs(actual - expected) <= margin;
    }
    const tol = exp.tolerance !== undefined ? Number(exp.tolerance) : defaultTol;
    return Math.abs(actual - expected) <= tol;
}

/**
 * Compute fractional credit from passed/total expectations.
 *
 * @param {number} ok
 * @param {number} total
 * @param {boolean} partial
 * @returns {number}
 */
function scoreFraction(ok, total, partial) {
    if (!total) {
        return 0;
    }
    if (partial) {
        return ok / total;
    }
    return ok === total ? 1 : 0;
}

const DC_EVALUATORS = {
    voltage: (c, s, e, tol) => withinTolerance(s.voltages?.[e.node], e, tol),
    current: (c, s, e, tol) => withinTolerance(s.currents?.[e.node], e, tol),
    power: (c, s, e, tol) => withinTolerance(s.powers?.[e.node], e, tol),
    resistance: (c, s, e, tol) => withinTolerance(s.resistances?.[e.node], e, tol),
    'diode_test': (c, s, e) => {
        const val = s.resistances?.[e.node];
        return e.expected === 'ol' ? val === null : withinTolerance(val, e, 0.05);
    },
    'fuse_blown': (c, s, e) => Boolean(s.fuses?.[e.node]?.blown) === Boolean(e.expected),
    'lamp_lit': (c, s, e) => (Number(s.lamps?.[e.node]?.brightness) > 0.01) === Boolean(e.expected),
    'led_lit': (c, s, e) => Boolean(s.leds?.[e.node]?.lit) === Boolean(e.expected),
    'opamp_state': (c, s, e) => s.opamps?.[e.node]?.state === e.expected,
    'regulator_state': (c, s, e) => s.regulators?.[e.node]?.state === e.expected,
    'thyristor_state': (c, s, e) => s.thyristors?.[e.node]?.state === e.expected,
    region: (c, s, e) => s.semis?.[e.node]?.region === e.expected,
    'semi_value': (c, s, e, tol) => {
        const [nodeId, key] = String(e.node).split(':');
        return withinTolerance(s.semis?.[nodeId]?.[key], e, tol);
    },
};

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
    if (DC_EVALUATORS[exp.metric]) {
        return DC_EVALUATORS[exp.metric](circuit, solved, exp, defaultTol);
    }
    if (['capacitance', 'inductance', 'impedance'].includes(exp.metric) && lcrReading) {
        const reading = lcrReading(circuit, exp.node);
        if (!reading || reading.status !== 'ok') {
            return false;
        }
        const val = exp.metric === 'impedance' ? reading.mag : reading[exp.metric];
        return withinTolerance(val, exp, defaultTol);
    }
    return false;
}

/**
 * Evaluate a transient check.
 *
 * @param {object} circuit
 * @param {object} check
 * @param {object} engines
 * @returns {number}
 */
function evalTranCheck(circuit, check, engines) {
    if (!engines.runTransient || !engines.signal || !engines.measure) {
        return 0;
    }
    const run = engines.runTransient(circuit, check.run || {});
    const exps = Array.isArray(check.expectations) ? check.expectations : [];
    if (!run || run.status !== 'ok' || !exps.length) {
        return 0;
    }
    const ok = exps.filter((e) => {
        if (e.measure === 'counter') {
            const id = String(e.signal || '').replace(/^v:/, '');
            return withinTolerance(run.counters?.[id]?.frequency, e, 0.01);
        }
        const y = engines.signal(run, e.signal);
        if (!y) {
            return false;
        }
        const m = engines.measure(run.t, y);
        const key = e.measure === 'rise_time' ? 'riseTime' : e.measure;
        return withinTolerance(m?.[key], e, 0.01);
    }).length;
    return scoreFraction(ok, exps.length, Boolean(check.partial));
}

/**
 * Evaluate an AC or frequency-sweep check.
 *
 * @param {object} circuit
 * @param {object} check
 * @param {object} engines
 * @returns {number}
 */
function evalAcCheck(circuit, check, engines) {
    if (!engines.analyzeAc || !engines.sweepAc) {
        return 0;
    }
    const exps = Array.isArray(check.expectations) ? check.expectations : [];
    if (!exps.length) {
        return 0;
    }
    if (check.run?.type === 'sweep') {
        const sweep = engines.sweepAc(circuit, check.run);
        if (!sweep || sweep.status !== 'ok') {
            return 0;
        }
        const ok = exps.filter((e) => e.measure === 'f3db' && withinTolerance(sweep.cutoffs?.[0], e, 0.01)).length;
        return scoreFraction(ok, exps.length, Boolean(check.partial));
    }
    const point = engines.analyzeAc(circuit, check.run || {});
    if (!point || point.status !== 'ok') {
        return 0;
    }
    const ok = exps.filter((e) => {
        const [kind, id, pin] = String(e.signal || '').split(':');
        const key = pin ? `${id}:${pin}` : id;
        if (kind === 'p') {
            return withinTolerance(point.powers?.[key]?.[e.measure], e, 0.02);
        }
        const ph = (kind === 'v' ? point.voltages : point.currents)?.[key];
        return withinTolerance(ph?.[e.measure], e, e.measure === 'deg' ? 2 : 0.01);
    }).length;
    return scoreFraction(ok, exps.length, Boolean(check.partial));
}

/**
 * Evaluate a DC sweep characteristic check.
 *
 * @param {object} circuit
 * @param {object} check
 * @param {object} engines
 * @returns {number}
 */
function evalSweepCheck(circuit, check, engines) {
    if (!engines.runSweep || !engines.sweepSignal || !engines.sweepMeasure) {
        return 0;
    }
    const res = engines.runSweep(circuit, check.run || {});
    const exps = Array.isArray(check.expectations) ? check.expectations : [];
    if (!res || res.status !== 'ok' || !exps.length) {
        return 0;
    }
    const ok = exps.filter((e) => {
        const idx = e.curve || 0;
        const x = engines.sweepSignal(res, idx, e.x || 'x');
        const y = engines.sweepSignal(res, idx, e.signal);
        const val = x && y ? engines.sweepMeasure(x, y, {measure: e.measure || 'at', at: e.at}) : null;
        return withinTolerance(val, e, 0.01);
    }).length;
    return scoreFraction(ok, exps.length, Boolean(check.partial));
}

/**
 * Evaluate a DC measurement check.
 *
 * @param {object} circuit
 * @param {object|null} solved
 * @param {object} check
 * @param {object} engines
 * @returns {number}
 */
function evalDcCheck(circuit, solved, check, engines) {
    const exps = Array.isArray(check.expectations) ? check.expectations : [];
    if (!solved || solved.status !== 'ok' || !exps.length) {
        return 0;
    }
    const ok = exps.filter((e) => evalDcExpectation(circuit, solved, e, check.tolerance ?? 0.01, engines.lcrReading)).length;
    return scoreFraction(ok, exps.length, Boolean(check.partial));
}

const CHECK_HANDLERS = {
    'max_parts': (ctx) => (ctx.realNodes.length <= Number(ctx.check.max) ? 1 : 0),
    'allowed_parts': (ctx) => {
        const allowed = new Set(ctx.check.types || []);
        return ctx.realNodes.every((n) => allowed.has(n.type)) ? 1 : 0;
    },
    'forbidden_parts': (ctx) => {
        const forbidden = new Set(ctx.check.types || []);
        return ctx.realNodes.every((n) => !forbidden.has(n.type)) ? 1 : 0;
    },
    'dc_measure': (ctx) => evalDcCheck(ctx.circuit, ctx.solved, ctx.check, ctx.engines),
    'tran_measure': (ctx) => evalTranCheck(ctx.circuit, ctx.check, ctx.engines),
    'ac_measure': (ctx) => evalAcCheck(ctx.circuit, ctx.check, ctx.engines),
    'dc_sweep_measure': (ctx) => evalSweepCheck(ctx.circuit, ctx.check, ctx.engines),
    diagnose: (ctx) => (ctx.nodes.filter((n) => n.fault).length === 1 ? 1 : 0),
    predict: (ctx) => (Array.isArray(ctx.circuit?.meta?.predict) && ctx.circuit.meta.predict.length > 0 ? 1 : 0),
    table: (ctx) => (Array.isArray(ctx.check.points) && ctx.check.points.length > 0 ? 1 : 0),
};

/**
 * Evaluate one check of any supported type.
 *
 * @param {object} circuit
 * @param {object[]} nodes
 * @param {object[]} realNodes
 * @param {object|null} solved
 * @param {object} check
 * @param {object} engines
 * @returns {number}
 */
function evalSingleCheck(circuit, nodes, realNodes, solved, check, engines) {
    const handler = CHECK_HANDLERS[check.type];
    return handler ? handler({circuit, nodes, realNodes, solved, check, engines}) : 0;
}

/**
 * Evaluate all checks in the question builder against the current circuit on the board.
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
    const results = [];
    let weightSum = 0;
    let scoreSum = 0;

    for (const check of (Array.isArray(checks) ? checks : [])) {
        const weight = Math.max(1, Number(check.weight) || 1);
        const fraction = evalSingleCheck(circuit, nodes, realNodes, solved, check, engines);
        weightSum += weight;
        scoreSum += weight * fraction;
        results.push({
            id: check.id || '',
            type: check.type,
            label: check.label || '',
            weight,
            fraction,
            passed: fraction >= 1 - 1e-9,
        });
    }

    const passed = results.filter((r) => r.passed).length;
    const percent = weightSum > 0 ? Math.round((scoreSum / weightSum) * 100) : 0;
    return {results, passed, total: results.length, percent};
}
