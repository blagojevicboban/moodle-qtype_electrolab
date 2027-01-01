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
 * Strings for component 'qtype_electrolab', language 'fr'.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Indices Lab Tutor';
$string['aihints_desc'] = 'Autoriser les étudiants à demander des indices progressifs à Lab Tutor sur cette question';
$string['aihints_help'] = 'Lorsque cette option est activée et que le plugin facultatif Lab Tutor (local_labtutor) est actif sur le site, les étudiants peuvent demander des indices progressifs sans voir la solution.';
$string['builder_add_ac'] = 'Ajouter des vérifications CA depuis le panneau CA actuel sur la plaque (amplitude et phase des phaseurs sélectionnés, facteur de puissance, fréquence à -3 dB)';
$string['builder_add_diagnose'] = 'Ajouter un diagnostic de panne';
$string['builder_add_measure'] = 'Ajouter une vérification de mesure depuis le circuit actuel sur la plaque (voltmètres, ampèremètres, wattmètres, LED, lampes, fusibles)';
$string['builder_add_predict'] = 'Ajouter une prédiction';
$string['builder_add_structural'] = 'Ajouter une vérification structurelle';
$string['builder_add_sweep'] = 'Ajouter une vérification de caractéristique';
$string['builder_add_table'] = 'Ajouter une vérification du tableau de mesures';
$string['builder_add_tran'] = 'Ajouter une vérification de forme d\'onde depuis les sondes actuelles de l\'oscilloscope (minimum, maximum, valeur finale, RMS, temps de montée, constante de temps)';
$string['builder_allowed'] = 'Types de composants autorisés pour les étudiants (séparés par des virgules, vide pour tous)';
$string['builder_error_ac'] = 'Le circuit sur la plaque n\'a ni générateur sinusoïdal ni composant réactif, contient des diodes ou transistors, ou ne peut pas être analysé. Ajoutez d\'abord un générateur réglé sur sinus, un condensateur, une bobine ou un transformateur et une masse.';
$string['builder_error_fault'] = 'Un diagnostic nécessite exactement un composant en panne (définissez-le dans les propriétés du composant) et une seule vérification de diagnostic.';
$string['builder_error_measure'] = 'Le circuit sur la plaque ne peut pas être résolu ou ne contient aucun voltmètre, ampèremètre ni LED. Ajoutez d\'abord une masse et au moins un appareil de mesure.';
$string['builder_error_number'] = 'Saisissez un nombre entier.';
$string['builder_error_predict'] = 'La prédiction n\'a pas pu être ajoutée.';
$string['builder_error_sweep'] = 'Le circuit sur la plaque n\'a ni source ni potentiomètre à balayer, ou le balayage ne peut pas être lancé. Configurez d\'abord le panneau de caractéristique.';
$string['builder_error_table'] = 'Enregistrez d\'abord les points requis dans le tableau de mesures de la plaque. La vérification demandera ensuite ces mêmes points à l\'étudiant ; le tableau doit être visible pour l\'étudiant.';
$string['builder_error_tran'] = 'Le circuit sur la plaque n\'a aucun composant dépendant du temps, ne peut pas être simulé ou n\'a aucune sonde sélectionnée dans l\'oscilloscope. Ajoutez d\'abord un condensateur, une bobine, un générateur de signal ou un interrupteur temporisé, une masse et au moins une sonde.';
$string['builder_intro'] = 'Construisez ici le circuit de départ et verrouillez ce que les étudiants ne doivent pas modifier. Ajoutez les vérifications ci-dessous.';
$string['builder_list'] = 'Vérifications de cette question';
$string['builder_no_checks'] = 'Aucune vérification pour le moment.';
$string['builder_no_meter'] = 'Placez un appareil de mesure sur la plaque et sélectionnez-le d\'abord.';
$string['builder_number'] = 'Nombre';
$string['builder_partial'] = 'Points partiels selon la proportion de mesures correctes';
$string['builder_pick_types'] = 'Choisir visuellement les types de composants autorisés';
$string['builder_predict_meter'] = 'Prédiction de la lecture de';
$string['builder_remove'] = 'Supprimer';
$string['builder_structural'] = 'Vérification structurelle';
$string['builder_test_checks'] = 'Tester les vérifications sur le circuit actuel';
$string['builder_test_empty'] = 'Ajoutez au moins une vérification avant de tester.';
$string['builder_test_fail'] = 'ÉCHEC';
$string['builder_test_pass'] = 'RÉUSSI';
$string['builder_test_skip'] = 'non testé ici, évalue ce que l\'étudiant saisit';
$string['builder_tolerance'] = 'Tolérance (V ou A)';
$string['builder_tolerance_pct'] = 'Tolérance (pourcentage de la valeur attendue, facultatif)';
$string['builder_types'] = 'Types de composants, séparés par des virgules';
$string['builder_weight'] = 'Coefficient';
$string['check_ac_measure'] = 'Mesure CA';
$string['check_allowed_parts'] = 'Uniquement les composants autorisés';
$string['check_dc_measure'] = 'Mesure';
$string['check_dc_sweep_measure'] = 'Caractéristique (balayage CC)';
$string['check_diagnose'] = 'Diagnostic de panne';
$string['check_forbidden_parts'] = 'Composants interdits';
$string['check_max_parts'] = 'Nombre maximal de composants';
$string['check_predict'] = 'Prédiction';
$string['check_table'] = 'Tableau de mesures';
$string['check_tran_measure'] = 'Mesure de forme d\'onde';
$string['checks'] = 'Vérifications (JSON)';
$string['checks_help'] = 'Une liste JSON de vérifications pondérées exécutées par le serveur sur le circuit soumis : dc_measure, max_parts, allowed_parts et forbidden_parts. La note est la part pondérée des vérifications réussies. Normalement, vous ajoutez les vérifications dans l\'éditeur ci-dessus et ce champ se met à jour.';
$string['detail_diagnose_none'] = 'Aucun diagnostic n\'a été fourni';
$string['detail_diagnose_ok'] = 'Le composant défectueux et le type de panne sont corrects';
$string['detail_diagnose_part'] = 'Le composant défectueux est correct, mais pas le type de panne';
$string['detail_diagnose_wrong'] = 'Le composant indiqué dans le diagnostic n\'est pas le composant défectueux';
$string['detail_invalid'] = 'Le circuit ou les paramètres de simulation ne sont pas valides';
$string['detail_measures'] = '{$a} mesures conformes';
$string['detail_no_convergence'] = 'La simulation n\'a pas convergé';
$string['detail_no_ground'] = 'Le circuit n\'a pas de nœud de référence de masse (0 V)';
$string['detail_open_circuit'] = 'Une source de courant n\'a pas de chemin de retour';
$string['detail_parts'] = '{$a} composants utilisés (utilisés/autorisés)';
$string['detail_predictions'] = '{$a} estimations dans la tolérance';
$string['detail_short_circuit'] = 'Le circuit présente un court-circuit';
$string['detail_sweep'] = 'Le balayage de cette vérification ne peut pas être exécuté sur ce circuit';
$string['detail_table'] = '{$a} lectures requises correctes';
$string['detail_too_many_points'] = 'Le balayage comporte trop de points';
$string['detail_types_bad'] = 'Composants non autorisés : {$a}';
$string['detail_types_ok'] = 'Seuls les composants autorisés sont utilisés';
$string['electrolabheader'] = 'Circuit ElectroLab';
$string['error_answer_size'] = 'Le circuit dépasse la limite autorisée de 64 Ko.';
$string['error_check_diagnose'] = 'La vérification {$a} nécessite un circuit de départ avec exactement un composant en panne.';
$string['error_check_node'] = 'La vérification {$a} fait référence à un composant absent du circuit de départ.';
$string['error_check_params'] = 'La vérification {$a} comporte des paramètres manquants ou invalides.';
$string['error_check_predict_item'] = 'La vérification {$a} fait référence à une prédiction non définie dans le circuit de départ.';
$string['error_check_type'] = 'La vérification {$a} a un type inconnu.';
$string['error_check_weight'] = 'La vérification {$a} nécessite un coefficient supérieur à 0.';
$string['error_checks_json'] = 'Les vérifications doivent être une liste JSON.';
$string['error_circuit'] = 'Ce n\'est pas un circuit ElectroLab valide ({$a}).';
$string['error_fault_forged'] = 'Une panne a été ajoutée ou modifiée dans la réponse : {$a}';
$string['error_forbidden_type'] = 'Le circuit utilise un composant interdit dans cette question : {$a}';
$string['error_locked_node'] = 'Un composant verrouillé a été modifié ou supprimé : {$a}';
$string['error_locked_wire'] = 'Un fil verrouillé a été supprimé : {$a}';
$string['error_predict_meta'] = 'Les prédictions ou les paramètres de diagnostic du circuit de départ ne sont pas valides : {$a}';
$string['error_table_analyzer'] = 'Une vérification de tableau évalue le tableau de mesures ; l\'étudiant doit donc voir les panneaux de l\'analyseur. Activez cette option ou supprimez la vérification de tableau.';
$string['noresponse'] = 'Aucun circuit soumis.';
$string['parts_used'] = 'Composants utilisés : {$a}';
$string['pleasebuildcircuit'] = 'Veuillez construire le circuit.';
$string['pluginname'] = 'Circuit ElectroLab';
$string['pluginname_help'] = 'L\'étudiant construit, complète ou répare un circuit électrique dans le navigateur. Le serveur résout le circuit et vérifie les tensions, les courants et les règles structurelles.';
$string['pluginnameadding'] = 'Ajout d\'une question de circuit ElectroLab';
$string['pluginnameediting'] = 'Modification d\'une question de circuit ElectroLab';
$string['pluginnamesummary'] = 'L\'étudiant construit, complète ou répare un circuit électrique. Le serveur le résout et vérifie les tensions, les courants et les règles structurelles.';
$string['privacy:metadata'] = 'Le type de question ElectroLab ne stocke aucune donnée personnelle au-delà des réponses enregistrées par Moodle pour chaque question.';
$string['showanalyzer'] = 'Afficher le tableau des tensions et des courants à l\'étudiant';
$string['showanalyzer_help'] = 'Lorsque cette option est désactivée, le panneau d\'analyse est masqué pendant la tentative, ce qui est souhaitable lors d\'un examen.';
$string['startcircuit'] = 'Circuit de départ (JSON)';
$string['startcircuit_help'] = 'Le circuit electrolab-v1 dont part l\'étudiant. Les composants et fils verrouillés ne peuvent pas être modifiés ni supprimés, et le serveur les restaure lors de la notation. La liste facultative constraints.allowedTypes limite les composants autorisés. Normalement, vous éditez le circuit dans l\'éditeur ci-dessus et ce champ suit.';
$string['summary'] = 'Circuit avec {$a->parts} composants : {$a->passed} sur {$a->total} vérifications réussies ({$a->percent}%)';
