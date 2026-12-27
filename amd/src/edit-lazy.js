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
 * Question builder of qtype_electrolab on the editing form: a circuit board with locking, the allowed components and a
 * test builder that adds checks from the circuit on the board. The JSON fields of the form stay the source of truth and
 * follow every change.
 *
 * @module     qtype_electrolab/edit-lazy
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Templates from 'core/templates';
import {get_strings as getStrings} from 'core/str';
import {Workspace} from 'filter_electrolab/ui/workspace-lazy';
import {load} from 'filter_electrolab/ui/langload-lazy';
import {validateCircuit, solveCircuit, TYPES} from 'filter_electrolab/engine/dc-lazy';
import {runTransient, signal, measure, valueAt} from 'filter_electrolab/engine/tran-lazy';
import {isDynamic, settingsOf, isMonotone} from 'filter_electrolab/ui/scope-lazy';
import {analyzeAc, sweepAc, lcrReading, sweepMeasure as acSweepMeasure} from 'filter_electrolab/engine/ac-lazy';
import {isAc, settingsOf as acSettingsOf} from 'filter_electrolab/ui/acpanel-lazy';
import {runSweep, sweepSignal, sweepMeasure} from 'filter_electrolab/engine/dcsweep-lazy';
import {sweepSettings} from 'filter_electrolab/ui/sweeppanel-lazy';
import {sweepables} from 'filter_electrolab/ui/signals-lazy';
import {t as filterString} from 'filter_electrolab/ui/strings-lazy';
import {evaluateChecks} from './checker-lazy';

// Operating-point values the builder records for each semiconductor (currents are small, so a percent tolerance is forced).
const SEMI_KEYS = {NPN: ['ic', 'vce'], PNP: ['ic', 'vce'], NMOS: ['id', 'vds'], PMOS: ['id', 'vds'],
    NJFET: ['id', 'vds'], PJFET: ['id', 'vds'], PHOTOTRANSISTOR: ['ic', 'vce'], OPTOCOUPLER: ['ic', 'vce']};

const STRUCTURAL = [
    {value: 'max_parts', number: true},
    {value: 'allowed_parts', number: false},
    {value: 'forbidden_parts', number: false},
];
const KEYS = ['check_dc_measure', 'check_dc_sweep_measure', 'check_table', 'builder_error_sweep', 'builder_error_table',
    'check_tran_measure', 'check_ac_measure', 'check_predict', 'check_diagnose', 'check_max_parts',
    'check_allowed_parts', 'check_forbidden_parts', 'builder_error_ac', 'builder_error_measure', 'builder_error_number',
    'builder_error_tran', 'builder_error_predict', 'builder_error_fault', 'builder_no_meter',
    'builder_test_empty', 'builder_test_pass', 'builder_test_fail', 'builder_test_skip'];

// Meters a prediction can be based on: the metric of the check, the unit shown to the student.
const PREDICT_METERS = {
    VOLTMETER: {metric: 'voltage', unit: 'V'}, AMMETER: {metric: 'current', unit: 'A'},
    WATTMETER: {metric: 'power', unit: 'W'}, OHMMETER: {metric: 'resistance', unit: 'Ω'},
};

/**
 * Place the components that have no position yet on a grid.
 *
 * @param {object} circuit circuit
 * @returns {object} the same circuit
 */
function place(circuit) {
    circuit.nodes.forEach((n, i) => {
        if (!Number.isInteger(n.x) || !Number.isInteger(n.y)) {
            n.x = 20 + (i % 6) * 140;
            n.y = 40 + Math.floor(i / 6) * 100;
        }
    });
    return circuit;
}

/**
 * Parse a JSON field; the fallback is returned for empty or invalid text.
 *
 * @param {string} text JSON text
 * @param {*} fallback value to use
 * @returns {*}
 */
function parseOr(text, fallback) {
    try {
        return text.trim() === '' ? fallback : JSON.parse(text);
    } catch (e) {
        return fallback;
    }
}

/**
 * Round to six significant digits.
 *
 * @param {number} x value
 * @returns {number}
 */
function sig6(x) {
    return Number(x.toPrecision(6));
}

/**
 * The expectation for an LCR meter: its capacitance or inductance, otherwise the magnitude of the impedance.
 *
 * @param {object} circuit circuit
 * @param {string} id LCR meter node id
 * @param {number} pct tolerance in percent
 * @returns {object[]} one expectation, or none without a reading
 */
