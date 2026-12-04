# moodle-qtype_electrolab

`qtype_electrolab` is an auto-graded Moodle question type where students build, modify, measure or troubleshoot analog and electrical engineering circuits and Moodle re-simulates and grades their answers on the server in PHP. Part of the ElectroLab family (`filter_electrolab`, `tiny_electrolab`, `qtype_electrolab`).

Version 1.0.0 (stable) requires `filter_electrolab` 1.0.0 (`2026120310`) and mirrors the full simulator engine in PHP:

- `dc_measure`: voltages, currents, powers, resistances, fuse/lamp/LED states, semiconductor operating regions and values, op-amp output voltage and state, thyristor/triac/diac state (`thyristor_state`: `on` or `off`); the illuminance `lux` of a light sensitive part may be changed by the student; `diode_test` reads a multimeter in diode test mode (volts or `ol`); instruments: `abs_error` and `rel_error` of a meter with a range and accuracy class, `charge` and `energy` of a capacitor (DC cannot tell how series capacitors share a voltage, measure those with `tran_measure`), `capacitance`, `inductance` and `impedance` read by an `LCR_METER`. The `counter` measurement of `tran_measure` (signal `v:ID`) reads a `FREQ_COUNTER`.
- `tran_measure`: transient waveform measurements (min, max, final, RMS, rise time, tau).
- `ac_measure`: AC and three-phase phasors, impedance, power factor and Bode -3 dB cutoff frequency.
- `dc_sweep_measure`: values, slopes, crossings, minima and maxima on the characteristics of a DC sweep.
- `table`: the readings the student recorded in the measurement table, compared with the simulation at the same settings.
- `predict` and `diagnose`: predict-then-measure and fault diagnosis (open, short, value too high/low) with locked/hidden parts and tamper detection.
- Structural checks: `max_parts`, `allowed_parts`, `forbidden_parts`.

Live demo: https://demo.codelabedu.com

Development: `bash devtools/sync-electrolab.sh` from `C:\tsp` (lint, build and install into the WSL Moodle).
