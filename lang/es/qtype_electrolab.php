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
 * Strings for component 'qtype_electrolab', language 'es'.
 *
 * @package    qtype_electrolab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Pistas de Lab Tutor';
$string['aihints_desc'] = 'Permitir que los estudiantes pidan pistas progresivas a Lab Tutor en esta pregunta';
$string['aihints_help'] = 'Cuando está activado y la extensión opcional Lab Tutor (local_labtutor) está activa en el sitio, los estudiantes pueden pedir pistas progresivas sin ver la solución.';
$string['builder_add_ac'] = 'Añadir comprobaciones de CA desde el panel de CA actual en la placa (magnitud y fase de los fasores seleccionados, factor de potencia, frecuencia de -3 dB)';
$string['builder_add_diagnose'] = 'Añadir un diagnóstico de fallos';
$string['builder_add_measure'] = 'Añadir comprobación de medidas desde el circuito actual en la placa (voltímetros, amperímetros, vatímetros, LED, lámparas, fusibles)';
$string['builder_add_predict'] = 'Añadir una predicción';
$string['builder_add_structural'] = 'Añadir comprobación estructural';
$string['builder_add_sweep'] = 'Añadir comprobación de característica';
$string['builder_add_table'] = 'Añadir comprobación de tabla de medidas';
$string['builder_add_tran'] = 'Añadir comprobación de forma de onda desde las sondas actuales del osciloscopio (mínimo, máximo, valor final, RMS, tiempo de subida, constante de tiempo)';
$string['builder_allowed'] = 'Tipos de componentes permitidos para estudiantes (separados por comas, vacío para todos)';
$string['builder_error_ac'] = 'El circuito en la placa no tiene generador senoidal ni componente reactivo, contiene diodos o transistores o no puede analizarse. Añada primero un generador de onda configurado en seno, un condensador, una bobina o un transformador y una masa.';
$string['builder_error_fault'] = 'Un diagnóstico necesita exactamente un componente con fallo (configúrelo en las propiedades del componente) y solo una comprobación de diagnóstico.';
$string['builder_error_measure'] = 'El circuito en la placa no se puede resolver o no tiene voltímetro, amperímetro ni LED. Añada primero una masa y al menos un medidor.';
$string['builder_error_number'] = 'Introduzca un número entero.';
$string['builder_error_predict'] = 'No se pudo añadir la predicción.';
$string['builder_error_sweep'] = 'El circuito en la placa no tiene fuente ni potenciómetro para barrer, o el barrido no puede ejecutarse. Configure primero el panel de características.';
$string['builder_error_table'] = 'Registre primero los puntos requeridos en la tabla de medidas de la placa. La comprobación pedirá al estudiante esos mismos puntos; la tabla debe ser visible para el estudiante.';
$string['builder_error_tran'] = 'El circuito en la placa no tiene componentes dependientes del tiempo, no puede simularse o no tiene ninguna sonda seleccionada en el osciloscopio. Añada primero un condensador, una bobina, un generador de onda o un interruptor temporizado, una masa y al menos una sonda.';
$string['builder_intro'] = 'Construya aquí el circuito inicial y bloquee lo que los estudiantes no deben cambiar. Añada las comprobaciones debajo.';
$string['builder_list'] = 'Comprobaciones de esta pregunta';
$string['builder_no_checks'] = 'Todavía no hay comprobaciones.';
$string['builder_no_meter'] = 'Coloque un medidor en la placa y selecciónelo primero.';
$string['builder_number'] = 'Número';
$string['builder_partial'] = 'Puntuación parcial según la proporción de medidas correctas';
$string['builder_pick_types'] = 'Elegir visualmente los tipos de componentes permitidos';
$string['builder_predict_meter'] = 'Predicción de la lectura de';
$string['builder_remove'] = 'Eliminar';
$string['builder_structural'] = 'Comprobación estructural';
$string['builder_test_checks'] = 'Probar comprobaciones en el circuito actual';
$string['builder_test_empty'] = 'Añada al menos una comprobación antes de probar.';
$string['builder_test_fail'] = 'FALLO';
$string['builder_test_pass'] = 'OK';
$string['builder_test_skip'] = 'no se prueba aquí, califica lo que introduce el estudiante';
$string['builder_tolerance'] = 'Tolerancia (V o A)';
$string['builder_tolerance_pct'] = 'Tolerancia (porcentaje del valor esperado, opcional)';
$string['builder_types'] = 'Tipos de componentes, separados por comas';
$string['builder_weight'] = 'Peso';
$string['check_ac_measure'] = 'Medida de CA';
$string['check_allowed_parts'] = 'Solo componentes permitidos';
$string['check_dc_measure'] = 'Medida';
$string['check_dc_sweep_measure'] = 'Característica (barrido de CC)';
$string['check_diagnose'] = 'Diagnóstico de fallos';
$string['check_forbidden_parts'] = 'Componentes prohibidos';
$string['check_max_parts'] = 'Número máximo de componentes';
$string['check_predict'] = 'Predicción';
$string['check_table'] = 'Tabla de medidas';
$string['check_tran_measure'] = 'Medida de forma de onda';
$string['checks'] = 'Comprobaciones (JSON)';
$string['checks_help'] = 'Una lista JSON de comprobaciones ponderadas que el servidor ejecuta sobre el circuito enviado: dc_measure, max_parts, allowed_parts y forbidden_parts. La calificación es la proporción ponderada de comprobaciones superadas. Normalmente se añaden con el editor superior y este campo se actualiza solo.';
$string['detail_diagnose_none'] = 'No se indicó ningún diagnóstico';
$string['detail_diagnose_ok'] = 'El componente defectuoso y el tipo de fallo son correctos';
$string['detail_diagnose_part'] = 'El componente defectuoso es correcto, pero el tipo de fallo no';
$string['detail_diagnose_wrong'] = 'El componente indicado en el diagnóstico no es el defectuoso';
$string['detail_invalid'] = 'El circuito o la configuración de simulación no son válidos';
$string['detail_measures'] = '{$a} medidas coincidentes';
$string['detail_no_convergence'] = 'La simulación no convergió';
$string['detail_no_ground'] = 'El circuito no tiene nodo de referencia de masa (0 V)';
$string['detail_open_circuit'] = 'Una fuente de corriente no tiene camino de retorno';
$string['detail_parts'] = 'Usados {$a} componentes (usados/permitidos)';
$string['detail_predictions'] = '{$a} estimaciones dentro de la tolerancia';
$string['detail_short_circuit'] = 'El circuito tiene un cortocircuito';
$string['detail_sweep'] = 'No se puede ejecutar el barrido de esta comprobación en el circuito';
$string['detail_table'] = '{$a} lecturas requeridas correctas';
$string['detail_too_many_points'] = 'El barrido tiene demasiados puntos';
$string['detail_types_bad'] = 'Componentes no permitidos: {$a}';
$string['detail_types_ok'] = 'Solo se utilizan componentes permitidos';
$string['electrolabheader'] = 'Circuito ElectroLab';
$string['error_answer_size'] = 'El circuito supera el límite permitido de 64 KB.';
$string['error_check_diagnose'] = 'La comprobación {$a} necesita un circuito inicial con exactamente un componente con fallo.';
$string['error_check_node'] = 'La comprobación {$a} hace referencia a un componente que no está en el circuito inicial.';
$string['error_check_params'] = 'La comprobación {$a} tiene parámetros faltantes o no válidos.';
$string['error_check_predict_item'] = 'La comprobación {$a} hace referencia a una predicción no definida en el circuito inicial.';
$string['error_check_type'] = 'La comprobación {$a} tiene un tipo desconocido.';
$string['error_check_weight'] = 'La comprobación {$a} necesita un peso mayor que 0.';
$string['error_checks_json'] = 'Las comprobaciones deben ser una lista JSON.';
$string['error_circuit'] = 'Este no es un circuito ElectroLab válido ({$a}).';
$string['error_fault_forged'] = 'Se añadió o modificó un fallo en la respuesta: {$a}';
$string['error_forbidden_type'] = 'El circuito utiliza un componente no permitido en esta pregunta: {$a}';
$string['error_locked_node'] = 'Se modificó o eliminó un componente bloqueado: {$a}';
$string['error_locked_wire'] = 'Se eliminó un cable bloqueado: {$a}';
$string['error_predict_meta'] = 'Las predicciones o la configuración de diagnóstico del circuito inicial no son válidas: {$a}';
$string['error_table_analyzer'] = 'Una comprobación de tabla califica la tabla de medidas, por lo que el estudiante debe ver los paneles del analizador. Active esta opción o elimine la comprobación de tabla.';
$string['noresponse'] = 'No se envió ningún circuito.';
$string['parts_used'] = 'Componentes usados: {$a}';
$string['pleasebuildcircuit'] = 'Por favor, construya el circuito.';
$string['pluginname'] = 'Circuito ElectroLab';
$string['pluginname_help'] = 'El estudiante construye, completa o repara un circuito eléctrico en el navegador. El servidor resuelve el circuito y comprueba tensiones, corrientes y reglas de estructura.';
$string['pluginnameadding'] = 'Añadir una pregunta de circuito ElectroLab';
$string['pluginnameediting'] = 'Editar una pregunta de circuito ElectroLab';
$string['pluginnamesummary'] = 'El estudiante construye, completa o repara un circuito eléctrico. El servidor lo resuelve y comprueba tensiones, corrientes y reglas de estructura.';
$string['privacy:metadata'] = 'El tipo de pregunta ElectroLab no almacena ningún dato personal más allá de las respuestas que Moodle guarda para cada pregunta.';
$string['showanalyzer'] = 'Mostrar la tabla de tensiones y corrientes al estudiante';
$string['showanalyzer_help'] = 'Cuando está desactivado, el panel del analizador se oculta durante el intento, lo ideal para un examen.';
$string['startcircuit'] = 'Circuito inicial (JSON)';
$string['startcircuit_help'] = 'El circuito electrolab-v1 del que parte el estudiante. Los componentes y cables bloqueados no se pueden cambiar ni eliminar, y el servidor los restaura al calificar. La lista opcional constraints.allowedTypes limita los componentes permitidos. Normalmente se edita en el editor superior y este campo se actualiza solo.';
$string['summary'] = 'Circuito con {$a->parts} componentes: {$a->passed} de {$a->total} comprobaciones superadas ({$a->percent}%)';
