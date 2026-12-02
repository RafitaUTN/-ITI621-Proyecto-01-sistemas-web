# Decisiones técnicas F1

- DEC-01: Laravel 13 y Sanctum; MySQL configurado como destino en `.env.example`. MySQL 8.0.46 fue verificado con un servidor y `pdo_mysql` temporales aislados; no quedaron instalados en el sistema. El profesor confirmó que el proyecto utilizará exclusivamente Laravel 13 como API REST; no se utilizará JSON Server.
- DEC-02: identificadores enteros; API bajo `/api`, nombres de dominio en español y snake_case; superficies en hectáreas DECIMAL(12,4), mayores que cero en fincas, serializadas como cadenas decimales; fechas ISO 8601 UTC. La fecha de registro es `created_at`. Estados de finca `activa`/`inactiva`. `codigo` es único incluso tras borrado lógico. Paginación estable por ID, 15 registros y metadatos estándar de Laravel.
- Los errores JSON de Laravel contienen `message`, y en 422 también `errors` por campo; 401 sin autenticación, 403 sin permiso, 404 inexistente o eliminado, 429 con `Retry-After`. Credenciales incorrectas producen 422 sin revelar si el usuario existe.
- Roles: administrador consulta, crea, actualiza y elimina; operador consulta, crea y actualiza; consulta solo lee. Roles desconocidos no tienen permisos de dominio. `rol` no es asignable masivamente desde peticiones. Cada módulo futuro debe definir su Policy y autorizar explícitamente cada acción; Form Requests deben autorizar antes de validar. Sanctum usa Bearer tokens, logout revoca el token actual. No se exponen rutas de creación de usuarios ni de asignación de roles.
- Login limitado a 5 solicitudes/minuto por IP; rutas autenticadas a 60/minuto por usuario. Las pruebas aíslan la caché. En despliegue con varios procesos/servidores usar caché compartida con operaciones atómicas y configurar proxies confiables correctamente para que la IP sea real.
- Finca usa SoftDeletes. El código de una finca eliminada se reserva. Las reglas de borrado/desactivación jerárquica y restricciones de áreas de hijos corresponden a DEC-03 de Alonso; se debe proteger la integridad antes de habilitar sus operaciones.
- El diagrama de entidades futuras es conceptual, no promete campos, migraciones ni comportamiento ya implementados. Servicios de negocio reutilizables en `app/Services` cuando se necesiten; controladores API, Form Requests, Resources y Policies en carpetas convencionales; pruebas Feature en `tests/Feature`.

## Fase 2 — Administración de lotes y secciones

### Arquitectura

Se mantiene la arquitectura establecida en la Fase 1,
utilizando Laravel 13, Eloquent ORM, Form Requests,
API Resources, Policies y controladores REST.

### Base de datos

- Se incorporaron las tablas lotes y secciones.
- Se establecieron relaciones de uno a muchos entre
  fincas, lotes y secciones.
- Se utilizaron claves foráneas para garantizar
  la integridad referencial.
- Las superficies se almacenan mediante DECIMAL(12,4).
- Se implementó eliminación lógica con SoftDeletes.
- Se incorporaron factories y seeders reproducibles.

### Reglas de negocio

- Los códigos de lotes son únicos dentro de cada finca.
- Los códigos de secciones son únicos dentro de cada lote.
- Las superficies deben ser mayores que cero.
- La suma de las áreas de los lotes no puede superar
  el área total de la finca.
- La suma de las áreas de las secciones no puede
  superar el área total del lote.
- No se permite eliminar fincas con lotes asociados
  que no hayan sido eliminados lógicamente.
- No se permite eliminar lotes con secciones asociadas
  que no hayan sido eliminadas lógicamente.
- No se permite reducir la superficie de un registro
  padre por debajo del área ocupada por sus hijos.
- Los registros inactivos conservan su superficie asignada.
- Los registros eliminados lógicamente dejan de
  contabilizarse en las superficies asignadas.
- No se permite trasladar secciones entre lotes.
- No se permite registrar ni actualizar registros hijos
  cuando sus respectivos padres están inactivos.
