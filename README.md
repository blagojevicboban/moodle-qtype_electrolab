# moodle-qtype_electrolab

qtype_electrolab: question type where students build a DC circuit and it is graded by measurements. ElectroLab is the analog electronics and electrical engineering family (`filter_electrolab`, `tiny_electrolab`,
`qtype_electrolab`). Version 0.8.0 is an alpha: DC networks with voltage and current sources, resistors, potentiometers, switches, lamps, fuses, LEDs
and voltmeters, ammeters, wattmeters and ohmmeters, plus diodes, Zener diodes, bipolar and MOS transistors, and transients with capacitors, inductors, wave generators an oscilloscope, and AC analysis with phasors, impedance, power, Bode plots and transformers, and three-phase systems with star and delta connections, neutral current and power measurement. Operational amplifiers and small-signal AC analysis of transistor stages (amplifiers) are included. Fault finding exercises have hidden faults (open, short, value drift), hidden values, predict-then-measure and diagnosis questions.

Embed a circuit in any text that the filter processes:

```html
<div data-electrolab="1" data-preset="voltage_divider"></div>
<div data-electrolab="1" data-mode="readonly" data-circuit='{"schema":"electrolab-v1", ...}'></div>
```

Attributes: `data-preset` (ohms_law, voltage_divider, parallel_kcl, led_switch, pot_divider, loaded_divider, wheatstone, superposition, current_divider, staircase_switch, fuse_protection, lamp_power, max_power, thevenin), `data-circuit` (electrolab-v1 JSON),
`data-mode` (`sandbox` or `readonly`), `data-analyzer="0"` (hide the table of voltages and currents),
`data-presets="0"` (hide the exercise menu).

Development: `bash devtools/sync-electrolab.sh` from `C:\tsp` (lint, build and install into the WSL Moodle).