function lcrExpectations(circuit, id, pct) {
    const reading = lcrReading(circuit, id);
    if (reading.status !== 'ok') {
        return [];
    }
    const metric = ['capacitance', 'inductance'].find((key) => reading[key]) || 'impedance';
    return [{node: id, metric, expected: reading[metric === 'impedance' ? 'mag' : metric], tolerancePct: pct}];
}

/**
 * Expectations that describe the waveforms of the oscilloscope probes: extremes and final value, plus rise time and
 * time constant for rising or falling signals and the RMS value for the others.
 *
 * @param {object} run result of runTransient
 * @param {string[]} probes signal specifications
 * @param {number} pct tolerance in percent
 * @returns {object[]}
 */
function waveExpectations(run, probes, pct) {
    const out = [];
    probes.forEach((spec) => {
        const y = signal(run, spec);
        if (!y) {
            return;
        }
        const m = measure(run.t, y);
        const add = (name, value) => out.push({signal: spec, measure: name, expected: sig6(value), tolerancePct: pct});
        add('max', m.max);
        add('min', m.min);
        add('final', m.final);
        const counter = spec.startsWith('v:') && run.counters ? run.counters[spec.slice(2)] : null;
        if (counter && counter.frequency !== null) {
            add('counter', counter.frequency);
        }
        if (isMonotone(y) && m.riseTime !== null && m.tau !== null) {
            add('rise_time', m.riseTime);
            add('tau', m.tau);
        } else if (m.rms > 0) {
            add('rms', m.rms);
        }
    });
    return out;
}

/**
 * Expectations that describe the phasors of the selected signals (magnitude and angle) and the power factor of the
 * generator in the AC panel.
 *
 * @param {object} circuit circuit
 * @param {object} point result of analyzeAc
 * @param {string[]} specs signal specifications
 * @param {number} pct tolerance in percent
 * @returns {object[]}
 */
function acExpectations(circuit, point, specs, pct) {
    const out = [];
    specs.forEach((spec) => {
        const [kind, id, pin] = spec.split(':');
        // A transformer secondary is id:s, a three-phase line or phase is id:a, id:ab and so on.
        const ph = (kind === 'v' ? point.voltages : point.currents)[pin ? id + ':' + pin : id];
        if (ph && ph.mag > 1e-9) {
            out.push({signal: spec, measure: 'mag', expected: sig6(ph.mag), tolerancePct: pct});
            out.push({signal: spec, measure: 'deg', expected: sig6(ph.deg), tolerance: 2});
        }
    });
    const source = circuit.nodes.find((n) => n.type === 'WAVE_SOURCE');
    if (source && point.powers[source.id] && point.powers[source.id].s > 1e-12) {
        out.push({signal: 'p:' + source.id, measure: 'pf', expected: sig6(point.powers[source.id].pf), tolerance: 0.02});
    }
    const three = circuit.nodes.find((n) => n.type === 'THREE_PHASE_SOURCE');
    if (three && point.powers[three.id + ':total'] && point.powers[three.id + ':total'].s > 1e-12) {
        out.push({signal: 'p:' + three.id + ':total', measure: 'pf', expected: sig6(point.powers[three.id + ':total'].pf),
            tolerance: 0.02});
    }
    return out;
}

/**
 * The ac_measure checks that describe the AC panel of the circuit on the board: the phasors at the panel frequency and,
 * when the gain falls by 3 dB inside the sweep, the -3 dB frequency.
 *
 * @param {object} circuit circuit
 * @param {number} pct tolerance in percent, or 0 for the default
 * @param {Function} common returns the id, weight and partial credit of a new check
 * @returns {object[]} checks, empty when the AC analysis does not apply
 */