- Se utilizaron transacciones para proteger las
  operaciones relacionadas con superficies.

### Seguridad

Se conserva la autenticación mediante Laravel Sanctum
y la limitación de solicitudes de la Fase 1.

Se implementaron LotePolicy y SeccionPolicy:

- Administrador: consultar, registrar, actualizar y eliminar.
- Operador: consultar, registrar y actualizar.
- Consulta: únicamente consultar.

### Entorno de desarrollo

Se utilizó PHP 8.5.0, Composer 2.8.12, Laravel 13.44.1,
Visual Studio Code, GitHub Desktop, SQLite y Bruno.

La configuración local con SQLite no modifica la
configuración MySQL establecida en .env.example.

Las pruebas de esta fase fueron realizadas con SQLite.

### Pruebas realizadas

- 9 pruebas automatizadas correspondientes a F1.
- 6 pruebas automatizadas de lotes.
- 8 pruebas automatizadas de secciones.
- 5 pruebas automatizadas de integridad jerárquica.
- Total: 28 pruebas automatizadas aprobadas.
- 11 pruebas manuales de lotes en Bruno.
- 13 pruebas manuales de secciones en Bruno.
- Total: 24 pruebas manuales completadas en F2.

### Alcance de la siguiente fase

Se entrega la estructura de fincas, lotes y secciones
para que el integrante 3 implemente la distribución
de áreas y las consultas por condición productiva.

## Fase 3 — Gestión de áreas y condiciones productivas

### Arquitectura

Se mantiene Laravel 13, Eloquent ORM, Form Requests,
API Resources, Policies y autenticación con Sanctum.

### Base de datos

Se amplió la tabla secciones con los campos:

- area_sin_preparar DECIMAL(12,4).
- area_preparada DECIMAL(12,4).
- area_sembrada DECIMAL(12,4).

Los tres campos tienen un valor inicial de cero.
No se incorporaron nuevas tablas ni relaciones.

El área disponible se calcula dinámicamente para
evitar información redundante.

### Reglas de negocio

- Las superficies no pueden ser negativas.
- Se permiten hasta cuatro decimales.
- Las categorías no duplican superficies.
- La suma de áreas clasificadas no puede superar
  el área total de la sección.
- No se permite reducir el área total por debajo
  de la superficie clasificada.
- La finca, el lote y la sección deben estar activos
  para actualizar la distribución.
- Los registros inactivos conservan su superficie.
- Los registros eliminados no se contabilizan.
- Se utilizan transacciones y bloqueos.
- Las comparaciones de superficies utilizan enteros
  escalados a cuatro decimales.

### Consultas y resúmenes

Se implementaron filtros por condición productiva:
sin_preparar, preparada, sembrada y disponible.

La paginación conserva el filtro aplicado y presenta
15 registros por página.

Se incorporaron resúmenes por lote y finca,
diferenciando la superficie disponible dentro de
las secciones y la superficie sin asignar.

### Seguridad

- Administrador: consultar y actualizar áreas.
- Operador: consultar y actualizar áreas.
- Consulta: únicamente consultar áreas.

Se conserva la autenticación y limitación de
solicitudes de las fases anteriores.

Los tokens de Bruno no se publican en GitHub.
En producción se debe utilizar APP_DEBUG=false.

### Entorno de desarrollo

- Windows y PowerShell.
- PHP 8.4.26.
- Laravel 13.44.1.
- Composer.
- Visual Studio Code.
- SQLite.
- Git y GitHub.
- Bruno.

La configuración MySQL de .env.example se conserva.
Las pruebas de F3 se realizaron con SQLite.
La validación de F3 sobre MySQL queda pendiente.

### Pruebas realizadas

- 28 pruebas automatizadas heredadas.
- 16 pruebas automatizadas incorporadas.
- 44 pruebas automatizadas aprobadas.
- 331 aserciones confirmadas en la ejecución final (35.72 segundos).
- Ocho aserciones adicionales verifican la conservación del filtro en los enlaces de paginación.
- 12 solicitudes manuales revisadas en Bruno.

