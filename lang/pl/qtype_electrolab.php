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
 * Strings for component 'qtype_electrolab', language 'pl'.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Wskazówki Lab Tutor';
$string['aihints_desc'] = 'Pozwól studentom prosić Lab Tutor o stopniowe wskazówki w tym pytaniu';
$string['aihints_help'] = 'Po włączeniu i gdy opcjonalna wtyczka Lab Tutor (local_labtutor) jest aktywna w witrynie, studenci mogą prosić o stopniowe wskazówki bez oglądania rozwiązania.';
$string['builder_add_ac'] = 'Dodaj testy AC z bieżącego panelu AC na płytce (moduł i faza wybranych wskazów, współczynnik mocy, częstotliwość -3 dB)';
$string['builder_add_diagnose'] = 'Dodaj diagnostykę usterki';
$string['builder_add_measure'] = 'Dodaj test pomiarowy z bieżącego obwodu na płytce (woltomierze, amperomierze, watomierze, diody LED, żarówki, bezpieczniki)';
$string['builder_add_predict'] = 'Dodaj przewidywanie';
$string['builder_add_structural'] = 'Dodaj test strukturalny';
$string['builder_add_sweep'] = 'Dodaj test charakterystyki';
$string['builder_add_table'] = 'Dodaj test tabeli pomiarów';
$string['builder_add_tran'] = 'Dodaj test przebiegu czasowego z bieżących sond oscyloskopu na płytce (minimum, maksimum, wartość końcowa, RMS, czas narastania, stała czasowa)';
$string['builder_allowed'] = 'Dozwolone typy elementów dla studentów (rozdzielone przecinkami, puste = wszystkie)';
$string['builder_error_ac'] = 'Obwód na płytce nie ma generatora sinusoidalnego i elementu reaktancyjnego, zawiera diody lub tranzystory albo nie można go przeanalizować. Dodaj najpierw generator ustawiony na sinus, kondensator, cewkę lub transformator oraz masę.';
$string['builder_error_fault'] = 'Diagnostyka wymaga dokładnie jednego elementu z usterką (ustaw ją we właściwościach elementu) oraz tylko jednego testu diagnostycznego.';
$string['builder_error_measure'] = 'Obwodu na płytce nie można rozwiązać albo nie ma na nim woltomierza, amperomierza ani diody LED. Dodaj najpierw masę i co najmniej jeden miernik.';
$string['builder_error_number'] = 'Wpisz liczbę całkowitą.';
$string['builder_error_predict'] = 'Nie udało się dodać przewidywania.';
$string['builder_error_sweep'] = 'Obwód na płytce nie ma źródła ani potencjometru do przemiatania albo przemiatania nie można uruchomić. Skonfiguruj najpierw panel charakterystyki.';
$string['builder_error_table'] = 'Zapisz najpierw wymagane punkty w tabeli pomiarów na płytce. Test zapyta studenta o te same punkty; tabela musi być widoczna dla studenta.';
$string['builder_error_tran'] = 'Obwód na płytce nie ma elementu zależnego od czasu, nie można go zasymulować albo w oscyloskopie nie wybrano żadnej sondy. Dodaj najpierw kondensator, cewkę, generator przebiegów lub przełącznik czasowy, masę i co najmniej jedną sondę.';
$string['builder_intro'] = 'Zbuduj tutaj obwód początkowy i zablokuj to, czego studenci nie mogą zmieniać. Dodaj testy poniżej.';
$string['builder_list'] = 'Testy tego pytania';
$string['builder_no_checks'] = 'Brak testów.';
$string['builder_no_meter'] = 'Umieść miernik na płytce i najpierw go zaznacz.';
$string['builder_number'] = 'Liczba';
$string['builder_partial'] = 'Częściowa punktacja według udziału poprawnych pomiarów';
$string['builder_pick_types'] = 'Wybierz dozwolone typy elementów wizualnie';
$string['builder_predict_meter'] = 'Przewidywanie odczytu miernika';
$string['builder_remove'] = 'Usuń';
$string['builder_structural'] = 'Test strukturalny';
$string['builder_test_checks'] = 'Przetestuj testy na bieżącym obwodzie';
$string['builder_test_empty'] = 'Dodaj co najmniej jeden test przed testowaniem.';
$string['builder_test_fail'] = 'BŁĄD';
$string['builder_test_pass'] = 'OK';
$string['builder_test_skip'] = 'nie jest tutaj testowane, ocenia to, co wpisze student';
$string['builder_tolerance'] = 'Tolerancja (V lub A)';
$string['builder_tolerance_pct'] = 'Tolerancja (procent wartości oczekiwanej, opcjonalnie)';
$string['builder_types'] = 'Typy elementów, rozdzielone przecinkami';
$string['builder_weight'] = 'Waga';
$string['check_ac_measure'] = 'Pomiar AC';
$string['check_allowed_parts'] = 'Tylko dozwolone elementy';
$string['check_dc_measure'] = 'Pomiar';
$string['check_dc_sweep_measure'] = 'Charakterystyka (przemiatanie DC)';
$string['check_diagnose'] = 'Diagnostyka usterki';
$string['check_forbidden_parts'] = 'Zabronione elementy';
$string['check_max_parts'] = 'Maksymalna liczba elementów';
$string['check_predict'] = 'Przewidywanie';
$string['check_table'] = 'Tabela pomiarów';
$string['check_tran_measure'] = 'Pomiar przebiegu';
$string['checks'] = 'Testy (JSON)';
$string['checks_help'] = 'Lista JSON ważonych testów uruchamianych przez serwer na przesłanym obwodzie: dc_measure, max_parts, allowed_parts i forbidden_parts. Ocena to ważony udział zaliczonych testów. Zazwyczaj dodajesz testy w edytorze powyżej, a to pole aktualizuje się automatycznie.';
$string['detail_diagnose_none'] = 'Nie podano diagnozy';
$string['detail_diagnose_ok'] = 'Uszkodzony element i rodzaj usterki są poprawne';
$string['detail_diagnose_part'] = 'Uszkodzony element jest poprawny, ale rodzaj usterki nie';
$string['detail_diagnose_wrong'] = 'Element wskazany w diagnozie nie jest uszkodzony';
$string['detail_invalid'] = 'Obwód lub ustawienia symulacji są nieprawidłowe';
$string['detail_measures'] = '{$a} zgodnych pomiarów';
$string['detail_no_convergence'] = 'Symulacja nie osiągnęła zbieżności';
$string['detail_no_ground'] = 'Obwód nie ma węzła odniesienia masy (0 V)';
$string['detail_open_circuit'] = 'Źródło prądowe nie ma ścieżki powrotnej';
$string['detail_parts'] = 'Użyto {$a} elementów (użyto/dozwolono)';
$string['detail_predictions'] = '{$a} oszacowań w granicach tolerancji';
$string['detail_short_circuit'] = 'W obwodzie występuje zwarcie';
$string['detail_sweep'] = 'Nie można uruchomić przemiatania tego testu na obwodzie';
$string['detail_table'] = '{$a} wymaganych odczytów poprawnych';
$string['detail_too_many_points'] = 'Przemiatanie ma zbyt wiele punktów';
$string['detail_types_bad'] = 'Niedozwolone elementy: {$a}';
$string['detail_types_ok'] = 'Użyto wyłącznie dozwolonych elementów';
$string['electrolabheader'] = 'Obwód ElectroLab';
$string['error_answer_size'] = 'Obwód przekracza dozwolony limit 64 KB.';
$string['error_check_diagnose'] = 'Test {$a} wymaga obwodu początkowego z dokładnie jednym uszkodzonym elementem.';
$string['error_check_node'] = 'Test {$a} odwołuje się do elementu, którego nie ma w obwodzie początkowym.';
$string['error_check_params'] = 'Test {$a} ma brakujące lub nieprawidłowe parametry.';
$string['error_check_predict_item'] = 'Test {$a} odwołuje się do przewidywania niezdefiniowanego w obwodzie początkowym.';
$string['error_check_type'] = 'Test {$a} ma nieznany typ.';
$string['error_check_weight'] = 'Test {$a} wymaga wagi większej niż 0.';
$string['error_checks_json'] = 'Testy muszą być listą JSON.';
$string['error_circuit'] = 'To nie jest prawidłowy obwód ElectroLab ({$a}).';
$string['error_fault_forged'] = 'W odpowiedzi dodano lub zmieniono usterkę: {$a}';
$string['error_forbidden_type'] = 'Obwód używa elementu niedozwolonego w tym pytaniu: {$a}';
$string['error_locked_node'] = 'Zablokowany element został zmieniony lub usunięty: {$a}';
$string['error_locked_wire'] = 'Zablokowany przewód został usunięty: {$a}';
$string['error_predict_meta'] = 'Ustawienia przewidywań lub diagnostyki obwodu początkowego są nieprawidłowe: {$a}';
$string['error_table_analyzer'] = 'Test tabeli ocenia tabelę pomiarów, więc student musi widzieć panele analizatora. Włącz tę opcję lub usuń test tabeli.';
$string['noresponse'] = 'Nie przesłano obwodu.';
$string['parts_used'] = 'Użyte elementy: {$a}';
$string['pleasebuildcircuit'] = 'Zbuduj obwód.';
$string['pluginname'] = 'Obwód ElectroLab';
$string['pluginname_help'] = 'Student buduje, uzupełnia lub naprawia obwód elektryczny w przeglądarce. Serwer rozwiązuje obwód i sprawdza napięcia, prądy oraz reguły struktury.';
$string['pluginnameadding'] = 'Dodawanie pytania z obwodem ElectroLab';
$string['pluginnameediting'] = 'Edycja pytania z obwodem ElectroLab';
$string['pluginnamesummary'] = 'Student buduje, uzupełnia lub naprawia obwód elektryczny. Serwer go rozwiązuje i sprawdza napięcia, prądy oraz reguły struktury.';
$string['privacy:metadata'] = 'Typ pytania ElectroLab nie przechowuje żadnych danych osobowych poza odpowiedziami zapisywanymi przez Moodle dla każdego pytania.';
$string['showanalyzer'] = 'Pokaż studentowi tabelę napięć i prądów';
$string['showanalyzer_help'] = 'Po wyłączeniu panel analizatora jest ukryty podczas podejścia, co jest zalecane na egzaminie.';
$string['startcircuit'] = 'Obwód początkowy (JSON)';
$string['startcircuit_help'] = 'Obwód electrolab-v1, od którego student zaczyna. Elementy i przewody oznaczone jako zablokowane nie mogą być zmieniane ani usuwane, a serwer przywraca je podczas oceniania. Opcjonalna lista constraints.allowedTypes ogranicza dozwolone elementy. Zazwyczaj edytujesz obwód w edytorze powyżej, a to pole aktualizuje się automatycznie.';
$string['summary'] = 'Obwód z {$a->parts} elementami: zaliczono {$a->passed} z {$a->total} testów ({$a->percent}%)';