function acChecks(circuit, pct, common) {
    const settings = isAc(circuit) ? acSettingsOf(circuit) : null;
    const point = settings ? analyzeAc(circuit, {frequency: settings.frequency}) : null;
    const expectations = point && point.status === 'ok' ? acExpectations(circuit, point, settings.phasors, pct > 0 ? pct : 2) : [];
    if (!expectations.length) {
        return [];
    }
    const out = [{
        ...common(), type: 'ac_measure', label: [...new Set(expectations.map((x) => x.signal))].join(', '),
        run: {frequency: settings.frequency}, expectations,
    }];
    const sweep = sweepAc(circuit, settings);
    if (sweep.status === 'ok' && sweep.cutoffs.length) {
        out.push({
            ...common(), type: 'ac_measure', label: settings.out,
            run: {type: 'sweep', fstart: settings.fstart, fstop: settings.fstop, perDecade: settings.perDecade, out: settings.out},
            expectations: [{measure: 'f3db', expected: sig6(sweep.cutoffs[0]), tolerancePct: pct > 0 ? pct : 3}],
        });
    }
    return out;
}

/**
 * Expectations that describe the characteristic panel of the circuit on the board: every Y signal on every curve, read at
 * the middle and near the end of the sweep.
 *
 * @param {object} circuit circuit
 * @param {number} pct tolerance in percent, or 0 for the default
 * @returns {{run: object, expectations: object[]}|null} null when the sweep cannot be run
 */
function sweepExpectations(circuit, pct) {
    if (!sweepables(circuit).length) {
        return null;
    }
    const settings = sweepSettings(circuit);
    const {source, start, stop, step, param} = settings;
    const run = {source, start, stop, step, ...(param ? {param} : {})};
    const result = runSweep(circuit, run);
    if (result.status !== 'ok') {
        return null;
    }
    const expectations = [];
    result.curves.forEach((curve, index) => {
        const x = sweepSignal(result, index, settings.x);
        settings.y.forEach((spec) => {
            const y = sweepSignal(result, index, spec);
            [0.5, 0.9].forEach((share) => {
                const at = x && y ? sig6(x[Math.floor((x.length - 1) * share)]) : 0;
                const value = sweepMeasure(x, y, {measure: 'at', at});
                if (value !== null) {
                    expectations.push({signal: spec, ...(settings.x === 'x' ? {} : {x: settings.x}), measure: 'at', at,
                        ...(index ? {curve: index} : {}), expected: sig6(value), tolerancePct: pct > 0 ? pct : 5});
                }
            });
        });
    });
    return expectations.length ? {run, expectations: expectations.slice(0, 64)} : null;
}

/**
 * Mount the builder on the editing form.
 */