### Modelo entidad-relación

Se actualizaron o incorporaron:

- ER.md.
- ER_F3.drawio.
- ER_F3.svg.
- render_diagrama_f3.py.

Se conservan los diagramas anteriores.
El SVG fue generado mediante PowerShell debido
a que Python no estaba disponible localmente.

### Continuidad de F4

La siguiente fase deberá implementar las unidades
productivas, etapas e historial, manteniendo la
coherencia con las superficies sembradas de F3.

## Fase 4 — Etapas productivas

### N01 implementado y verificado

El catálogo se almacena en `etapas_productivas`. Sus códigos y
posiciones de presentación son únicos. `orden` permite mostrar el
catálogo de forma estable, pero no restringe ni valida transiciones
agrícolas. Los estados admitidos son `activa` e `inactiva`; una etapa
inactiva permanece consultable. No se implementa eliminación porque
RF-05 solo exige registrar, consultar y actualizar el catálogo.

El seeder incorpora idempotentemente las nueve etapas de referencia.
Las rutas usan Sanctum, `throttle:api`, Form Requests, API Resource y
Policy. Administrador y operador pueden registrar y actualizar;
consulta solo puede leer. La consulta individual se incluye para
mantener el contrato REST existente y devolver 404 ante identificadores
inexistentes.

N01 fue verificado en SQLite con 9 pruebas y 52 aserciones propias. La
suite acumulada alcanzó 53 pruebas y 383 aserciones. Antes de N01 se
aplicó, de forma separada, el formato de Pint pendiente en tres archivos
heredados de F3; la regresión permaneció en 44 pruebas y 331 aserciones.

## DEC-05 — Unidades, etapas e historial

### Decisiones implementadas y verificadas

- `etapas_productivas` utiliza identificadores enteros, código único,
  nombre, descripción opcional, orden de presentación, estado y marcas
  de tiempo.
- No existe eliminación de etapas. Una desactivación impide que una
  etapa sea elegible para nuevas asociaciones,
  sin afectar consultas ni historial previo.
- La Policy mantiene el contrato de roles de DEC-02.

- `unidades_productivas` pertenece a `secciones` mediante clave
  foránea restrictiva. Cada unidad representará una superficie
  efectivamente sembrada, expresada en hectáreas `DECIMAL(12,4)`.
- Los códigos de unidad son únicos dentro de su sección. La suma de
  superficies de todas las unidades, activas o inactivas, no puede superar
  `secciones.area_sembrada`.
- `historial_etapas` pertenece a una unidad productiva y a una etapa
  productiva mediante claves foráneas restrictivas. La asociación de
  etapas se realizará por unidad; las consultas exigidas por sección se
  derivarán de sus unidades.
- Las unidades admiten `activa` e `inactiva`. Ambos estados reservan su
  superficie; inactivar una unidad no libera área automáticamente. Solo
  una unidad activa y con jerarquía activa puede recibir transiciones.
- El historial registrará fecha de inicio, fecha de finalización
  opcional, observaciones y estado. Un registro vigente tendrá fecha de
  finalización nula. El historial cerrado no será sobrescrito.
- Cambiar de etapa cierra el registro vigente y crea otro dentro de
  una única transacción. No se impondrá que la nueva etapa sea la
  siguiente según `orden`; solo se validará consistencia temporal y que
  la etapa esté activa.
- La creación de unidades, los cambios de etapa y las reducciones de
  área bloquean finca, lote, sección y luego unidad, cuando corresponde,
  con `lockForUpdate`. Las
  comparaciones de superficie usarán enteros escalados a cuatro
  decimales, conforme a DEC-03 y DEC-04.
- Reducir `area_sembrada` por debajo del área asignada a unidades y
  eliminar una sección con unidades asociadas se rechaza con 422.
  Las unidades y el historial no se eliminarán en cascada.
- Administrador y operador pueden crear unidades y cambiar etapas; consulta
  tendrá acceso de lectura. Todas las rutas permanecerán bajo Sanctum y
  `throttle:api`.
