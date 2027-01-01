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
 * Strings for component 'qtype_electrolab', language 'pt'.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Dicas do Lab Tutor';
$string['aihints_desc'] = 'Permitir que os estudantes peçam dicas progressivas ao Lab Tutor nesta questão';
$string['aihints_help'] = 'Quando ativado e o plugin opcional Lab Tutor (local_labtutor) estiver ativo no site, os estudantes podem pedir dicas progressivas sem ver a solução.';
$string['builder_add_ac'] = 'Adicionar verificações de CA do painel de CA atual na placa (módulo e fase dos fasores selecionados, fator de potência, frequência de -3 dB)';
$string['builder_add_diagnose'] = 'Adicionar um diagnóstico de falha';
$string['builder_add_measure'] = 'Adicionar verificação de medição do circuito atual na placa (voltímetros, amperímetros, wattímetros, LEDs, lâmpadas, fusíveis)';
$string['builder_add_predict'] = 'Adicionar uma previsão';
$string['builder_add_structural'] = 'Adicionar verificação estrutural';
$string['builder_add_sweep'] = 'Adicionar verificação de característica';
$string['builder_add_table'] = 'Adicionar verificação de tabela de medições';
$string['builder_add_tran'] = 'Adicionar verificação de forma de onda das pontas de prova atuais do osciloscópio (mínimo, máximo, valor final, RMS, tempo de subida, constante de tempo)';
$string['builder_allowed'] = 'Tipos de componentes permitidos para estudantes (separados por vírgulas, vazio para todos)';
$string['builder_error_ac'] = 'O circuito na placa não possui gerador senoidal e componente reativo, contém diodos ou transistores ou não pode ser analisado. Adicione primeiro um gerador de onda configurado para seno, um capacitor, indutor ou transformador e um terra.';
$string['builder_error_fault'] = 'Um diagnóstico precisa de exatamente um componente com falha (defina nas propriedades do componente) e apenas uma verificação de diagnóstico.';
$string['builder_error_measure'] = 'O circuito na placa não pode ser resolvido ou não possui voltímetro, amperímetro ou LED. Adicione primeiro um terra e pelo menos um medidor.';
$string['builder_error_number'] = 'Informe um número inteiro.';
$string['builder_error_predict'] = 'Não foi possível adicionar a previsão.';
$string['builder_error_sweep'] = 'O circuito na placa não possui fonte ou potenciômetro para varredura, ou a varredura não pode ser executada. Configure primeiro o painel de características.';
$string['builder_error_table'] = 'Registre primeiro os pontos necessários na tabela de medições da placa. A verificação pedirá ao estudante esses mesmos pontos; a tabela deve estar visível para o estudante.';
$string['builder_error_tran'] = 'O circuito na placa não possui componente dependente do tempo, não pode ser simulado ou não tem nenhuma ponta de prova selecionada no osciloscópio. Adicione primeiro um capacitor, indutor, gerador de onda ou chave temporizada, um terra e pelo menos uma ponta de prova.';
$string['builder_intro'] = 'Monte aqui o circuito inicial e bloqueie o que os estudantes não devem alterar. Adicione as verificações abaixo.';
$string['builder_list'] = 'Verificações desta questão';
$string['builder_no_checks'] = 'Nenhuma verificação ainda.';
$string['builder_no_meter'] = 'Coloque um medidor na placa e selecione-o primeiro.';
$string['builder_number'] = 'Número';
$string['builder_partial'] = 'Crédito parcial pela proporção de medições corretas';
$string['builder_pick_types'] = 'Escolher visualmente os tipos de componentes permitidos';
$string['builder_predict_meter'] = 'Previsão da leitura de';
$string['builder_remove'] = 'Remover';
$string['builder_structural'] = 'Verificação estrutural';
$string['builder_test_checks'] = 'Testar verificações no circuito atual';
$string['builder_test_empty'] = 'Adicione pelo menos uma verificação antes de testar.';
$string['builder_test_fail'] = 'FALHOU';
$string['builder_test_pass'] = 'PASSOU';
$string['builder_test_skip'] = 'não testado aqui, avalia o que o estudante informa';
$string['builder_tolerance'] = 'Tolerância (V ou A)';
$string['builder_tolerance_pct'] = 'Tolerância (percentual do valor esperado, opcional)';
$string['builder_types'] = 'Tipos de componentes, separados por vírgulas';
$string['builder_weight'] = 'Peso';
$string['check_ac_measure'] = 'Medição de CA';
$string['check_allowed_parts'] = 'Apenas componentes permitidos';
$string['check_dc_measure'] = 'Medição';
$string['check_dc_sweep_measure'] = 'Característica (varredura CC)';
$string['check_diagnose'] = 'Diagnóstico de falha';
$string['check_forbidden_parts'] = 'Componentes proibidos';
$string['check_max_parts'] = 'Número máximo de componentes';
$string['check_predict'] = 'Previsão';
$string['check_table'] = 'Tabela de medições';
$string['check_tran_measure'] = 'Medição de forma de onda';
$string['checks'] = 'Verificações (JSON)';
$string['checks_help'] = 'Uma lista JSON de verificações ponderadas que o servidor executa no circuito enviado: dc_measure, max_parts, allowed_parts e forbidden_parts. A nota é a proporção ponderada de verificações aprovadas. Normalmente você adiciona verificações no editor acima e este campo acompanha.';
$string['detail_diagnose_none'] = 'Nenhum diagnóstico foi informado';
$string['detail_diagnose_ok'] = 'O componente defeituoso e o tipo de falha estão corretos';
$string['detail_diagnose_part'] = 'O componente defeituoso está correto, mas o tipo de falha não';
$string['detail_diagnose_wrong'] = 'O componente indicado no diagnóstico não é o defeituoso';
$string['detail_invalid'] = 'O circuito ou as configurações de simulação não são válidos';
$string['detail_measures'] = '{$a} medições correspondentes';
$string['detail_no_convergence'] = 'A simulação não convergiu';
$string['detail_no_ground'] = 'O circuito não tem nó de referência de terra (0 V)';
$string['detail_open_circuit'] = 'Uma fonte de corrente não tem caminho de retorno';
$string['detail_parts'] = 'Usados {$a} componentes (usados/permitidos)';
$string['detail_predictions'] = '{$a} estimativas dentro da tolerância';
$string['detail_short_circuit'] = 'O circuito possui um curto-circuito';
$string['detail_sweep'] = 'A varredura desta verificação não pode ser executada no circuito';
$string['detail_table'] = '{$a} leituras exigidas corretas';
$string['detail_too_many_points'] = 'A varredura tem pontos demais';
$string['detail_types_bad'] = 'Componentes não permitidos: {$a}';
$string['detail_types_ok'] = 'Apenas componentes permitidos são usados';
$string['electrolabheader'] = 'Circuito ElectroLab';
$string['error_answer_size'] = 'O circuito é maior que o limite permitido de 64 KB.';
$string['error_check_diagnose'] = 'A verificação {$a} precisa de um circuito inicial com exatamente um componente com falha.';
$string['error_check_node'] = 'A verificação {$a} refere-se a um componente que não existe no circuito inicial.';
$string['error_check_params'] = 'A verificação {$a} tem parâmetros ausentes ou inválidos.';
$string['error_check_predict_item'] = 'A verificação {$a} refere-se a uma previsão que não está definida no circuito inicial.';
$string['error_check_type'] = 'A verificação {$a} tem um tipo desconhecido.';
$string['error_check_weight'] = 'A verificação {$a} precisa de um peso maior que 0.';
$string['error_checks_json'] = 'As verificações devem ser uma lista JSON.';
$string['error_circuit'] = 'Este não é um circuito ElectroLab válido ({$a}).';
$string['error_fault_forged'] = 'Uma falha foi adicionada ou alterada na resposta: {$a}';
$string['error_forbidden_type'] = 'O circuito usa um componente não permitido nesta questão: {$a}';
$string['error_locked_node'] = 'Um componente bloqueado foi alterado ou removido: {$a}';
$string['error_locked_wire'] = 'Um fio bloqueado foi removido: {$a}';
$string['error_predict_meta'] = 'As previsões ou configurações de diagnóstico do circuito inicial não são válidas: {$a}';
$string['error_table_analyzer'] = 'Uma verificação de tabela avalia a tabela de medições, portanto o estudante precisa ver os painéis do analisador. Ative esta opção ou remova a verificação de tabela.';
$string['noresponse'] = 'Nenhum circuito enviado.';
$string['parts_used'] = 'Componentes usados: {$a}';
$string['pleasebuildcircuit'] = 'Por favor, monte o circuito.';
$string['pluginname'] = 'Circuito ElectroLab';
$string['pluginname_help'] = 'O estudante monta, completa ou repara um circuito elétrico no navegador. O servidor resolve o circuito e verifica tensões, correntes e regras de estrutura.';
$string['pluginnameadding'] = 'Adicionando uma questão de circuito ElectroLab';
$string['pluginnameediting'] = 'Editando uma questão de circuito ElectroLab';
$string['pluginnamesummary'] = 'O estudante monta, completa ou repara um circuito elétrico. O servidor o resolve e verifica tensões, correntes e regras de estrutura.';
$string['privacy:metadata'] = 'O tipo de questão ElectroLab não armazena nenhum dado pessoal além das respostas que o Moodle armazena para cada questão.';
$string['showanalyzer'] = 'Mostrar a tabela de tensões e correntes ao estudante';
$string['showanalyzer_help'] = 'Quando desativado, o painel do analisador fica oculto durante a tentativa, ideal para provas.';
$string['startcircuit'] = 'Circuito inicial (JSON)';
$string['startcircuit_help'] = 'O circuito electrolab-v1 do qual o estudante parte. Componentes e fios marcados como bloqueados não podem ser alterados ou removidos, e o servidor os restaura ao avaliar. A lista opcional constraints.allowedTypes limita os componentes permitidos. Normalmente você edita o circuito no editor acima e este campo acompanha.';
$string['summary'] = 'Circuito com {$a->parts} componentes: {$a->passed} de {$a->total} verificações aprovadas ({$a->percent}%)';