export async function init() {
    const host = document.getElementById('qtype-electrolab-builder');
    const startEl = document.getElementById('id_startcircuit');
    const checksEl = document.getElementById('id_checks');
    if (!host || !startEl || !checksEl) {
        return;
    }
    await load();
    const texts = {};
    (await getStrings(KEYS.map((key) => ({key, component: 'qtype_electrolab'})))).forEach((text, i) => {
        texts[KEYS[i]] = text;
    });
    const uniq = Math.random().toString(36).slice(2, 8);
    const {html, js} = await Templates.renderForPromise('qtype_electrolab/builder', {
        uniq,
        structural: STRUCTURAL.map((s) => ({value: s.value, number: s.number, label: texts['check_' + s.value]})),
    });
    Templates.replaceNodeContents(host, html, js);
    const q = (selector) => host.querySelector(selector);

    let checks = parseOr(checksEl.value, []);
    if (!Array.isArray(checks)) {
        checks = [];
    }
    let start = parseOr(startEl.value, null);
    if (!start || validateCircuit(start) !== null) {
        start = {schema: 'electrolab-v1', nodes: [], wires: []};
    } else {
        start = place(start);
    }

    const workspace = new Workspace(q('[data-region="board"]'), {
        circuit: start,
        lockable: true,
        showPresets: true,
        onChange: (circuit) => {
            startEl.value = JSON.stringify(circuit, null, 1);
            fillMeters(circuit);
        },
    });
    const fillMeters = (circuit) => {
        const select = q('[data-field="predictmeter"]');
        if (!select) {
            return;
        }
        const chosen = select.value;
        select.textContent = '';
        circuit.nodes.filter((n) => PREDICT_METERS[n.type]).forEach((n) => {
            const option = document.createElement('option');
            option.value = n.id;
            option.textContent = n.label || n.id;
            option.selected = n.id === chosen;
            select.appendChild(option);
        });
    };
    await workspace.ready;
    fillMeters(workspace.getCircuit());
    const allowed = start.constraints && start.constraints.allowedTypes;
    const allowedInput = q('[data-field="allowed"]');
    allowedInput.value = Array.isArray(allowed) ? allowed.join(', ') : '';

    const picker = q('[data-region="allowed-picker"]');
    const syncPicker = () => {
        if (!picker) {
            return;
        }
        const selected = new Set(allowedInput.value.split(',').map((s) => s.trim().toUpperCase()).filter(Boolean));
        picker.querySelectorAll('input[type="checkbox"]').forEach((cb) => {
            cb.checked = selected.has(cb.value);
        });
    };
    if (picker) {
        TYPES.filter((type) => type !== 'JUNCTION').forEach((type) => {
            const label = document.createElement('label');
            label.className = 'btn btn-outline-secondary btn-sm mb-0';
            const cb = document.createElement('input');
            cb.type = 'checkbox';
            cb.value = type;
            cb.className = 'mr-1';
            label.append(cb, document.createTextNode(filterString('type_' + type)));
            picker.append(label);
        });
        syncPicker();
        picker.addEventListener('change', () => {
            const chosen = [...picker.querySelectorAll('input:checked')].map((cb) => cb.value);
            allowedInput.value = chosen.join(', ');
            workspace.setAllowedTypes(chosen);
        });
    }

    const showError = (message) => {
        const box = q('[data-region="builder-error"]');
        box.textContent = message;
        box.classList.toggle('d-none', message === '');
    };
    const renderChecks = async() => {
        checksEl.value = JSON.stringify(checks, null, 1);
        const context = {
            hasChecks: checks.length > 0,
            checks: checks.map((c, index) => ({
                index,
                typeLabel: texts['check_' + c.type] || c.type,
                label: c.label || (c.param !== undefined ? String(c.param) : ''),
                weight: c.weight || 1,
            })),
        };
        const rendered = await Templates.renderForPromise('qtype_electrolab/checklist', context);
        Templates.replaceNodeContents(q('[data-region="checklist"]'), rendered.html, rendered.js);
    };
    const nextId = () => 'C' + (checks.reduce((max, c) => Math.max(max, Number((c.id || '').slice(1)) || 0), 0) + 1);
    const common = () => ({
        id: nextId(),
        weight: Math.max(1, Number(q('[data-field="weight"]').value) || 1),
        ...(q('[data-field="partial"]').checked ? {partial: true} : {}),
    });
    // Actions that change the checks together with the meta data of the starting circuit; each returns false after an error.
    const own = {
        'add-sweep': (circuit) => {
            const found = sweepExpectations(circuit, Number(q('[data-field="tolerancepct"]').value));
            if (!found) {
                showError(texts.builder_error_sweep);
                return false;
            }
            const label = [...new Set(found.expectations.map((x) => x.signal))].join(', ');
            checks.push({...common(), type: 'dc_sweep_measure', label, ...found});
            return true;
        },
        'add-table': (circuit) => {
            const table = circuit.meta && circuit.meta.table;
            if (!table || !Array.isArray(table.rows) || !table.rows.length) {
                showError(texts.builder_error_table);
                return false;
            }
            const pct = Number(q('[data-field="tolerancepct"]').value);
            checks.push({...common(), type: 'table', label: table.columns.join(', '), columns: table.columns,
                points: table.rows.map((row) => ({set: row.set})), ...(pct > 0 ? {tolerancePct: pct} : {})});
            // The readings of the author must not reach the student: only the columns stay in the starting circuit.
            workspace.setMeta('table', {columns: table.columns, rows: []});
            return true;
        },
        'remove-check': (circuit, button) => {
            const [removed] = checks.splice(Number(button.dataset.index), 1);
            if (removed && removed.type === 'predict') {
                workspace.setMeta('predict', undefined);
            } else if (removed && removed.type === 'diagnose') {
                workspace.setMeta('diagnose', undefined);
            }
            return true;
        },
        'add-predict': (circuit) => {
            const meter = circuit.nodes.find((n) => n.id === q('[data-field="predictmeter"]').value);
            if (!meter || !PREDICT_METERS[meter.type]) {
                showError(texts.builder_no_meter);
                return false;
            }
            const pct = Number(q('[data-field="tolerancepct"]').value);
            const list = Array.isArray(circuit.meta && circuit.meta.predict) ? circuit.meta.predict.slice() : [];
            const id = 'p' + (list.reduce((max, x) => Math.max(max, Number(String(x.id).slice(1)) || 0), 0) + 1);
            list.push({id, label: meter.label || meter.id, node: meter.id, ...PREDICT_METERS[meter.type]});
            const item = {id, ...(pct > 0 ? {tolerancePct: pct} : {})};
            const existing = checks.find((c) => c.type === 'predict');
            if (existing) {
                existing.items.push(item);
                existing.label = existing.items.map((x) => x.id).join(', ');
            } else {
                checks.push({...common(), type: 'predict', label: id, items: [item]});
            }
            workspace.setMeta('predict', list);
            return true;
        },
        'add-diagnose': (circuit) => {
            if (circuit.nodes.filter((n) => n.fault).length !== 1 || checks.some((c) => c.type === 'diagnose')) {
                showError(texts.builder_error_fault);
                return false;
            }
            checks.push({...common(), type: 'diagnose', label: circuit.nodes.find((n) => n.fault).label || ''});
            workspace.setMeta('diagnose', {});
            return true;
        },
        'test-checks': (circuit) => {
            const box = q('[data-region="test-results"]');
            if (!box) {
                return false;
            }
            box.classList.remove('d-none');
            if (!checks.length) {
                box.className = 'alert alert-info py-2 px-3 mt-2';
                box.textContent = texts.builder_test_empty;
                return false;
            }
            const report = evaluateChecks(circuit, checks, {
                solveCircuit, lcrReading, runTransient, signal, measure, valueAt, analyzeAc, sweepAc, acSweepMeasure,
                runSweep, sweepSignal, sweepMeasure,
            });
            box.className = `alert ${report.passed === report.total ? 'alert-success' : 'alert-warning'} py-2 px-3 mt-2`;
            const list = document.createElement('ul');
            list.className = 'mb-0 pl-3';
            report.results.forEach((r) => {
                const li = document.createElement('li');
                const name = (texts['check_' + r.type] || r.type) + (r.label ? ` (${r.label})` : '');
                const status = r.passed ? texts.builder_test_pass : texts.builder_test_fail;
                li.textContent = r.skipped ? `${name}: ${texts.builder_test_skip}` :
                    `${status}: ${name} [${Math.round(r.fraction * 100)}%]`;
                list.append(li);
            });
            const head = document.createElement('div');
            head.className = 'font-weight-bold mb-1';
            head.textContent = `${report.passed}/${report.total} (${report.percent}%)`;
            box.replaceChildren(head, list);
            return false;
        },
    };
    host.addEventListener('click', (e) => {
        const button = e.target.closest('[data-action]');
        if (!button) {
            return;
        }
        showError('');
        const circuit = workspace.getCircuit();
        if (own[button.dataset.action]) {
            if (!own[button.dataset.action](circuit, button)) {
                return;
            }
        } else if (button.dataset.action === 'add-measure') {
            const solved = solveCircuit(circuit);
            const tolerance = Number(q('[data-field="tolerance"]').value);
            const pct = Number(q('[data-field="tolerancepct"]').value);
            const withPct = (exp) => (pct > 0 ? {...exp, tolerancePct: pct} : exp);
            const expectations = [];
            if (solved.status === 'ok') {
                circuit.nodes.filter((n) => n.type === 'LCR_METER').forEach((n) => {
                    expectations.push(...lcrExpectations(circuit, n.id, pct > 0 ? pct : 2));
                });
                circuit.nodes.filter((n) => TYPES.includes(n.type)).forEach((n) => {
                    if (n.type === 'VOLTMETER') {
                        expectations.push(withPct({node: n.id, metric: 'voltage', expected: solved.voltages[n.id]}));
                    } else if (n.type === 'AMMETER') {
                        expectations.push(withPct({node: n.id, metric: 'current', expected: solved.currents[n.id]}));
                    } else if (n.type === 'WATTMETER') {
                        expectations.push(withPct({node: n.id, metric: 'power', expected: solved.powers[n.id]}));
                    } else if (n.type === 'OHMMETER' && n.props && n.props.mode === 1) {
                        const reading = solved.resistances[n.id];
                        expectations.push(reading === null ? {node: n.id, metric: 'diode_test', expected: 'ol'} :
                            {node: n.id, metric: 'diode_test', expected: reading, tolerance: 0.05});
                    } else if (n.type === 'OHMMETER' && solved.resistances[n.id] !== null) {
                        expectations.push(withPct({node: n.id, metric: 'resistance', expected: solved.resistances[n.id]}));
                    } else if (n.type === 'FUSE') {
                        expectations.push({node: n.id, metric: 'fuse_blown', expected: solved.fuses[n.id].blown});
                    } else if (n.type === 'LAMP') {
                        expectations.push({node: n.id, metric: 'lamp_lit', expected: solved.lamps[n.id].brightness > 0.01});
                    } else if (n.type === 'LED') {
                        expectations.push({node: n.id, metric: 'led_lit', expected: solved.leds[n.id].lit});
                    } else if (n.type === 'OPAMP') {
                        expectations.push(withPct({node: n.id, metric: 'voltage', expected: solved.voltages[n.id]}));
                        expectations.push({node: n.id, metric: 'opamp_state', expected: solved.opamps[n.id].state});
                    } else if (n.type === 'REGULATOR') {
                        expectations.push(withPct({node: n.id, metric: 'voltage', expected: solved.voltages[n.id]}));
                        expectations.push({node: n.id, metric: 'regulator_state', expected: solved.regulators[n.id].state});
                    } else if (solved.thyristors && solved.thyristors[n.id]) {
                        expectations.push({node: n.id, metric: 'thyristor_state', expected: solved.thyristors[n.id].state});
                    } else if (solved.semis[n.id]) {
                        const semi = solved.semis[n.id];
                        expectations.push({node: n.id, metric: 'region', expected: semi.region});
                        (SEMI_KEYS[n.type] || []).forEach((key) => {
                            expectations.push({
                                node: n.id + ':' + key, metric: 'semi_value', expected: semi[key], tolerancePct: pct > 0 ? pct : 5,
                            });
                        });
                    }
                });
            }
            if (!expectations.length) {
                showError(texts.builder_error_measure);
                return;
            }
            checks.push({
                ...common(), type: 'dc_measure', label: expectations.map((x) => x.node).join(', '),
                ...(tolerance > 0 ? {tolerance} : {}), expectations,
            });
        } else if (button.dataset.action === 'add-tran') {
            const pct = Number(q('[data-field="tolerancepct"]').value);
            const settings = isDynamic(circuit) ? settingsOf(circuit) : null;
            const run = settings ? runTransient(circuit, settings) : null;
            const expectations = run && run.status === 'ok' ? waveExpectations(run, settings.probes, pct > 0 ? pct : 5) : [];
            if (!expectations.length) {
                showError(texts.builder_error_tran);
                return;
            }
            checks.push({
                ...common(), type: 'tran_measure', label: [...new Set(expectations.map((x) => x.signal))].join(', '),
                run: {tstop: settings.tstop, dt: settings.dt, method: settings.method, ic: settings.ic}, expectations,
            });
        } else if (button.dataset.action === 'add-ac') {
            const pct = Number(q('[data-field="tolerancepct"]').value);
            const added = acChecks(circuit, pct, common);
            if (!added.length) {
                showError(texts.builder_error_ac);
                return;
            }
            checks.push(...added);
        } else if (button.dataset.action === 'add-structural') {
            const type = q('[data-field="structural"]').value;
            const param = q('[data-field="param"]').value.trim();
            const spec = STRUCTURAL.find((s) => s.value === type);
            const check = {...common(), type, label: param};
            if (spec.number) {
                if (!/^\d+$/.test(param)) {
                    showError(texts.builder_error_number);
                    return;
                }
                check.max = Number(param);
            } else {
                check.types = param.split(',').map((s) => s.trim()).filter((s) => s !== '');
            }
            checks.push(check);
        } else {
            return;
        }
        renderChecks();
    });
    host.addEventListener('change', (e) => {
        if (e.target.matches('[data-field="allowed"]')) {
            workspace.setAllowedTypes(e.target.value.split(',').map((s) => s.trim().toUpperCase()).filter((s) => s !== ''));
            syncPicker();
        }
    });
    startEl.addEventListener('change', () => {
        const circuit = parseOr(startEl.value, null);
        if (circuit && validateCircuit(circuit) === null) {
            workspace.load(place(circuit));
        }
    });
    checksEl.addEventListener('change', () => {
        const parsed = parseOr(checksEl.value, null);
        if (Array.isArray(parsed)) {
            checks = parsed;
            renderChecks();
        }
    });
    await renderChecks();
}