- Para F5 se expone `ConsultaProduccionPorEtapa`, que agrupa el área de las
  unidades por etapa vigente y cuente secciones distintas, evitando
  duplicar una sección con varias unidades en la misma etapa.

Las fechas se guardan como `DATE`. Una etapa no puede iniciar antes de
la siembra ni antes de la etapa vigente. Se permiten transiciones el
mismo día: los intervalos se interpretan como `[fecha_inicio, fecha_fin)`.
No se rechazan fechas futuras por una regla no indicada en el enunciado.
El historial usa `vigente` y `finalizada`; solo el flujo transaccional
puede cerrar el registro vigente. Una etapa desactivada conserva sus
asociaciones e historial, pero no puede ser seleccionada de nuevo.

N02, N03 y N04 fueron verificadas en SQLite con 25 pruebas y 130
aserciones propias. La suite acumulada alcanzó 78 pruebas y 513
aserciones. Los bloqueos y el orden de adquisición son compatibles con
MySQL, pero la concurrencia real en MySQL queda pendiente de validación.

## Cierre DEC-05 — auditoría N05

- Las unidades activas o inactivas reservan superficie y conservan historia.
- Producción vigente exige jerarquía activa, registro abierto y fecha de
  inicio efectiva; una fecha futura es programación separada.
- Un único historial abierto se garantiza por transacción y bloqueo de la
  unidad. No se añadió un índice parcial no portable SQLite/MySQL; una
  escritura directa fuera del servicio no recibe esta garantía.
- El orden de bloqueo es finca, lote, sección, unidad e historial/etapa.
  Rollback se probó en SQLite; contención real requiere MySQL.
- Consultas y servicio comparten criterio, deduplican secciones por etapa y
  separan área sin unidad de unidades sin etapa.
- PUT/PATCH siguen el contrato parcial acumulativo; código y orden son
  únicos, y orden no restringe transiciones.

Evidencia: 83 pruebas/559 aserciones y Bruno CLI 23/23. Estado F4:
EN_REVISION; validación MySQL pendiente.

## DEC-06 — Reportes F5 (para revisión del equipo)

- Las áreas físicas de finca y lote no se suman a las secciones: son niveles de la misma jerarquía. El resumen usa la suma de áreas de sección y la fórmula F3: disponible = total de secciones − sin preparar − preparada − sembrada. `area_sin_asignar_a_secciones` compara el total físico del padre con las secciones, no representa el disponible interno. Pendiente de preparación corresponde a `area_sin_preparar`; no se suma al disponible.
- Los reportes de área incluyen inactivos, pero excluyen eliminados lógicamente, como F3. Los lotes y secciones se incluyen anidados. Superficies en hectáreas con cuatro decimales.
- Producción vigente requiere unidad, sección, lote y finca activos, e intervalo `[inicio, fin)`, con fin nulo permitido. Etapas futuras cuentan desde su fecha efectiva; las etapas de catálogo desactivadas conservan asociaciones previas. Cada sección se cuenta una vez por etapa; no se expone un total global de secciones, pues sumar los conteos por etapa podría duplicarlas.
- `area_sembrada_secciones` y `area_asignada_unidades` incluyen inactivas; estas últimas siguen reservando superficie. `area_sin_asignar_unidades` es la diferencia. `area_unidades_con_etapa` solo incluye producción vigente en jerarquía activa; `area_unidades_sin_etapa` es área asignada sin etapa vigente en jerarquía activa, no necesariamente unidades sin historial.
- Filtros opcionales `finca_id`, `lote_id`: enteros existentes no eliminados, consistentes entre sí; invalidación 422. Sin producción se devuelve `data: []` y totales cero cuando no hay superficie. Las etapas sin producción no se listan. Áreas por finca no tiene filtros ni paginación. Ver `docs/endpoints/F5.md`.
- F4 permanece pendiente de aceptación formal. Las asignaciones contradicen los nombres responsables de F3/F5; el equipo debe confirmarlos. MySQL y concurrencia siguen pendientes de verificación.
