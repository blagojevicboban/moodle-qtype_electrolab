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
 * Strings for component 'qtype_electrolab', language 'sr_cr'.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Lab Tutor наговештаји';
$string['aihints_desc'] = 'Дозволи ученицима да траже постепене наговештаје од Lab Tutor-а на овом питању';
$string['aihints_help'] = 'Када је укључено и опциони додатак Lab Tutor (local_labtutor) је активан на сајту, ученици могу тражити постепене наговештаје без готовог решења.';
$string['builder_add_ac'] = 'Додај AC провере из AC панела на табли (модуо и фаза изабраних фазора, фактор снаге, учестаност на -3 дБ)';
$string['builder_add_diagnose'] = 'Додај дијагнозу квара';
$string['builder_add_measure'] = 'Додај проверу мерења из кола које је сада на табли (волтметри, амперметри, ватметри, LED диоде, сијалице, осигурачи)';
$string['builder_add_predict'] = 'Додај процену';
$string['builder_add_structural'] = 'Додај структурну проверу';
$string['builder_add_sweep'] = 'Додај проверу карактеристике';
$string['builder_add_table'] = 'Додај проверу табеле мерења';
$string['builder_add_tran'] = 'Додај проверу таласног облика из сонди осцилоскопа на табли (минимум, максимум, крајња вредност, ефективна вредност, време пораста, временска константа)';
$string['builder_allowed'] = 'Дозвољени типови компоненти за студенте (одвојени зарезом, празно за све)';
$string['builder_error_ac'] = 'Коло на табли нема синусни генератор и реактивни елемент, садржи диоде или транзисторе или се не може анализирати. Прво додајте генератор таласа подешен на синусни, кондензатор, калем или трансформатор и масу.';
$string['builder_error_fault'] = 'Дијагноза тражи тачно један део са кваром (подесите га у својствима дела) и само једну проверу дијагнозе.';
$string['builder_error_measure'] = 'Коло на табли не може да се реши или нема волтметар, амперметар ни LED диоду. Прво додајте масу и бар један мерни инструмент.';
$string['builder_error_number'] = 'Унесите цео број.';
$string['builder_error_predict'] = 'Процена се не може додати.';
$string['builder_error_sweep'] = 'Коло на табли нема извор ни потенциометар који се може мењати или се sweep не може извршити. Прво подесите панел карактеристике.';
$string['builder_error_table'] = 'Прво упишите тражене тачке у табелу мерења на табли. Провера затим од ученика тражи исте тачке; табела мора бити видљива ученику.';
$string['builder_error_tran'] = 'Коло на табли нема део који зависи од времена, не може да се симулира или нема изабрану сонду у осцилоскопу. Прво додајте кондензатор, калем, генератор таласа или временски прекидач, масу и бар једну сонду.';
$string['builder_intro'] = 'Овде нацртајте почетно коло и закључајте оно што студенти не смеју да мењају. Провере додајте испод.';
$string['builder_list'] = 'Провере овог питања';
$string['builder_no_checks'] = 'Још нема провера.';
$string['builder_no_meter'] = 'Прво поставите инструмент на таблу и изаберите га.';
$string['builder_number'] = 'Број';
$string['builder_partial'] = 'Делимични бодови према уделу тачних мерења';
$string['builder_pick_types'] = 'Изабери дозвољене компоненте визуелно';
$string['builder_predict_meter'] = 'Процена очитавања инструмента';
$string['builder_remove'] = 'Уклони';
$string['builder_structural'] = 'Структурна провера';
$string['builder_test_checks'] = 'Тестирај провере на тренутном колу';
$string['builder_test_empty'] = 'Додајте бар једну проверу пре тестирања.';
$string['builder_test_fail'] = 'ПАЛО';
$string['builder_test_pass'] = 'ПРОШЛО';
$string['builder_test_skip'] = 'не проверава се овде, оцењује оно што ученик унесе';
$string['builder_tolerance'] = 'Толеранција (V или A)';
$string['builder_tolerance_pct'] = 'Толеранција (проценат очекиване вредности, опционо)';
$string['builder_types'] = 'Типови компоненти, одвојени зарезом';
$string['builder_weight'] = 'Тежина';
$string['check_ac_measure'] = 'AC мерење';
$string['check_allowed_parts'] = 'Само дозвољене компоненте';
$string['check_dc_measure'] = 'Мерење';
$string['check_dc_sweep_measure'] = 'Карактеристика (DC sweep)';
$string['check_diagnose'] = 'Дијагноза квара';
$string['check_forbidden_parts'] = 'Забрањене компоненте';
$string['check_max_parts'] = 'Највећи број компоненти';
$string['check_predict'] = 'Процена';
$string['check_table'] = 'Табела мерења';
$string['check_tran_measure'] = 'Мерење таласног облика';
$string['checks'] = 'Провере (JSON)';
$string['checks_help'] = 'JSON листа провера са тежинама које сервер извршава над предатим колом: dc_measure, max_parts, allowed_parts и forbidden_parts. Оцена је пондерисани удео успешних провера. Обично провере додајете у алату изнад, а ово поље их прати.';
$string['detail_diagnose_none'] = 'Дијагноза није дата';
$string['detail_diagnose_ok'] = 'Неисправан део и врста квара су тачни';
$string['detail_diagnose_part'] = 'Неисправан део је тачан, а врста квара није';
$string['detail_diagnose_wrong'] = 'Део наведен у дијагнози није неисправан';
$string['detail_invalid'] = 'Коло или подешавања симулације нису исправни';
$string['detail_measures'] = 'Тачних мерења: {$a}';
$string['detail_no_convergence'] = 'Симулација није конвергирала';
$string['detail_no_ground'] = 'Коло нема референтну масу (0 V)';
$string['detail_open_circuit'] = 'Струјни извор нема повратни пут';
$string['detail_parts'] = 'Коришћено компоненти: {$a} (коришћено/дозвољено)';
$string['detail_predictions'] = '{$a} процена у оквиру толеранције';
$string['detail_short_circuit'] = 'U колу постоји кратак спој';
$string['detail_sweep'] = 'Sweep ове провере не може да се изврши на колу';
$string['detail_table'] = 'Тачних тражених мерења: {$a}';
$string['detail_too_many_points'] = 'Sweep има превише тачака';
$string['detail_types_bad'] = 'Компоненте које нису дозвољене: {$a}';
$string['detail_types_ok'] = 'Коришћене су само дозвољене компоненте';
$string['electrolabheader'] = 'ElectroLab коло';
$string['error_answer_size'] = 'Коло је веће од дозвољених 64 KB.';
$string['error_check_diagnose'] = 'Провера {$a} тражи почетно коло са тачно једним делом који има квар.';
$string['error_check_node'] = 'Провера {$a} се позива на компоненту коју почетно коло не садржи.';
$string['error_check_params'] = 'Провера {$a} има недостајуће или неисправне параметре.';
$string['error_check_predict_item'] = 'Провера {$a} се односи на процену коју почетно коло не дефинише.';
$string['error_check_type'] = 'Провера {$a} има непознат тип.';
$string['error_check_weight'] = 'Провера {$a} мора имати тежину већу од 0.';
$string['error_checks_json'] = 'Провере морају бити JSON листа.';
$string['error_circuit'] = 'Ово није исправно ElectroLab коло ({$a}).';
$string['error_fault_forged'] = 'U одговору је додат или промењен квар: {$a}';
$string['error_forbidden_type'] = 'Коло користи компоненту која није дозвољена у овом питању: {$a}';
$string['error_locked_node'] = 'Закључана компонента је измењена или уклоњена: {$a}';
$string['error_locked_wire'] = 'Закључана жица је уклоњена: {$a}';
$string['error_predict_meta'] = 'Процене или подешавања дијагнозе у почетном колу нису исправни: {$a}';
$string['error_table_analyzer'] = 'Провера табеле оцењује табелу мерења, па студент мора да види панеле за анализу. Укључите ову опцију или уклоните проверу табеле.';
$string['noresponse'] = 'Коло није предато.';
$string['parts_used'] = 'Коришћено компоненти: {$a}';
$string['pleasebuildcircuit'] = 'Нацртајте коло.';
$string['pluginname'] = 'ElectroLab коло';
$string['pluginname_help'] = 'Студент црта, допуњава или поправља електрично коло у прегледачу. Сервер решава коло и проверава напоне, струје и правила о структури.';
$string['pluginnameadding'] = 'Додавање ElectroLab питања са колом';
$string['pluginnameediting'] = 'Измена ElectroLab питања са колом';
$string['pluginnamesummary'] = 'Студент црта, допуњава или поправља електрично коло. Сервер га решава и проверава напоне, струје и правила о структури.';
$string['privacy:metadata'] = 'ElectroLab тип питања не чува личне податке осим одговора које Moodle чува за свако питање.';
$string['showanalyzer'] = 'Прикажи студенту табелу напона и струја';
$string['showanalyzer_help'] = 'Када је искључено, панел анализе је скривен током покушаја, што је потребно на испиту.';
$string['startcircuit'] = 'Почетно коло (JSON)';
$string['startcircuit_help'] = 'Коло electrolab-v1 од ког студент почиње. Компоненте и жице означене као закључане не могу да се мењају ни бришу, а сервер их враћа при оцењивању. Опциона листа constraints.allowedTypes ограничава компоненте које студент сме да користи. Обично коло уређујете у алату изнад, а ово поље га прати.';
$string['summary'] = 'Коло са {$a->parts} компоненти: прошло је {$a->passed} од {$a->total} провера ({$a->percent}%)';
