# Changelog

## 1.3.0 - 2027-01-01 (stable)
- New option *Lab Tutor hints* of a question: with the plugin `local_labtutor` 0.8.0 or later installed and switched on, students can ask for hints on that question, also in a quiz. Off by default. The option is kept in Moodle XML and in backups.

## 1.2.0 - 2026-12-27 (stable)
- Authoring UX: added "Test checks on current circuit" (`checker-lazy.js`) and a visual component type picker for `allowedTypes` in the question editing form, with English and Serbian strings.
- The test follows the metrics and default tolerances of the server. Checks of what the student enters (prediction, diagnosis, measurement table) are listed as not tested.
- Performance: lazy-loaded `edit-lazy.js`, `checker-lazy.js` and `filter_electrolab/*-lazy` modules via dynamic `import()`.
- Aligned `dc_simulator::MAX_BYTES` to 256 KB (`262144`), matching `assignsubmission_electrolab`.
- Added Node unit tests (`tests/checker.test.mjs`) to GitHub Actions CI and updated Marketplace `description.html` with all four ElectroLab plugins.
- Requires `filter_electrolab` 1.4.0 (`2026122702`).

## 1.1.4 - 2026-12-24 (stable)
- Fixed: images in hints and in the feedback are shown to the student.

## 1.1.3 - 2026-12-24 (stable)
- Fixed: the edit form shows the saved feedback and hints again.

## 1.1.2 - 2026-12-10 (stable)

- Added the help string of the question type, so that the question edit form no longer shows a debugging notice when developer debugging is on (the same defect as in qtype_logiclab).

## 1.1.1 - 2026-12-05 (stable)
- New question type icon (a resistor), different from LogicLab.

## 1.1.0 (2026-12-05)

- Requires `filter_electrolab` 1.1.0 (`2026120500`).
- PHP mirror of the 1.1.0 simulator: voltage regulators, real generator, autotransformer, controlled sources, JFETs, thyristor, triac and diac, optoelectronics, logic gates with voltage levels, junctions, transformer coupling in transient analysis, resistor temperature and coil geometry.
- Grading of DC sweep characteristics and measurement tables, and of the new measuring instruments; a table check requires the analyzer.
- Moodle XML export and import, saved hints and sample question banks for Electronics 2 and the fundamentals of electrical engineering.

## 1.0.0 (2026-12-03)

- First stable release (`MATURITY_STABLE`), requiring `filter_electrolab` 1.0.0 (`2026120310`).
- PHP mirror `faults.php` supports faults on three-phase parts and operational amplifiers (30 golden-fault cases in sync with
  `filter_electrolab`).
- Question builder `add-ac` now records three-phase phasor signals (`v:id:a`, `i:id:a`, etc.) and three-phase total power factor
  (`p:id:total`), verified in browser tests.
- Added Moodle Plugins Marketplace `description.html` and updated documentation.

## 0.8.0 (2026-12-03)

- Phase E, fault finding (see filter_electrolab). The solver of every check applies the hidden fault of a part (PHP mirror
  faults.php).
- New check `predict`: the student enters an estimate for each quantity of meta.predict of the starting circuit and the server
  compares it with its own simulation (default tolerance 5 percent, per item tolerance and tolerancePct, partial credit).
- New check `diagnose`: the student names the faulty part and the kind of fault (open, short, value too high, value too low); the right
  part with a wrong kind gives half the score when the check allows partial credit.
- A part with a fault or hidden values is fixed like a locked part, and a student cannot add or change a fault in the answer.
- Builder: a fault and hidden values in the inspector, buttons to add a prediction from a meter on the board and a diagnosis check.
- Tests: fault golden corpus, verifier tests of both checks and of attempts to forge a fault.

## 0.7.0 (2026-12-03)

- Phase D, op-amps and amplifiers (see filter_electrolab). New metric opamp_state (linear, sat_high, sat_low) for an op-amp and a builder button for it; PHP mirror opamp_model.php with the op-amp in the DC, transient and AC simulators, small-signal AC for diodes and transistors; golden corpora extended and checked for JS and PHP agreement.

## 0.6.0 (2026-12-03)

- Phase T, three-phase systems (see filter_electrolab). The check ac_measure reads phase and line voltages, line, phase and neutral currents and the total power of three-phase parts (v:ID:ab, i:ID:n, p:ID:total); PHP mirror three_phase.php; 14 three-phase golden cases.

## 0.5.0 (2026-12-03)

- Phase C, AC circuits (see filter_electrolab). New check ac_measure (phasors, impedance, power, gain, phase, -3 dB frequency, bandwidth, Q) and a builder button that creates the checks from the AC panel.

## 0.4.0 (2026-12-03)

- New check type `tran_measure`: the server runs a transient analysis with the settings of the question and compares the value at
  a time, the minimum, maximum, peak to peak, mean, RMS, final value, rise time or time constant of any signal. Without an
  explicit tolerance 5 percent is allowed.
- The builder adds a waveform check from the oscilloscope probes of the circuit on the board.
- PHP mirror of the transient solver, checked against the same 23 golden cases as the JavaScript engine.

## 0.3.0 (2026-12-03)

- New measurements for semiconductors: operating region and operating-point values (Ic, Vce, Id, Vds). The builder records them for every transistor on the board with a percent tolerance (5 by default).
- PHP mirror of the Newton solver, checked against the same 39 golden cases as the JavaScript engine.

## 0.2.0 (2026-12-03)

- New measurements: power, pin voltage, resistance (ohmmeter), fuse blown, lamp lit and lamp safe, with an optional tolerance in
  percent. The builder adds a check for every meter, lamp and fuse on the board.
- Potentiometer position and switch states are runtime state: students may change them without breaking the template check.

## 0.1.0 (2026-12-03)

- First alpha. DC circuit simulator (modified nodal analysis) with voltage source, ground, resistor, switch, LED, voltmeter and
  ammeter, four exercises, TinyMCE builder and a question type graded by measurements, part counts and forbidden parts.
- Started from the DC mode of LogicLab, which stays as it is.
