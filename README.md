# moodle-qtype_electrolab

**Website:** [ElectroLab on CodeLab Edu](https://codelabedu.com/electronics-simulator-moodle) · [playground](https://codelabedu.com/play-electrolab) · [free question packs](https://codelabedu.com/packs)

`qtype_electrolab` is an auto-graded Moodle question type where students build, modify, measure or troubleshoot analog and electrical engineering circuits and Moodle re-simulates and grades their answers on the server in PHP. Part of the ElectroLab family (`filter_electrolab`, `tiny_electrolab`, `qtype_electrolab`).

Version 1.1.0 (stable) requires `filter_electrolab` 1.1.0 (`2026120500`) and mirrors the full simulator engine in PHP:

- `dc_measure`: voltages, currents, powers, resistances, fuse/lamp/LED states, semiconductor operating regions and values, op-amp output voltage and state, thyristor/triac/diac state (`thyristor_state`: `on` or `off`); the illuminance `lux` of a light sensitive part may be changed by the student; `diode_test` reads a multimeter in diode test mode (volts or `ol`); instruments: `abs_error` and `rel_error` of a meter with a range and accuracy class, `charge` and `energy` of a capacitor (DC cannot tell how series capacitors share a voltage, measure those with `tran_measure`), `capacitance`, `inductance` and `impedance` read by an `LCR_METER`. The `counter` measurement of `tran_measure` (signal `v:ID`) reads a `FREQ_COUNTER`.
- `tran_measure`: transient waveform measurements (min, max, final, RMS, rise time, tau).
- `ac_measure`: AC and three-phase phasors, impedance, power factor and Bode -3 dB cutoff frequency.
- `dc_sweep_measure`: values, slopes, crossings, minima and maxima on the characteristics of a DC sweep.
- `table`: the readings the student recorded in the measurement table, compared with the simulation at the same settings.
- `predict` and `diagnose`: predict-then-measure and fault diagnosis (open, short, value too high/low) with locked/hidden parts and tamper detection.
- Structural checks: `max_parts`, `allowed_parts`, `forbidden_parts`.

Live demo: https://demo.codelabedu.com

## Sample question banks

The `examples/` folder holds 49 ready-made questions in Moodle XML, written in Serbian (Latin script) after the Serbian vocational curriculum:

| File | Topic | Questions |
|---|---|---|
| `examples/electronics-2/1-semiconductors.xml` | Electronics: semiconductor components | 8 |
| `examples/electronics-2/2-amplifiers-and-supplies.xml` | Electronics: amplifiers and power supplies | 8 |
| `examples/electronics-2/3-digital.xml` | Electronics: introduction to digital circuits | 6 |
| `examples/fee/1-dc-circuits.xml` | Fundamentals of electrical engineering: DC circuits | 8 |
| `examples/fee/2-capacitors-coils-instruments.xml` | Fundamentals of electrical engineering: capacitors, coils and instruments | 6 |
| `examples/fee/3-ac-circuits.xml` | Fundamentals of electrical engineering: AC circuits | 7 |
| `examples/fee/4-three-phase.xml` | Fundamentals of electrical engineering: three-phase systems | 6 |

To use them, open the question bank of a course, choose **Import**, select the **Moodle XML format** and upload one file. The folder is not part of the release ZIP; download it from the repository. `tests/examples_test.php` imports every file and grades a reference solution of every question.

Development: `bash devtools/sync-electrolab.sh` from `C:\tsp` (lint, build and install into the WSL Moodle).

## Support the project

This plugin is free and open source, and every feature in it stays free. If it is useful in your teaching, you can support its development:

- [Sponsor on GitHub](https://github.com/sponsors/blagojevicboban)
- [Donate via PayPal](https://paypal.me/blagojevicboban)

A donation is voluntary. It does not unlock features or buy support. Bug reports and ideas are just as welcome in the issue tracker of this repository.
