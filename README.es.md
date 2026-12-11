# Recordatorios automáticos (`local_slxdreminders`)

English: [README.md](README.md)

Plugin local de Moodle que envía **correos automáticos al alumnado** para favorecer el seguimiento de los
cursos de autoformación (sin tutor):

1. **Aviso por inactividad**: a quien lleva *N* días sin entrar en un curso que no ha completado.
2. **Recordatorio de finalización**: a quien no ha completado el curso cuando se acerca la fecha de fin.

Desarrollado por Studio LXD. Es genérico: los textos, el color de los correos y los roles destinatarios se configuran en los ajustes.

## Necesidad que cubre

Envío automatizado de correos electrónicos al alumnado para favorecer el seguimiento de la formación: al menos
avisos automáticos por inactividad durante un periodo determinado y recordatorios cuando se acerca la fecha de
finalización de la acción formativa, configurables por la organización y respetando la protección de datos.

| Exigencia | Cómo se cumple |
|---|---|
| Envío automatizado | Tarea programada diaria `\local_slxdreminders\task\send_reminders` (09:00 por defecto). |
| Avisos por inactividad durante un periodo determinado | Días sin acceder configurables (7 por defecto), con repetición cada *M* días (7) y un máximo de *K* avisos por curso (3). |
| Recordatorio al acercarse el fin de la acción formativa | Umbrales configurables en días (por defecto «7,1»: una semana antes y el día antes). Se usa la fecha de fin del curso o la de fin de la matrícula de la persona, la que llegue antes. Un envío por umbral. |
| Configurable por la organización | Asuntos y textos editables con marcadores, color institucional, roles destinatarios, activación por tipo y desactivación por curso. |
| Protección de datos | Ver el apartado [Protección de datos](#protección-de-datos). |

## Instalación

1. Copiar la carpeta en `local/slxdreminders` (en Moodle 5.1 o superior, `public/local/slxdreminders`).
2. Ejecutar la actualización: *Administración del sitio > Notificaciones*, o `php admin/cli/upgrade.php`.
3. Revisar la configuración (abajo). El cron de Moodle debe estar activo para que la tarea se ejecute.

## Requisitos

- Moodle 4.5 a 5.3 (`requires = 2024100700`, `supported = [405, 503]`) y PHP 8.1 o superior (el mínimo que exija la versión de Moodle).
- Cron de Moodle activo (la tarea programada es la que envía los recordatorios).
- Sin dependencias de otros plugins.
- Para que el marcador `{progress}` muestre un porcentaje, el curso debe tener activado el seguimiento de
  finalización y actividades con finalización.

## Configuración

### General (*Administración del sitio > Extensiones > Extensiones locales > Recordatorios automáticos*)

| Ajuste | Por defecto | Descripción |
|---|---|---|
| Roles destinatarios | Estudiante | Solo reciben recordatorios las personas con estos roles en el curso. |
| Color del correo | `#0f6cbf` (azul de Moodle) | Color de la cabecera, el título y el botón (conviene usar el mismo que el tema de la plataforma). |
| Conservación del registro (días) | 365 | Los registros de envíos más antiguos se borran automáticamente. 0 = no borrar. |

**Aviso por inactividad**

| Ajuste | Por defecto | Descripción |
|---|---|---|
| Activado | Sí | Activa o desactiva este tipo de aviso en toda la plataforma. |
| Días sin acceder | 7 | Días sin entrar en el curso para recibir el aviso. Si la persona nunca ha entrado, se cuenta desde el inicio de la matrícula. |
| Días entre avisos | 7 | Si sigue sin entrar, el aviso se repite como pronto pasado este plazo. |
| Máximo de avisos por curso | 3 | Número máximo de avisos por inactividad por persona y curso. |
| Asunto / Cuerpo del mensaje | Textos en español (ver ejemplos) | Editables. Si se dejan vacíos se usa el texto por defecto en el idioma de la persona. |

**Recordatorio de finalización**

| Ajuste | Por defecto | Descripción |
|---|---|---|
| Activado | Sí | Activa o desactiva este tipo de recordatorio en toda la plataforma. |
| Días de antelación | `7,1` | Lista de días antes del fin en los que se envía el recordatorio. |
| Asunto / Cuerpo del mensaje | Textos en español (ver ejemplos) | Editables. |

**Marcadores** que se pueden usar en asuntos y cuerpos:

| Marcador | Valor |
|---|---|
| `{firstname}`, `{lastname}` | Nombre y apellidos de la persona. |
| `{coursename}` | Nombre del curso. |
| `{courseurl}` | Enlace al curso (el correo ya incluye un botón «Ir al curso»). |
| `{days}` | Número de días: sin acceder (inactividad) o que faltan para el fin (finalización). |
| `{daystext}` | Lo mismo con la unidad y bien concordado: «1 día», «7 días». |
| `{enddate}` | Fecha de finalización (curso o matrícula, la primera), en la zona horaria de la persona. |
| `{progress}` | Porcentaje de progreso del curso (`core_completion\progress`), p. ej. «40 %», o «sin datos de progreso». |
| `{sitename}` | Nombre de la plataforma. |

### Hora de envío

La tarea se ejecuta cada día a las 9:00 (minuto aleatorio). Se cambia en *Administración del sitio >
Servidor > Tareas > Tareas programadas* («Enviar recordatorios automáticos al alumnado»).

### Por curso

En cada curso, *Más > Recordatorios automáticos* (capacidad `local/slxdreminders:managecourse`, que tienen
el profesorado con edición y el gestor) permite **desactivar** cada tipo de recordatorio solo para ese curso
y muestra cuántos recordatorios se han enviado (solo totales, sin listado de personas).

### Preferencias de cada persona

Los correos se envían con la **API de mensajería de Moodle** (proveedores `inactivity` y `enddate`), así que
cada persona puede desactivarlos en *Preferencias > Preferencias de notificación*. Por defecto están
activados por correo electrónico y como notificación web. El enlace a estas preferencias aparece en el
pie de cada correo.

## Quién recibe recordatorios

Solo se envían a personas que cumplen **todo** lo siguiente:

- Matrícula activa (método de matriculación activado, matrícula no suspendida, dentro de sus fechas).
- Alguno de los roles destinatarios en el contexto del curso.
- Cuenta no eliminada, no suspendida, confirmada y con dirección de correo.
- Curso visible, ya empezado y no finalizado (la fecha de fin del curso no ha pasado).
- Curso **no completado** (sin finalización de curso registrada y progreso inferior al 100 %).

Además:

- **Nunca dos correos el mismo día** para la misma persona y el mismo curso: el recordatorio de finalización
  tiene prioridad y el aviso por inactividad se pospone al día siguiente.
- El recordatorio de finalización se envía **una vez por umbral**. Si la persona se matricula tarde, solo se
  envía el umbral más cercano (no varios de golpe). Si se amplía la fecha de fin, los recordatorios se
  reactivan para la nueva fecha.
- Se aplica una tolerancia de 1 hora en los plazos para que pequeñas variaciones en la hora de ejecución
  del cron no retrasen un aviso un día entero.

## Ejemplos de correo

Los textos por defecto (español) son estos. Las capturas se generaron con el plugin (curso de ejemplo).

### Aviso por inactividad

![Aviso por inactividad](docs/ejemplo-inactividad.png)

```
Asunto: Te esperamos en el curso «Competencias digitales básicas»

Hola, Ana:

Llevas 9 días sin entrar en el curso Competencias digitales básicas.

Tu progreso actual es: 40 %. Puedes continuar justo donde lo dejaste, a tu
ritmo y cuando mejor te venga.

Ir al curso: https://example.com/course/view.php?id=…
```

### Recordatorio de finalización

![Recordatorio de finalización](docs/ejemplo-finalizacion.png)

```
Asunto: El curso «Competencias digitales básicas» finaliza el 30 de noviembre de 2026

Hola, Ana:

Te recordamos que el curso Competencias digitales básicas finaliza el 30 de
noviembre de 2026 (tiempo restante: 7 días).

Tu progreso actual es: 65 %. Aún estás a tiempo de completarlo.

Si tienes cualquier duda, consulta la ayuda de la plataforma.
```

Pie común: *«Has recibido este mensaje porque tienes una matrícula activa en «…» en {nombre del sitio}.
Es un aviso automático: no respondas a este correo. Puedes desactivar estos avisos en tus preferencias de
notificaciones.»*

El HTML completo y la versión en texto plano de cada ejemplo están en [`docs/`](docs/). El remitente es la
dirección *no-reply* de la plataforma.

## Plantillas

Toda la salida para las personas usuarias sale de plantillas Mustache, que cualquier tema puede sobrescribir en `theme/<tema>/templates/local_slxdreminders/` sin tocar el plugin.

| Plantilla | Dónde se usa |
|---|---|
| `local_slxdreminders/email` | Versión HTML de los correos (estilos en línea). |
| `local_slxdreminders/email_text` | Versión de texto de los correos. |
| `local_slxdreminders/course_intro` | Introducción de la página de ajustes del curso. |
| `local_slxdreminders/course_summary` | Resumen de recordatorios enviados en el curso (solo cifras agregadas). |
| `local_slxdreminders/sitewide_disabled` | Aviso del formulario del curso cuando un tipo está desactivado en el sitio. |

## Protección de datos

- **Datos mínimos en el correo**: nombre, curso, fechas y porcentaje de progreso. No se incluyen datos del
  perfil (DNI/NIE, fecha de nacimiento, etc.).
- **Registro mínimo** (`local_slxdreminders_log`): persona, curso, tipo, umbral y fecha de envío. Sirve para
  no repetir avisos y para estadísticas agregadas. Se **borra automáticamente** pasados 365 días
  (configurable), al borrar el curso y al borrar la persona.
- **API de privacidad** implementada: exportación y borrado de los datos por persona y por curso
  (RGPD, derechos de acceso y supresión). El contenido de los mensajes lo guarda el subsistema
  `core_message`.
- **Derecho de oposición**: cada persona puede desactivar los avisos en sus preferencias de notificaciones.
- La página por curso solo muestra **totales**, nunca un listado de personas.

## Estructura

| Fichero | Contenido |
|---|---|
| `classes/manager.php` | Lógica: selección de destinatarios, plantillas, envío y registro. |
| `classes/task/send_reminders.php` | Tarea programada diaria. |
| `classes/privacy/provider.php` | API de privacidad. |
| `classes/observer.php` | Limpieza al borrar cursos o personas. |
| `classes/form/course_settings.php`, `course.php`, `lib.php` | Página de configuración por curso y enlace en el menú del curso. |
| `db/messages.php` | Proveedores de mensajes `inactivity` y `enddate`. |
| `db/install.xml` | Tablas `local_slxdreminders_log` y `local_slxdreminders_course`. |
| `templates/` | Plantillas Mustache de los correos y de la página del curso (ver [Plantillas](#plantillas)). |
| `classes/output/course_summary.php` | Datos del resumen de recordatorios del curso. |
| `tests/` | Tests PHPUnit y Behat (ver [Pruebas](#pruebas)). |
| `.github/workflows/ci.yml` | Integración continua con `moodle-plugin-ci` en GitHub Actions. |

## Pruebas

**PHPUnit** (`vendor/bin/phpunit --testsuite local_slxdreminders_testsuite`), 32 tests:

| Fichero | Qué cubre |
|---|---|
| `tests/manager_test.php` | Configuración y valores por defecto, ajustes por curso, cálculo de la fecha de fin (curso o matrícula), plantillas, construcción del mensaje (escape HTML, texto plano, color, pie), selección de destinatarios (roles, matrícula, cuenta, curso, finalización), envío completo sin duplicados, repetición y máximo de avisos por inactividad, un solo correo al día, umbrales de finalización y reactivación al ampliar la fecha, desactivación por sitio y por curso, progreso del 100 % y correo no válido, y purga del registro. |
| `tests/task/send_reminders_test.php` | Registro y ejecución de la tarea programada. |
| `tests/observer_test.php` | Limpieza al borrar cursos y personas. |
| `tests/privacy/provider_test.php` | API de privacidad: metadatos, contextos, personas, exportación y borrado (`provider_testcase`). |
| `tests/lib_test.php` | Enlace en la administración del curso solo con la capacidad y nunca en la portada. |
| `tests/form/course_settings_test.php` | Formulario por curso y aviso de tipos desactivados en todo el sitio. |

**Behat** (`tests/behat/course_settings.feature`, etiqueta `@local_slxdreminders`): el profesorado desactiva un
tipo de recordatorio en su curso, ve el aviso de los tipos desactivados en todo el sitio y el resumen de envíos
tras ejecutar la tarea programada; el alumnado no ve el enlace.

## Integración continua

`.github/workflows/ci.yml` ejecuta con [moodle-plugin-ci](https://moodlehq.github.io/moodle-plugin-ci/) 4:
phplint, phpmd (informativo), phpcs y phpdoc (0 avisos), validate, savepoints, mustache, grunt, PHPUnit y Behat
sobre Moodle 4.5, 5.1, 5.2 y 5.3 (PHP 8.1 a 8.4, PostgreSQL 17 y MariaDB 11.4).

## Licencia

GNU GPL v3 o posterior. © 2026 Studio LXD.
