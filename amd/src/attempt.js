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
 * Quiz attempt controller of qtype_electrolab: shows the workspace and writes only the circuit JSON into the hidden
 * answer field. The grade is computed by the server, never by this script.
 *
 * @module     qtype_electrolab/attempt
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {Workspace} from 'filter_electrolab/ui/workspace';
import {load} from 'filter_electrolab/ui/langload';
import {validate} from 'filter_electrolab/engine/circuit';
import {autoLayout} from 'filter_electrolab/ui/layout';

/**
 * Parse a circuit JSON string; null when empty or invalid.
 *
 * @param {string} text JSON text
 * @returns {object|null}
 */
function parseCircuit(text) {
    if (!text) {
        return null;
    }
    try {
        const circuit = JSON.parse(text);
        if (validate(circuit) !== null) {
            return null;
        }
        return circuit.nodes.every((n) => Number.isInteger(n.x) && Number.isInteger(n.y)) ? circuit : autoLayout(circuit);
    } catch (e) {
        return null;
    }
}

/**
 * Mount the workspace of one question.
 *
 * @param {{containerId: string, inputId: string, startCircuit: string, readOnly: boolean, analyzer: boolean}} config
 */
export async function init(config) {
    const container = document.getElementById(config.containerId);
    const input = document.getElementById(config.inputId);
    if (!container || !input) {
        return;
    }
    await load();
    const circuit = parseCircuit(input.value) || parseCircuit(config.startCircuit) ||
        {schema: 'electrolab-v1', nodes: [], wires: []};
    // The starting circuit decides what is locked and which components are allowed; keep them in an answer that
    // was saved earlier, the server restores them anyway.
    const workspace = new Workspace(container, {
        circuit,
        editable: !config.readOnly,
        analyzer: config.analyzer,
        showPresets: false,
        onChange: (current) => {
            if (!config.readOnly) {
                input.value = JSON.stringify(current);
            }
        },
    });
    await workspace.ready;
}
