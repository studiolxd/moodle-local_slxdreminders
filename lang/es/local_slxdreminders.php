<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Cadenas en español de local_slxdreminders.
 *
 * @package    local_slxdreminders
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['body'] = 'Cuerpo del mensaje';
$string['coursesendenddate'] = 'Enviar recordatorios cuando se acerque la fecha de finalización';
$string['coursesendinactivity'] = 'Enviar avisos al alumnado inactivo';
$string['coursesettings'] = 'Recordatorios automáticos';
$string['coursesettings_desc'] = 'Este curso envía correos automáticos al alumnado según la configuración general de la plataforma. Aquí puedes desactivar cada tipo de recordatorio solo para este curso.';
$string['defaultenddatebody'] = '<p>Hola, {firstname}:</p>
<p>Te recordamos que el curso <strong>{coursename}</strong> finaliza el <strong>{enddate}</strong> (tiempo restante: {daystext}).</p>
<p>Tu progreso actual es: <strong>{progress}</strong>. Aún estás a tiempo de completarlo.</p>
<p>Si tienes cualquier duda, consulta la ayuda de la plataforma.</p>';
$string['defaultenddatesubject'] = 'El curso «{coursename}» finaliza el {enddate}';
$string['defaultinactivitybody'] = '<p>Hola, {firstname}:</p>
<p>Llevas {daystext} sin entrar en el curso <strong>{coursename}</strong>.</p>
<p>Tu progreso actual es: <strong>{progress}</strong>. Puedes continuar justo donde lo dejaste, a tu ritmo y cuando mejor te venga.</p>';
$string['defaultinactivitysubject'] = 'Te esperamos en el curso «{coursename}»';
$string['emailbutton'] = 'Ir al curso';
$string['emailcolor'] = 'Color del correo';
$string['emailcolor_desc'] = 'Color institucional de la cabecera, el título y el botón de los correos.';
$string['emailfooter'] = 'Has recibido este mensaje porque tienes una matrícula activa en «{$a->coursename}» en {$a->sitename}. Es un aviso automático: no respondas a este correo.';
$string['emailfooterpreferences'] = 'Puedes desactivar estos avisos en tus <a href="{$a}">preferencias de notificaciones</a>.';
$string['emailheadingenddate'] = 'Tu curso está a punto de finalizar';
$string['emailheadinginactivity'] = 'Te echamos de menos';
$string['enabled'] = 'Activado';
$string['enabled_desc'] = 'Envía este tipo de recordatorio en toda la plataforma. También se puede desactivar solo para un curso desde la administración del curso.';
$string['enddateinfo'] = 'Recordatorio al alumnado que no ha completado el curso cuando se acerca la fecha de finalización: la fecha de fin del curso o la de fin de la matrícula de la persona, la que llegue antes. Se envía una sola vez por cada umbral.';
$string['enddatethresholds'] = 'Días de antelación';
$string['enddatethresholds_desc'] = 'Lista de días antes de la finalización en los que se envía el recordatorio, separados por comas. Por ejemplo, «7,1» envía un recordatorio una semana antes y otro el día anterior.';
$string['generalinfo'] = 'Los recordatorios los envía una tarea programada diaria (por defecto, a las 9:00). La hora se cambia en <a href="{$a}">Tareas programadas</a>. Solo reciben recordatorios las personas con matrícula activa, cuenta activa y correo electrónico, en cursos visibles, empezados, sin finalizar y que aún no han completado. Cada persona puede desactivarlos en sus preferencias de notificaciones.';
$string['inactivitydays'] = 'Días sin acceder';
$string['inactivitydays_desc'] = 'Se avisa al alumnado que lleva este número de días sin entrar en el curso. Si nunca ha entrado, se cuenta desde el inicio de la matrícula.';
$string['inactivityinfo'] = 'Aviso al alumnado que lleva un tiempo sin entrar en un curso que no ha completado.';
$string['inactivitymax'] = 'Máximo de avisos por curso';
$string['inactivitymax_desc'] = 'Número máximo de avisos por inactividad que recibe una persona en un mismo curso.';
$string['inactivityresenddays'] = 'Días entre avisos';
$string['inactivityresenddays_desc'] = 'Si la persona sigue sin entrar, el aviso se repite como pronto pasado este número de días.';
$string['lastsent'] = 'Último envío';
$string['learnersreached'] = 'Personas';
$string['logretention'] = 'Conservación del registro (días)';
$string['logretention_desc'] = 'Los registros de recordatorios enviados se borran pasado este número de días (minimización de datos). 0 = no borrar nunca.';
$string['messageprovider:enddate'] = 'Recordatorio de finalización de un curso';
$string['messageprovider:inactivity'] = 'Aviso por inactividad en un curso';
$string['noenddate'] = 'sin fecha de finalización';
$string['noprogress'] = 'sin datos de progreso';
$string['placeholders'] = 'Puedes usar estos marcadores: {firstname} (nombre), {lastname} (apellidos), {coursename} (nombre del curso), {courseurl} (enlace al curso), {days} (número de días: sin acceder o que faltan para el fin), {daystext} (lo mismo con la unidad, p. ej. «7 días»), {enddate} (fecha de finalización), {progress} (porcentaje de progreso) y {sitename} (nombre de la plataforma). Si se deja vacío, cada alumno recibe el texto por defecto en su idioma; para escribir un texto propio en varios idiomas, usa el filtro de contenido multilenguaje.';
$string['pluginname'] = 'Recordatorios automáticos';
$string['privacy:metadata:core_message'] = 'Los recordatorios se envían como notificaciones a través del sistema de mensajería de Moodle.';
$string['privacy:metadata:log'] = 'Registro de los recordatorios automáticos enviados, para no repetirlos y para estadísticas.';
$string['privacy:metadata:log:courseid'] = 'Curso al que se refiere el recordatorio.';
$string['privacy:metadata:log:threshold'] = 'Días sin acceder (inactividad) o umbral de días antes del fin (finalización).';
$string['privacy:metadata:log:timesent'] = 'Fecha y hora de envío.';
$string['privacy:metadata:log:type'] = 'Tipo de recordatorio.';
$string['privacy:metadata:log:userid'] = 'Persona que recibió el recordatorio.';
$string['privacy:path'] = 'Recordatorios automáticos';
$string['remindersent'] = 'Recordatorios enviados';
$string['roles'] = 'Roles destinatarios';
$string['roles_desc'] = 'Solo reciben recordatorios las personas con alguno de estos roles en el curso.';
$string['sitewidedisabled'] = 'Este tipo de recordatorio está desactivado en la configuración general de la plataforma.';
$string['slxdreminders:managecourse'] = 'Configurar los recordatorios automáticos de un curso';
$string['subject'] = 'Asunto';
$string['summary'] = 'Recordatorios enviados en este curso';
$string['tasksendreminders'] = 'Enviar recordatorios automáticos al alumnado';
$string['type'] = 'Tipo';
$string['typeenddate'] = 'Recordatorio de finalización';
$string['typeinactivity'] = 'Aviso por inactividad';
