<?php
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
 * Strings for component 'qtype_electrolab', language 'de'.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Lab-Tutor-Hinweise';
$string['aihints_desc'] = 'Lernenden erlauben, bei dieser Frage schrittweise Hinweise vom Lab Tutor anzufordern';
$string['aihints_help'] = 'Wenn aktiviert und das optionale Plugin Lab Tutor (local_labtutor) auf der Website aktiv ist, können Lernende schrittweise Hinweise anfordern, ohne die Lösung zu sehen.';
$string['builder_add_ac'] = 'AC-Prüfungen aus dem aktuellen AC-Panel auf dem Schaltbrett hinzufügen (Betrag und Phase der ausgewählten Zeiger, Leistungsfaktor, -3-dB-Frequenz)';
$string['builder_add_diagnose'] = 'Fehlerdiagnose hinzufügen';
$string['builder_add_measure'] = 'Messprüfung aus der aktuellen Schaltung auf dem Schaltbrett hinzufügen (Voltmeter, Amperemeter, Wattmeter, LEDs, Lampen, Sicherungen)';
$string['builder_add_predict'] = 'Vorhersage hinzufügen';
$string['builder_add_structural'] = 'Strukturprüfung hinzufügen';
$string['builder_add_sweep'] = 'Kennlinienprüfung hinzufügen';
$string['builder_add_table'] = 'Messtabellenprüfung hinzufügen';
$string['builder_add_tran'] = 'Signalformprüfung aus den aktuellen Oszilloskop-Messspitzen hinzufügen (Minimum, Maximum, Endwert, Effektivwert, Anstiegszeit, Zeitkonstante)';
$string['builder_allowed'] = 'Erlaubte Bauteiltypen für Lernende (kommagetrennt, leer für alle)';
$string['builder_error_ac'] = 'Die Schaltung auf dem Schaltbrett hat keinen Sinusgenerator und kein reaktives Bauteil, enthält Dioden oder Transistoren oder kann nicht analysiert werden. Fügen Sie zuerst einen auf Sinus eingestellten Signalgenerator, einen Kondensator, eine Spule oder einen Transformator sowie Masse hinzu.';
$string['builder_error_fault'] = 'Eine Diagnose benötigt genau ein Bauteil mit einem Fehler (in den Bauteileigenschaften festlegen) und nur eine Diagnoseprüfung.';
$string['builder_error_measure'] = 'Die Schaltung auf dem Schaltbrett kann nicht gelöst werden oder enthält kein Voltmeter, Amperemeter und keine LED. Fügen Sie zuerst Masse und mindestens ein Messgerät hinzu.';
$string['builder_error_number'] = 'Geben Sie eine ganze Zahl ein.';
$string['builder_error_predict'] = 'Die Vorhersage konnte nicht hinzugefügt werden.';
$string['builder_error_sweep'] = 'Die Schaltung auf dem Schaltbrett hat keine Quelle oder kein Potentiometer für einen Durchlauf, oder der Durchlauf kann nicht ausgeführt werden. Richten Sie zuerst das Kennlinien-Panel ein.';
$string['builder_error_table'] = 'Zeichnen Sie zuerst die erforderlichen Messpunkte in der Messtabelle des Schaltbretts auf. Die Prüfung fragt dann dieselben Punkte ab; die Tabelle muss für Lernende sichtbar sein.';
$string['builder_error_tran'] = 'Die Schaltung auf dem Schaltbrett hat kein zeitabhängiges Bauteil, kann nicht simuliert werden oder hat keine Messspitze im Oszilloskop ausgewählt. Fügen Sie zuerst einen Kondensator, eine Spule, einen Signalgenerator oder einen Zeitschalter, Masse und mindestens eine Messspitze hinzu.';
$string['builder_intro'] = 'Bauen Sie hier die Startschaltung auf und sperren Sie, was Lernende nicht ändern dürfen. Fügen Sie unten die Prüfungen hinzu.';
$string['builder_list'] = 'Prüfungen dieser Frage';
$string['builder_no_checks'] = 'Noch keine Prüfungen.';
$string['builder_no_meter'] = 'Platzieren Sie zuerst ein Messgerät auf dem Schaltbrett und wählen Sie es aus.';
$string['builder_number'] = 'Anzahl';
$string['builder_partial'] = 'Teilpunkte nach dem Anteil richtiger Messungen';
$string['builder_pick_types'] = 'Erlaubte Bauteiltypen visuell auswählen';
$string['builder_predict_meter'] = 'Vorhersage des Messwerts von';
$string['builder_remove'] = 'Entfernen';
$string['builder_structural'] = 'Strukturprüfung';
$string['builder_test_checks'] = 'Prüfungen an der aktuellen Schaltung testen';
$string['builder_test_empty'] = 'Fügen Sie vor dem Testen mindestens eine Prüfung hinzu.';
$string['builder_test_fail'] = 'FEHLGESCHLAGEN';
$string['builder_test_pass'] = 'BESTANDEN';
$string['builder_test_skip'] = 'wird hier nicht getestet, bewertet die Eingaben der Lernenden';
$string['builder_tolerance'] = 'Toleranz (V oder A)';
$string['builder_tolerance_pct'] = 'Toleranz (Prozent des erwarteten Werts, optional)';
$string['builder_types'] = 'Bauteiltypen, kommagetrennt';
$string['builder_weight'] = 'Gewichtung';
$string['check_ac_measure'] = 'AC-Messung';
$string['check_allowed_parts'] = 'Nur erlaubte Bauteile';
$string['check_dc_measure'] = 'Messung';
$string['check_dc_sweep_measure'] = 'Kennlinie (DC-Sweep)';
$string['check_diagnose'] = 'Fehlerdiagnose';
$string['check_forbidden_parts'] = 'Verbotene Bauteile';
$string['check_max_parts'] = 'Maximale Anzahl von Bauteilen';
$string['check_predict'] = 'Vorhersage';
$string['check_table'] = 'Messtabelle';
$string['check_tran_measure'] = 'Signalformmessung';
$string['checks'] = 'Prüfungen (JSON)';
$string['checks_help'] = 'Eine JSON-Liste gewichteter Prüfungen, die der Server für die eingereichte Schaltung ausführt: dc_measure, max_parts, allowed_parts und forbidden_parts. Die Bewertung ist der gewichtete Anteil bestandener Prüfungen. Üblicherweise fügen Sie Prüfungen im Editor oben hinzu und dieses Feld wird automatisch aktualisiert.';
$string['detail_diagnose_none'] = 'Es wurde keine Diagnose angegeben';
$string['detail_diagnose_ok'] = 'Das fehlerhafte Bauteil und die Fehlerart sind richtig';
$string['detail_diagnose_part'] = 'Das fehlerhafte Bauteil ist richtig, die Fehlerart jedoch nicht';
$string['detail_diagnose_wrong'] = 'Das in der Diagnose genannte Bauteil ist nicht das fehlerhafte';
$string['detail_invalid'] = 'Die Schaltung oder die Simulationseinstellungen sind ungültig';
$string['detail_measures'] = '{$a} Messungen stimmen überein';
$string['detail_no_convergence'] = 'Die Simulation ist nicht konvergiert';
$string['detail_no_ground'] = 'Die Schaltung hat keinen Masse-Bezugsknoten (0 V)';
$string['detail_open_circuit'] = 'Eine Stromquelle hat keinen Rückweg';
$string['detail_parts'] = '{$a} Bauteile verwendet (verwendet/erlaubt)';
$string['detail_predictions'] = '{$a} Schätzungen innerhalb der Toleranz';
$string['detail_short_circuit'] = 'Die Schaltung hat einen Kurzschluss';
$string['detail_sweep'] = 'Der Durchlauf dieser Prüfung kann für diese Schaltung nicht ausgeführt werden';
$string['detail_table'] = '{$a} erforderliche Messwerte richtig';
$string['detail_too_many_points'] = 'Der Durchlauf hat zu viele Punkte';
$string['detail_types_bad'] = 'Nicht erlaubte Bauteile: {$a}';
$string['detail_types_ok'] = 'Es werden nur erlaubte Bauteile verwendet';
$string['electrolabheader'] = 'ElectroLab-Schaltung';
$string['error_answer_size'] = 'Die Schaltung ist größer als die erlaubten 64 KB.';
$string['error_check_diagnose'] = 'Prüfung {$a} benötigt eine Startschaltung mit genau einem fehlerhaften Bauteil.';
$string['error_check_node'] = 'Prüfung {$a} verweist auf ein Bauteil, das in der Startschaltung nicht enthalten ist.';
$string['error_check_params'] = 'Prüfung {$a} hat fehlende oder ungültige Parameter.';
$string['error_check_predict_item'] = 'Prüfung {$a} verweist auf eine Vorhersage, die in der Startschaltung nicht definiert ist.';
$string['error_check_type'] = 'Prüfung {$a} hat einen unbekannten Typ.';
$string['error_check_weight'] = 'Prüfung {$a} benötigt eine Gewichtung größer als 0.';
$string['error_checks_json'] = 'Die Prüfungen müssen eine JSON-Liste sein.';
$string['error_circuit'] = 'Dies ist keine gültige ElectroLab-Schaltung ({$a}).';
$string['error_fault_forged'] = 'In der Antwort wurde ein Fehler hinzugefügt oder geändert: {$a}';
$string['error_forbidden_type'] = 'Die Schaltung verwendet ein Bauteil, das in dieser Frage nicht erlaubt ist: {$a}';
$string['error_locked_node'] = 'Ein gesperrtes Bauteil wurde geändert oder entfernt: {$a}';
$string['error_locked_wire'] = 'Eine gesperrte Leitung wurde entfernt: {$a}';
$string['error_predict_meta'] = 'Die Vorhersagen oder Diagnoseeinstellungen der Startschaltung sind ungültig: {$a}';
$string['error_table_analyzer'] = 'Eine Tabellenprüfung bewertet die Messtabelle, daher müssen Lernende die Analyse-Panels sehen können. Aktivieren Sie diese Option oder entfernen Sie die Tabellenprüfung.';
$string['noresponse'] = 'Keine Schaltung eingereicht.';
$string['parts_used'] = 'Verwendete Bauteile: {$a}';
$string['pleasebuildcircuit'] = 'Bitte bauen Sie die Schaltung auf.';
$string['pluginname'] = 'ElectroLab-Schaltung';
$string['pluginname_help'] = 'Lernende bauen, vervollständigen oder reparieren eine elektrische Schaltung im Browser. Der Server berechnet die Schaltung und prüft Spannungen, Ströme und Strukturregeln.';
$string['pluginnameadding'] = 'ElectroLab-Schaltungsfrage hinzufügen';
$string['pluginnameediting'] = 'ElectroLab-Schaltungsfrage bearbeiten';
$string['pluginnamesummary'] = 'Lernende bauen, vervollständigen oder reparieren eine elektrische Schaltung. Der Server berechnet sie und prüft Spannungen, Ströme und Strukturregeln.';
$string['privacy:metadata'] = 'Der Fragetyp ElectroLab speichert keine personenbezogenen Daten über die Antworten hinaus, die Moodle für jede Frage speichert.';
$string['showanalyzer'] = 'Tabelle der Spannungen und Ströme für Lernende anzeigen';
$string['showanalyzer_help'] = 'Wenn deaktiviert, wird das Analyse-Panel während des Versuchs ausgeblendet, was für Prüfungen sinnvoll ist.';
$string['startcircuit'] = 'Startschaltung (JSON)';
$string['startcircuit_help'] = 'Die electrolab-v1-Schaltung, mit der Lernende beginnen. Als gesperrt markierte Bauteile und Leitungen können nicht geändert oder entfernt werden und werden vom Server bei der Bewertung wiederhergestellt. Die optionale Liste constraints.allowedTypes begrenzt die erlaubten Bauteile. Üblicherweise bearbeiten Sie die Schaltung im Editor oben und dieses Feld folgt automatisch.';
$string['summary'] = 'Schaltung mit {$a->parts} Bauteilen: {$a->passed} von {$a->total} Prüfungen bestanden ({$a->percent}%)';
