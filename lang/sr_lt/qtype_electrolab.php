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
 * Strings for component 'qtype_electrolab', language 'sr_lt'.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Lab Tutor nagoveštaji';
$string['aihints_desc'] = 'Dozvoli učenicima da traže postepene nagoveštaje od Lab Tutora na ovom pitanju';
$string['aihints_help'] = 'Kada je uključeno i opcioni plugin Lab Tutor (local_labtutor) je aktivan na sajtu, učenici mogu tražiti postepene nagoveštaje bez gotovog rešenja.';
$string['builder_add_ac'] = 'Dodaj AC provere iz AC panela na tabli (moduo i faza izabranih fazora, faktor snage, učestanost na -3 dB)';
$string['builder_add_diagnose'] = 'Dodaj dijagnozu kvara';
$string['builder_add_measure'] = 'Dodaj proveru merenja iz kola koje je sada na tabli (voltmetri, ampermetri, vatmetri, LED diode, sijalice, osigurači)';
$string['builder_add_predict'] = 'Dodaj procenu';
$string['builder_add_structural'] = 'Dodaj strukturnu proveru';
$string['builder_add_sweep'] = 'Dodaj proveru karakteristike';
$string['builder_add_table'] = 'Dodaj proveru tabele merenja';
$string['builder_add_tran'] = 'Dodaj proveru talasnog oblika iz sondi osciloskopa na tabli (minimum, maksimum, krajnja vrednost, efektivna vrednost, vreme porasta, vremenska konstanta)';
$string['builder_allowed'] = 'Dozvoljeni tipovi komponenti za studente (odvojeni zarezom, prazno za sve)';
$string['builder_error_ac'] = 'Kolo na tabli nema sinusni generator i reaktivni element, sadrži diode ili tranzistore ili se ne može analizirati. Prvo dodajte generator talasa podešen na sinusni, kondenzator, kalem ili transformator i masu.';
$string['builder_error_fault'] = 'Dijagnoza traži tačno jedan deo sa kvarom (podesite ga u svojstvima dela) i samo jednu proveru dijagnoze.';
$string['builder_error_measure'] = 'Kolo na tabli ne može da se reši ili nema voltmetar, ampermetar ni LED diodu. Prvo dodajte masu i bar jedan merni instrument.';
$string['builder_error_number'] = 'Unesite ceo broj.';
$string['builder_error_predict'] = 'Procena se ne može dodati.';
$string['builder_error_sweep'] = 'Kolo na tabli nema izvor ni potenciometar koji se može menjati ili se sweep ne može izvršiti. Prvo podesite panel karakteristike.';
$string['builder_error_table'] = 'Prvo upišite tražene tačke u tabelu merenja na tabli. Provera zatim od učenika traži iste tačke; tabela mora biti vidljiva učeniku.';
$string['builder_error_tran'] = 'Kolo na tabli nema deo koji zavisi od vremena, ne može da se simulira ili nema izabranu sondu u osciloskopu. Prvo dodajte kondenzator, kalem, generator talasa ili vremenski prekidač, masu i bar jednu sondu.';
$string['builder_intro'] = 'Ovde nacrtajte početno kolo i zaključajte ono što studenti ne smeju da menjaju. Provere dodajte ispod.';
$string['builder_list'] = 'Provere ovog pitanja';
$string['builder_no_checks'] = 'Još nema provera.';
$string['builder_no_meter'] = 'Prvo postavite instrument na tablu i izaberite ga.';
$string['builder_number'] = 'Broj';
$string['builder_partial'] = 'Delimični bodovi prema udelu tačnih merenja';
$string['builder_pick_types'] = 'Izaberi dozvoljene komponente vizuelno';
$string['builder_predict_meter'] = 'Procena očitavanja instrumenta';
$string['builder_remove'] = 'Ukloni';
$string['builder_structural'] = 'Strukturna provera';
$string['builder_test_checks'] = 'Testiraj provere na trenutnom kolu';
$string['builder_test_empty'] = 'Dodajte bar jednu proveru pre testiranja.';
$string['builder_test_fail'] = 'PALO';
$string['builder_test_pass'] = 'PROŠLO';
$string['builder_test_skip'] = 'ne proverava se ovde, ocenjuje ono što učenik unese';
$string['builder_tolerance'] = 'Tolerancija (V ili A)';
$string['builder_tolerance_pct'] = 'Tolerancija (procenat očekivane vrednosti, opciono)';
$string['builder_types'] = 'Tipovi komponenti, odvojeni zarezom';
$string['builder_weight'] = 'Težina';
$string['check_ac_measure'] = 'AC merenje';
$string['check_allowed_parts'] = 'Samo dozvoljene komponente';
$string['check_dc_measure'] = 'Merenje';
$string['check_dc_sweep_measure'] = 'Karakteristika (DC sweep)';
$string['check_diagnose'] = 'Dijagnoza kvara';
$string['check_forbidden_parts'] = 'Zabranjene komponente';
$string['check_max_parts'] = 'Najveći broj komponenti';
$string['check_predict'] = 'Procena';
$string['check_table'] = 'Tabela merenja';
$string['check_tran_measure'] = 'Merenje talasnog oblika';
$string['checks'] = 'Provere (JSON)';
$string['checks_help'] = 'JSON lista provera sa težinama koje server izvršava nad predatim kolom: dc_measure, max_parts, allowed_parts i forbidden_parts. Ocena je ponderisani udeo uspešnih provera. Obično provere dodajete u alatu iznad, a ovo polje ih prati.';
$string['detail_diagnose_none'] = 'Dijagnoza nije data';
$string['detail_diagnose_ok'] = 'Neispravan deo i vrsta kvara su tačni';
$string['detail_diagnose_part'] = 'Neispravan deo je tačan, a vrsta kvara nije';
$string['detail_diagnose_wrong'] = 'Deo naveden u dijagnozi nije neispravan';
$string['detail_invalid'] = 'Kolo ili podešavanja simulacije nisu ispravni';
$string['detail_measures'] = 'Tačnih merenja: {$a}';
$string['detail_no_convergence'] = 'Simulacija nije konvergirala';
$string['detail_no_ground'] = 'Kolo nema referentnu masu (0 V)';
$string['detail_open_circuit'] = 'Strujni izvor nema povratni put';
$string['detail_parts'] = 'Korišćeno komponenti: {$a} (korišćeno/dozvoljeno)';
$string['detail_predictions'] = '{$a} procena u okviru tolerancije';
$string['detail_short_circuit'] = 'U kolu postoji kratak spoj';
$string['detail_sweep'] = 'Sweep ove provere ne može da se izvrši na kolu';
$string['detail_table'] = 'Tačnih traženih merenja: {$a}';
$string['detail_too_many_points'] = 'Sweep ima previše tačaka';
$string['detail_types_bad'] = 'Komponente koje nisu dozvoljene: {$a}';
$string['detail_types_ok'] = 'Korišćene su samo dozvoljene komponente';
$string['electrolabheader'] = 'ElectroLab kolo';
$string['error_answer_size'] = 'Kolo je veće od dozvoljenih 64 KB.';
$string['error_check_diagnose'] = 'Provera {$a} traži početno kolo sa tačno jednim delom koji ima kvar.';
$string['error_check_node'] = 'Provera {$a} se poziva na komponentu koju početno kolo ne sadrži.';
$string['error_check_params'] = 'Provera {$a} ima nedostajuće ili neispravne parametre.';
$string['error_check_predict_item'] = 'Provera {$a} se odnosi na procenu koju početno kolo ne definiše.';
$string['error_check_type'] = 'Provera {$a} ima nepoznat tip.';
$string['error_check_weight'] = 'Provera {$a} mora imati težinu veću od 0.';
$string['error_checks_json'] = 'Provere moraju biti JSON lista.';
$string['error_circuit'] = 'Ovo nije ispravno ElectroLab kolo ({$a}).';
$string['error_fault_forged'] = 'U odgovoru je dodat ili promenjen kvar: {$a}';
$string['error_forbidden_type'] = 'Kolo koristi komponentu koja nije dozvoljena u ovom pitanju: {$a}';
$string['error_locked_node'] = 'Zaključana komponenta je izmenjena ili uklonjena: {$a}';
$string['error_locked_wire'] = 'Zaključana žica je uklonjena: {$a}';
$string['error_predict_meta'] = 'Procene ili podešavanja dijagnoze u početnom kolu nisu ispravni: {$a}';
$string['error_table_analyzer'] = 'Provera tabele ocenjuje tabelu merenja, pa student mora da vidi panele za analizu. Uključite ovu opciju ili uklonite proveru tabele.';
$string['noresponse'] = 'Kolo nije predato.';
$string['parts_used'] = 'Korišćeno komponenti: {$a}';
$string['pleasebuildcircuit'] = 'Nacrtajte kolo.';
$string['pluginname'] = 'ElectroLab kolo';
$string['pluginname_help'] = 'Student crta, dopunjava ili popravlja električno kolo u pregledaču. Server rešava kolo i proverava napone, struje i pravila o strukturi.';
$string['pluginnameadding'] = 'Dodavanje ElectroLab pitanja sa kolom';
$string['pluginnameediting'] = 'Izmena ElectroLab pitanja sa kolom';
$string['pluginnamesummary'] = 'Student crta, dopunjava ili popravlja električno kolo. Server ga rešava i proverava napone, struje i pravila o strukturi.';
$string['privacy:metadata'] = 'ElectroLab tip pitanja ne čuva lične podatke osim odgovora koje Moodle čuva za svako pitanje.';
$string['showanalyzer'] = 'Prikaži studentu tabelu napona i struja';
$string['showanalyzer_help'] = 'Kada je isključeno, panel analize je skriven tokom pokušaja, što je potrebno na ispitu.';
$string['startcircuit'] = 'Početno kolo (JSON)';
$string['startcircuit_help'] = 'Kolo electrolab-v1 od kog student počinje. Komponente i žice označene kao zaključane ne mogu da se menjaju ni brišu, a server ih vraća pri ocenjivanju. Opciona lista constraints.allowedTypes ograničava komponente koje student sme da koristi. Obično kolo uređujete u alatu iznad, a ovo polje ga prati.';
$string['summary'] = 'Kolo sa {$a->parts} komponenti: prošlo je {$a->passed} od {$a->total} provera ({$a->percent}%)';
