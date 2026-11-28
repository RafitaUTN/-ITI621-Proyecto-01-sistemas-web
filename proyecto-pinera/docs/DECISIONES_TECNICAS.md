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

