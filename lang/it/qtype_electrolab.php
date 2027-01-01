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
 * Strings for component 'qtype_electrolab', language 'it'.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Suggerimenti Lab Tutor';
$string['aihints_desc'] = 'Consenti agli studenti di chiedere suggerimenti progressivi a Lab Tutor per questa domanda';
$string['aihints_help'] = 'Quando è attivo e il plugin facoltativo Lab Tutor (local_labtutor) è abilitato sul sito, gli studenti possono chiedere suggerimenti progressivi senza vedere la soluzione.';
$string['builder_add_ac'] = 'Aggiungi controlli CA dal pannello CA attuale sulla scheda (modulo e fase dei fasori selezionati, fattore di potenza, frequenza a -3 dB)';
$string['builder_add_diagnose'] = 'Aggiungi una diagnosi dei guasti';
$string['builder_add_measure'] = 'Aggiungi controllo di misura dal circuito attuale sulla scheda (voltmetri, amperometri, wattmetri, LED, lampade, fusibili)';
$string['builder_add_predict'] = 'Aggiungi una previsione';
$string['builder_add_structural'] = 'Aggiungi controllo strutturale';
$string['builder_add_sweep'] = 'Aggiungi controllo della caratteristica';
$string['builder_add_table'] = 'Aggiungi controllo della tabella misure';
$string['builder_add_tran'] = 'Aggiungi controllo della forma d\'onda dalle sonde dell\'oscilloscopio attualmente sulla scheda (minimo, massimo, valore finale, RMS, tempo di salita, costante di tempo)';
$string['builder_allowed'] = 'Tipi di componenti consentiti per gli studenti (separati da virgole, vuoto per tutti)';
$string['builder_error_ac'] = 'Il circuito sulla scheda non ha un generatore sinusoidale e un componente reattivo, contiene diodi o transistor oppure non può essere analizzato. Aggiungi prima un generatore d\'onda impostato su sinusoide, un condensatore, un induttore o un trasformatore e la massa.';
$string['builder_error_fault'] = 'Una diagnosi richiede esattamente un componente con guasto (impostalo nelle proprietà del componente) e un solo controllo di diagnosi.';
$string['builder_error_measure'] = 'Il circuito sulla scheda non può essere risolto o non contiene voltmetri, amperometri o LED. Aggiungi prima la massa e almeno uno strumento di misura.';
$string['builder_error_number'] = 'Inserisci un numero intero.';
$string['builder_error_predict'] = 'Impossibile aggiungere la previsione.';
$string['builder_error_sweep'] = 'Il circuito sulla scheda non ha una sorgente o un potenziometro per lo sweep, oppure lo sweep non può essere eseguito. Configura prima il pannello della caratteristica.';
$string['builder_error_table'] = 'Registra prima i punti richiesti nella tabella delle misure della scheda. Il controllo chiederà poi allo studente gli stessi punti; la tabella deve essere visibile allo studente.';
$string['builder_error_tran'] = 'Il circuito sulla scheda non ha componenti dipendenti dal tempo, non può essere simulato o non ha alcuna sonda selezionata nell\'oscilloscopio. Aggiungi prima un condensatore, un induttore, un generatore d\'onda o un interruttore temporizzato, la massa e almeno una sonda.';
$string['builder_intro'] = 'Costruisci qui il circuito iniziale e blocca ciò che gli studenti non devono modificare. Aggiungi i controlli qui sotto.';
$string['builder_list'] = 'Controlli di questa domanda';
$string['builder_no_checks'] = 'Nessun controllo ancora.';
$string['builder_no_meter'] = 'Posiziona uno strumento di misura sulla scheda e selezionalo prima.';
$string['builder_number'] = 'Numero';
$string['builder_partial'] = 'Punteggio parziale in base alla quota di misure corrette';
$string['builder_pick_types'] = 'Scegli visivamente i tipi di componenti consentiti';
$string['builder_predict_meter'] = 'Previsione della lettura di';
$string['builder_remove'] = 'Rimuovi';
$string['builder_structural'] = 'Controllo strutturale';
$string['builder_test_checks'] = 'Testa i controlli sul circuito corrente';
$string['builder_test_empty'] = 'Aggiungi almeno un controllo prima di testare.';
$string['builder_test_fail'] = 'FALLITO';
$string['builder_test_pass'] = 'SUPERATO';
$string['builder_test_skip'] = 'non testato qui, valuta ciò che inserisce lo studente';
$string['builder_tolerance'] = 'Tolleranza (V o A)';
$string['builder_tolerance_pct'] = 'Tolleranza (percentuale del valore atteso, facoltativa)';
$string['builder_types'] = 'Tipi di componenti, separati da virgole';
$string['builder_weight'] = 'Peso';
$string['check_ac_measure'] = 'Misura CA';
$string['check_allowed_parts'] = 'Solo componenti consentiti';
$string['check_dc_measure'] = 'Misura';
$string['check_dc_sweep_measure'] = 'Caratteristica (sweep CC)';
$string['check_diagnose'] = 'Diagnosi dei guasti';
$string['check_forbidden_parts'] = 'Componenti vietati';
$string['check_max_parts'] = 'Numero massimo di componenti';
$string['check_predict'] = 'Previsione';
$string['check_table'] = 'Tabella misure';
$string['check_tran_measure'] = 'Misura forma d\'onda';
$string['checks'] = 'Controlli (JSON)';
$string['checks_help'] = 'Un elenco JSON di controlli ponderati che il server esegue sul circuito inviato: dc_measure, max_parts, allowed_parts e forbidden_parts. Il voto è la quota ponderata di controlli superati. Di norma si aggiungono i controlli con l\'editor sopra e questo campo si aggiorna.';
$string['detail_diagnose_none'] = 'Nessuna diagnosi fornita';
$string['detail_diagnose_ok'] = 'Il componente guasto e il tipo di guasto sono corretti';
$string['detail_diagnose_part'] = 'Il componente guasto è corretto, il tipo di guasto no';
$string['detail_diagnose_wrong'] = 'Il componente indicato nella diagnosi non è quello guasto';
$string['detail_invalid'] = 'Il circuito o le impostazioni di simulazione non sono validi';
$string['detail_measures'] = '{$a} misure corrispondenti';
$string['detail_no_convergence'] = 'La simulazione non è giunta a convergenza';
$string['detail_no_ground'] = 'Il circuito non ha un nodo di riferimento di massa (0 V)';
$string['detail_open_circuit'] = 'Un generatore di corrente non ha percorso di ritorno';
$string['detail_parts'] = 'Usati {$a} componenti (usati/consentiti)';
$string['detail_predictions'] = '{$a} stime entro la tolleranza';
$string['detail_short_circuit'] = 'Il circuito presenta un cortocircuito';
$string['detail_sweep'] = 'Impossibile eseguire lo sweep di questo controllo sul circuito';
$string['detail_table'] = '{$a} letture richieste corrette';
$string['detail_too_many_points'] = 'Lo sweep ha troppi punti';
$string['detail_types_bad'] = 'Componenti non consentiti: {$a}';
$string['detail_types_ok'] = 'Sono usati solo componenti consentiti';
$string['electrolabheader'] = 'Circuito ElectroLab';
$string['error_answer_size'] = 'Il circuito supera il limite consentito di 64 KB.';
$string['error_check_diagnose'] = 'Il controllo {$a} richiede un circuito iniziale con esattamente un componente guasto.';
$string['error_check_node'] = 'Il controllo {$a} fa riferimento a un componente non presente nel circuito iniziale.';
$string['error_check_params'] = 'Il controllo {$a} ha parametri mancanti o non validi.';
$string['error_check_predict_item'] = 'Il controllo {$a} fa riferimento a una previsione non definita nel circuito iniziale.';
$string['error_check_type'] = 'Il controllo {$a} ha un tipo sconosciuto.';
$string['error_check_weight'] = 'Il controllo {$a} richiede un peso maggiore di 0.';
$string['error_checks_json'] = 'I controlli devono essere un elenco JSON.';
$string['error_circuit'] = 'Questo non è un circuito ElectroLab valido ({$a}).';
$string['error_fault_forged'] = 'Un guasto è stato aggiunto o modificato nella risposta: {$a}';
$string['error_forbidden_type'] = 'Il circuito usa un componente non consentito in questa domanda: {$a}';
$string['error_locked_node'] = 'Un componente bloccato è stato modificato o rimosso: {$a}';
$string['error_locked_wire'] = 'Un collegamento bloccato è stato rimosso: {$a}';
$string['error_predict_meta'] = 'Le previsioni o le impostazioni di diagnosi del circuito iniziale non sono valide: {$a}';
$string['error_table_analyzer'] = 'Un controllo tabella valuta la tabella delle misure, quindi lo studente deve vedere i pannelli dell\'analizzatore. Attiva questa opzione o rimuovi il controllo tabella.';
$string['noresponse'] = 'Nessun circuito inviato.';
$string['parts_used'] = 'Componenti usati: {$a}';
$string['pleasebuildcircuit'] = 'Costruisci il circuito.';
$string['pluginname'] = 'Circuito ElectroLab';
$string['pluginname_help'] = 'Lo studente costruisce, completa o ripara un circuito elettrico nel browser. Il server risolve il circuito e verifica tensioni, correnti e regole strutturali.';
$string['pluginnameadding'] = 'Aggiunta di una domanda di circuito ElectroLab';
$string['pluginnameediting'] = 'Modifica di una domanda di circuito ElectroLab';
$string['pluginnamesummary'] = 'Lo studente costruisce, completa o ripara un circuito elettrico. Il server lo risolve e verifica tensioni, correnti e regole strutturali.';
$string['privacy:metadata'] = 'Il tipo di domanda ElectroLab non memorizza alcun dato personale oltre alle risposte che Moodle salva per ogni domanda.';
$string['showanalyzer'] = 'Mostra la tabella delle tensioni e delle correnti allo studente';
$string['showanalyzer_help'] = 'Quando è disattivato, il pannello dell\'analizzatore è nascosto durante il tentativo, ideale per un esame.';
$string['startcircuit'] = 'Circuito iniziale (JSON)';
$string['startcircuit_help'] = 'Il circuito electrolab-v1 da cui parte lo studente. I componenti e i fili bloccati non possono essere modificati né rimossi e il server li ripristina durante la valutazione. L\'elenco facoltativo constraints.allowedTypes limita i componenti utilizzabili. Di norma si modifica il circuito nell\'editor sopra e questo campo segue.';
$string['summary'] = 'Circuito con {$a->parts} componenti: {$a->passed} su {$a->total} controlli superati ({$a->percent}%)';
