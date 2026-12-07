# ITI-621 — Proyecto 1 | Asignaciones y registro para IA

Fuente normativa: `ITI621 Proyecto 01.docx`, Universidad Técnica Nacional, páginas 1–7. Objetivo: API REST para administrar fincas productoras de piña, lotes, secciones, áreas y etapas productivas.

## 0. Stack tecnológico y contrato de desarrollo

- Framework obligatorio para el equipo: Laravel 13, API REST sin frontend obligatorio.
- PHP 8.3 o superior, Composer 2; verificar requisitos efectivos de composer.json y registrar versiones instaladas.
- Stack acordado como propuesta de implementación: MySQL, Eloquent, Laravel Sanctum, PHPUnit, Bruno, Git y Laravel Pint. Laravel Boost es opcional como ayuda para IA.
- El profesor confirmó el uso de Laravel 13 como API REST; se mantienen todos los requisitos funcionales del proyecto.
- Usar migraciones incrementales, factories y seeders; nunca editar migraciones ya compartidas ni ejecutar migrate:fresh sobre datos ajenos sin autorización.
- Rutas en `routes/api.php` (prefijo /api automático), controladores en `app/Http/Controllers/Api`, Form Requests en `app/Http/Requests`, Resources en `app/Http/Resources`, modelos en `app/Models`, Policies en `app/Policies`. Servicios de negocio reutilizables en `app/Services` cuando sean necesarios.
- Usar Eloquent, claves foráneas, SoftDeletes para entidades con eliminación lógica, transacciones para cambios relacionados y bloqueos cuando sean necesarios para preservar invariantes concurrentes. Evitar consultas N+1 y duplicar lógica de agregación.
- Convenciones propuestas: IDs enteros, nombres de dominio en español, tablas y campos snake_case, hectáreas DECIMAL(12,4), fechas ISO 8601, created_at como fecha de registro. Registrar cualquier excepción antes de cambiar contratos.
- Respuestas JSON consistentes mediante Resources; enviar Accept: application/json. Códigos 200, 201, 204, 401, 403, 404, 422 y 429 según corresponda. Definir formato de errores y paginación en F1.
- Seguridad base: Sanctum con Bearer tokens, roles administrador (CRUD), operador (consulta, creación y actualización), consulta (solo lectura). Policies/Gates aplicados explícitamente; no basta generar una Policy. Límites propuestos: 60 solicitudes/minuto por usuario y 5 intentos de login/minuto por IP. Proteger todas las rutas de dominio; login público limitado. Registrar decisiones finales en DEC-02.
- Pruebas Feature por módulo, base de datos de pruebas aislada, pruebas de autorización y regresión. Nunca usar la base de producción para pruebas.
- Documentación acumulativa: README.md, docs/diagramas/ER.md (Mermaid), docs/endpoints/, docs/DECISIONES_TECNICAS.md, bruno/. Mantener .env.example sin secretos y composer.lock versionado.

### Comandos iniciales (Rafa, solo si aún no existe el proyecto)

```bash
php -v
composer --version
composer create-project laravel/laravel proyecto-pinera "^13.0"
cd proyecto-pinera
php artisan --version
php artisan install:api
# Configurar .env y crear la base MySQL antes de migrar.
php artisan migrate
php artisan make:model Finca -mfs
php artisan make:controller Api/FincaController --api --model=Finca
php artisan make:request StoreFincaRequest
php artisan make:request UpdateFincaRequest
php artisan make:request LoginRequest
php artisan make:resource FincaResource
php artisan make:controller Api/AuthController
php artisan make:policy FincaPolicy --model=Finca
php artisan make:migration add_rol_to_users_table --table=users
php artisan make:seeder UserSeeder
```

No repetir generadores si los archivos existen. Los comandos no equivalen a implementación ni a pruebas aprobadas.

### Comandos comunes de recepción y entrega

```bash
composer install
php artisan --version
php artisan migrate:status
php artisan migrate
php artisan route:list --path=api
php artisan test
./vendor/bin/pint --test
php artisan serve
```

Configurar primero `.env`, APP_KEY y una base de datos local; para una instalación nueva copiar `.env.example` y ejecutar `php artisan key:generate`. Revisar migraciones antes de ejecutarlas. Cada integrante crea su rama desde el commit aceptado anterior y registra el commit de entrega; no hacer push sin autorización.

## 1. Estado inicial y orden obligatorio

- Integrante habilitado: integrante 5, F5; nombre pendiente de confirmación.
- Última entrega integrada y técnicamente verificada: F3 en `e16c6dd`; no se registra una aceptación formal adicional del equipo.
- Avance de F4: N01–N05 recibidas; el equipo dio el visto bueno informado el 2026-12-02. La corrección posterior de concurrencia y su verificación MySQL están en `proyecto-pinera/docs/AUDITORIA_F4.md`.
- Distribución vigente: Rafa (F1), Alonso (F2), Pamela (F3), Andrew Mena (F4) e integrante 5 por confirmar para reportes e integración final.
- Meta de esfuerzo: 20% por persona, estimación inicial, no horas verificadas. Si una fase resulta desproporcionada, acordar y documentar la redistribución antes de ejecutarla.

| Fase | Responsable | Alcance | Estado | Commit de entrega |
|---|---|---|---|---|
| F1 | Rafa | Base, fincas, infraestructura de seguridad | COMPLETADO | Commit original de F1 por registrar |
| F2 | Alonso | Lotes y CRUD de secciones | COMPLETADO | Incluido en main |
| F3 | Pamela | Áreas y consultas de condición productiva | COMPLETADO | e16c6dd |
| F4 | Andrew Mena | Etapas, unidades e historial | COMPLETADO | Merge `64c778d`; corrección concurrente incluida en la entrega F5 en revisión |
| F5 | Integrante 5 por confirmar | Reportes, permisos e integración | EN_REVISION | Pendiente de revisión del PR |


Estados válidos: PENDIENTE, EN_PROGRESO, BLOQUEADO, EN_REVISION, COMPLETADO. Solo una fase de implementación activa a la vez. La siguiente empieza tras verificar la entrega anterior.

## 2. Instrucciones permanentes para la IA

1. Leer este archivo, el enunciado original, README, configuración, esquema de datos, rutas, pruebas y estado del repositorio antes de editar. Confirmar quién es el integrante actual; no inferirlo del nombre de usuario.
2. Trabajar únicamente en tareas de su fase. Conservar arquitectura, convenciones, contratos y datos previos. No reemplazar el proyecto ni introducir otro framework sin aprobación. Si falta una dependencia anterior, registrar el bloqueo y solicitar autorización para corregirla.
3. Verificar el commit recibido y ejecutar las pruebas existentes antes de cambiar código. No borrar pruebas para conseguir resultados favorables.
4. Implementar cambios pequeños, documentar rutas y reglas, actualizar colección Bruno o equivalente, mecanismo de datos y diagrama cuando corresponda. Cada integrante prueba su módulo y las dependencias afectadas.
5. Actualizar este mismo archivo después de cada tarea verificable: checkbox, estado, evidencia, archivos, pruebas y pendientes. No marcar como completado código solo generado o pruebas no ejecutadas. No inventar commits, resultados ni fechas. Mantener historial anterior.
6. No guardar secretos ni tokens reales en el repositorio. No publicar ni hacer push sin autorización. Si no se puede editar este archivo, devolver el parche Markdown y declarar que falta aplicarlo.
7. Al cerrar fase, entregar cambios reproducibles, ejecutar regresión, registrar evidencia y solicitar aceptación del siguiente integrante (o del equipo en F5). Solo tras aceptación marcar COMPLETADO y habilitar la siguiente fase.

## 3. Asignaciones y criterios de aceptación

### F1 — Rafa (sin dependencia previa)
- [x] R01 Inicializar repositorio y estructura API; configurar Laravel 13, MySQL, Sanctum mediante install:api, .env.example, composer.lock, comandos de ejecución, datos iniciales reproducibles y README. Registrar versiones y convenciones de rutas, controladores, servicios y pruebas.
- [x] R02 Diseñar modelo inicial y relaciones previstas finca → lote → sección → unidad productiva; catálogo e historial. Crear diagrama ER inicial en Mermaid y migraciones, factories y seeders de su fase; dejar las entidades futuras como diseño conceptual, sin implementar módulos ajenos. Acordar contratos de IDs, hectáreas, estados, errores y borrado lógico.
- [x] R03 RF-01: registrar, listar, consultar por ID, actualizar y eliminar lógicamente fincas. Campos: ID, nombre, código, ubicación, área total en hectáreas, estado activa/inactiva, fecha de registro. Implementar Finca, migración, FincaController, Form Requests, FincaResource y SoftDeletes. La consulta de lotes asociados queda en F2.
- [x] R04 Implementar infraestructura reutilizable de autenticación por tokens, autorización por permisos y rate limit por usuario o cliente; definir respuestas 401, 403 y 429. Implementar login/logout, HasApiTokens en User, roles mediante migración y seeders, FincaPolicy, Gate::authorize o middleware can, RateLimiter en AppServiceProvider y middleware auth:sanctum/throttle. Aplicar a fincas y dejar instrucciones de integración para todos los módulos.
- [x] R05 Probar fincas y seguridad base; documentar endpoints, solicitudes Bruno y decisiones técnicas propias.

Entrega a Alonso: API ejecutable, datos reproducibles, modelo inicial, contratos y seguridad reutilizable. Aceptación: CRUD de fincas y borrado lógico funcionan; pruebas positivas y negativas ejecutadas; token inválido y límite excedido comprobados.

### F2 — Alonso (requiere F1)

Implementación Laravel: modelos Lote y Seccion, migraciones con claves foráneas, relaciones Eloquent Finca–Lote–Seccion, controladores API, Form Requests, Resources, Policies, factories y pruebas Feature. Añadir rutas anidadas sin romper las de F1.
- [x] A01 RF-02: registrar lote asociado a finca, listar, consultar por ID, actualizar, eliminar lógicamente y consultar lotes de una finca (pendiente RF-01). Campos: ID, código, nombre/descripción, finca, área total, estado.
- [x] A02 RF-03: registrar sección asociada a lote, listar, consultar por ID, actualizar, eliminar lógicamente y consultar secciones de un lote (RF-02). Campos: ID, código, nombre/descripción, lote, área total, estado de utilización, fecha de registro.
- [x] A03 Validar relaciones, referencias inexistentes y estados; definir política de registros hijos al desactivar un padre y restricciones de superficies jerárquicas como decisiones de diseño, sin presentarlas como requisitos textuales.
- [x] A04 Aplicar seguridad de F1 a las rutas propias, actualizar datos iniciales y diagrama ER.
- [x] A05 Probar CRUD, relaciones y regresión de fincas; documentar rutas, Bruno y decisiones propias.

Entrega a Andrew: jerarquía navegable y datos de ejemplo. Aceptación: no se crean referencias huérfanas; borrado lógico y consultas anidadas funcionan. Consultas de áreas y condición productiva de RF-03 quedan explícitamente para F3.

### F3 — Andrew (requiere F2)

Implementación Laravel: migración incremental y modelo de distribución de áreas según DEC-04, Form Requests, servicio de áreas y agregaciones reutilizable, controlador API, Resources y Policies. Validar invariantes también en actualizaciones de sección; usar transacciones y precisión decimal. Añadir pruebas Feature y datos de ejemplo.
- [ ] D01 RF-04: modelar y registrar/actualizar distribución de áreas por sección: sin preparar, preparada, sembrada y disponible. Resolver y documentar con el equipo la posible superposición entre sin preparar y disponible antes de implementar; no sumar dos veces una superficie.
- [ ] D02 Validar áreas no negativas y suma de categorías no superpuestas ≤ área total de sección. Impedir que una actualización del área total invalide la distribución existente. Usar hectáreas y precisión acordada.
- [ ] D03 RF-04: consultar área total, sin preparar, preparada, sembrada y disponible; resumen de áreas por lote y finca. Exponer servicio de agregación reutilizable para F5.
- [ ] D04 Completar RF-03: consultar áreas de una sección y filtrar secciones por condición productiva. Exponer contrato de área sembrada para F4. Aplicar seguridad y actualizar modelo/datos.
- [ ] D05 Probar límites, cero, exceso, doble conteo, cambios de distribución y agregaciones; documentar rutas, Bruno y reglas propias.

Entrega a Andrew: distribución consistente y consultas reutilizables. Aceptación: se rechazan superficies inválidas; totales coinciden con datos de prueba; se identifica si una sección tiene área sembrada.

### F4 — Andrew (requiere F3)

Implementación Laravel: modelos EtapaProductiva, UnidadProductiva e historial, migraciones y relaciones Eloquent, seeders del catálogo, controladores API, Form Requests, Resources, Policies y servicio transaccional de cambio de etapa. Coordinar restricciones de reducción de áreas con F3. Añadir pruebas Feature.
- [x] N01 RF-05: registrar, consultar y actualizar catálogo de etapas. Referencias del enunciado: preparación del terreno, siembra, desarrollo vegetativo, inducción floral, floración, desarrollo del fruto, maduración, cosecha y renovación/preparación de nuevo ciclo. Verificado en SQLite con pruebas de CRUD, validación, permisos, 404, orden e idempotencia del seeder.
- [x] N02 Registrar unidades productivas independientes para superficies sembradas en fechas distintas; vincular a sección y validar que no se contabilice más superficie sembrada que la disponible según F3. No permitir producción en secciones sin área sembrada. Verificado con 9 pruebas y 51 aserciones.
- [x] N03 Asociar y cambiar etapa de sección o unidad sembrada, conservando historial: sección/unidad, etapa, fecha inicio, fecha fin cuando corresponda, observaciones y estado. Definir transición consistente y cierre del registro anterior; no sobrescribir historial. Verificado con 8 pruebas y 42 aserciones.
- [x] N04 Consultar etapa actual, historial y secciones por etapa. Definir cómo se representa una sección con varias unidades en etapas distintas y coordinar con F5 el conteo sin duplicación. Aplicar seguridad y actualizar esquema/datos. Verificado con 8 pruebas y 37 aserciones.
- [x] N05 Probar catálogo, transiciones, historial, unidades independientes y rechazo de áreas no sembradas; documentar rutas, Bruno y decisiones propias. Verificada en SQLite; MySQL/concurrencia real y revisión visual siguen documentadas como limitaciones.

Entrega al integrante 5 por confirmar: historial consultable y servicio de producción por unidad/etapa. Aceptación: dos unidades de una sección pueden evolucionar independientemente; no se pierde historial ni se excede área sembrada. Acordar con F3 cómo impedir que una reducción posterior de área invalide unidades existentes.

### F5 — Pamela (requiere F4)

Implementación Laravel: controlador de reportes, servicios de consulta y Resources reutilizando agregaciones existentes; verificar Policies, Sanctum y RateLimiter en todas las rutas. Ejecutar suite PHPUnit, revisar route:list, Pint y reproducibilidad con Composer y migraciones en entorno aislado. Consolidar documentación sin asumir tareas no terminadas de otros.
- [ ] P01 RF-06: resumen general de finca, distribución por lote y sección, totales de hectáreas preparadas, sembradas, pendientes de preparación y disponibles. Reutilizar agregaciones de F3.
- [ ] P02 RF-06: cantidad de secciones por etapa y área sembrada por etapa. Reutilizar datos de F4, evitar duplicar secciones dentro de una etapa y documentar interpretación cuando una sección tiene varias etapas.
- [ ] P03 Completar integración de permisos, revisar todos los endpoints que modifican datos, verificar autenticación/autorización y rate limit por usuario o cliente. Corregir fallos de integración con autorización y registro; no reescribir módulos sin necesidad.
- [ ] P04 Ejecutar pruebas integrales de finca → lote → sección → áreas → unidad → etapa → reportes; verificar 401/403/429 y regresión de fases anteriores. Documentar reportes y pruebas propias en Bruno.
- [ ] P05 Consolidar aportes previos: README, diagrama ER, documentación de endpoints, colección, mecanismo de datos y documento técnico. Comprobar instalación limpia y preparar guion de defensa compartido.

Entrega al equipo: versión final reproducible. Aceptación: todos los RF y requisitos no funcionales verificados, entregables completos y revisión del equipo. Los defectos pendientes se asignan a su responsable original, no automáticamente a Pamela.

## 4. Matriz de endpoints explícitos del enunciado

Los IDs de ejemplo `1` se representan como `{id}`. Las rutas adicionales necesarias para cubrir todos los RF se definen y registran durante cada fase.

| Método | Ruta | Responsable | Tarea |
|---|---|---|---|
| POST | /api/fincas | Rafa | R03 |
| GET | /api/fincas | Rafa | R03 |
| GET | /api/fincas/{id}/resumen | Pamela | P01 |
| POST | /api/fincas/{id}/lotes | Alonso | A01 |
| GET | /api/lotes/{id}/secciones | Alonso | A02 |
| POST | /api/secciones | Alonso | A02 |
| PATCH | /api/secciones/{id}/areas | Andrew | D01 |
| GET | /api/secciones/{id}/areas | Andrew | D04 |
| POST | /api/etapas-productivas | Andrew | N01 |
| POST | /api/unidades-productivas | Andrew | N02 |
| PATCH | /api/unidades-productivas/{id}/etapa | Andrew | N03 |
| GET | /api/unidades-productivas/{id}/historial | Andrew | N04 |
| GET | /api/reportes/areas-por-finca | Pamela | P01 |
| GET | /api/reportes/produccion-por-etapa | Pamela | P02 |

### Rutas adicionales previstas para Laravel (propuestas, no implementadas)

| Método | Ruta | Responsable |
|---|---|---|
| POST | /api/login | Rafa |
| POST | /api/logout | Rafa |
| GET | /api/user | Rafa |
| GET, PUT/PATCH, DELETE | /api/fincas/{id} | Rafa |
| GET | /api/fincas/{id}/lotes | Alonso |
| GET | /api/lotes | Alonso |
| GET, PUT/PATCH, DELETE | /api/lotes/{id} | Alonso |
| GET | /api/secciones | Alonso |
| GET, PUT/PATCH, DELETE | /api/secciones/{id} | Alonso |
| GET | /api/secciones?condicion=... | Andrew |
| GET | /api/lotes/{id}/areas | Andrew |
| GET | /api/fincas/{id}/areas | Andrew |
| GET | /api/etapas-productivas | Andrew |
| PUT/PATCH | /api/etapas-productivas/{id} | Andrew |
| GET | /api/secciones/{id}/etapas | Andrew |
| GET | /api/unidades-productivas/{id}/etapa | Andrew |
| GET | /api/etapas-productivas/{id}/secciones | Andrew |

Las rutas de consulta de áreas pueden devolver todas las categorías en una respuesta. Andrew debe definir y documentar las operaciones de etapa actual, asociación y cambio por sección o unidad sin ambigüedad. La persona responsable de F5 debe documentar cómo los reportes cubren cada indicador RF-06. Mantener las rutas explícitas del enunciado de la tabla anterior.

## 5. Decisiones técnicas pendientes

| ID | Decisión | Responsable | Resolución |
|---|---|---|---|
| DEC-01 | Laravel 13 API REST; versiones instaladas, MySQL y confirmación docente | Rafa | Laravel 13.44.1, Sanctum 4.5.0, PHP 8.3.6, Composer 2.7.1; SQLite y MySQL 8.0.46 verificados; uso de Laravel 13 confirmado por el profesor |
| DEC-02 | Contratos de datos, IDs, errores, permisos y límites | Rafa | Definidos en proyecto-pinera/docs/DECISIONES_TECNICAS.md y docs/endpoints/F1.md |
| DEC-03 | Borrado lógico y relaciones jerárquicas | Alonso | Implementado mediante SoftDeletes, claves foráneas, códigos únicos por registro padre, validación de superficies acumuladas y prohibición de eliminar padres con hijos sin eliminar. Los registros inactivos conservan su superficie asignada. Documentado en proyecto-pinera/docs/DECISIONES_TECNICAS.md. |
| DEC-04 | Significado de área disponible frente a sin preparar; precisión y fórmula | Andrew | PENDIENTE |
| DEC-05 | Unidades, fechas, transiciones y consistencia con áreas | Andrew | IMPLEMENTADA y verificada en SQLite mediante N01–N04; concurrencia real MySQL pendiente |
| DEC-06 | Conteo por etapa, filtros y consolidación | Pamela | PENDIENTE |

Laravel 13 es la elección indicada por el equipo. MySQL es el destino acordado y se verificó en una instancia temporal aislada. Roles, límites y convenciones de F1 están registrados en DEC-02. El profesor confirmó el uso de Laravel 13 como API REST.

## 6. Bitácora acumulativa (actualizar después de cada tarea)

| Fecha ISO | Integrante | Tarea | Estado | Archivos/commit | Evidencia de pruebas | Pendientes |
|---|---|---|---|---|---|---|
| — | Equipo | Inicialización del plan | PENDIENTE | ASIGNACIONES_PROYECTO.md | No se ha ejecutado código | Iniciar F1 |
| 2026-11-27 | Rafa / planificación | Actualización del stack a Laravel 13 | PENDIENTE | ASIGNACIONES_PROYECTO.md | Solo actualización documental; sin pruebas de código | Verificar entorno; uso de Laravel confirmado posteriormente |
| 2026-11-27 | Rafa | R01 | EN_PROGRESO | composer.json, composer.lock, .env.example, README.md, database/seeders/*, AGENTS.md y configuración Boost | PHP 8.3.6, Composer 2.7.1, Laravel 13.44.1; instalación existente, migraciones y semillas en SQLite aislado; seed repetido sin duplicados en prueba | En ese momento faltaba verificar MySQL; comprobado posteriormente en entorno aislado |
| 2026-11-27 | Rafa | R02 | COMPLETADO | database/migrations/2026_11_27_194559_complete_f1_schema.php, database/factories/FincaFactory.php, database/seeders/*, docs/diagramas/ER.md, docs/DECISIONES_TECNICAS.md | Migraciones y seed SQLite aislado; prueba de idempotencia; modelo futuro conceptual | Alonso decide relaciones y política jerárquica DEC-03; MySQL sin verificar |
| 2026-11-27 | Rafa | R03 | COMPLETADO | app/Models/Finca.php, app/Http/Controllers/Api/FincaController.php, app/Http/Requests/*FincaRequest.php, app/Http/Resources/FincaResource.php, routes/api.php | Pruebas Feature de creación, listado, consulta, edición, validación, unicidad y borrado lógico; suite final 9 pruebas, 115 aserciones | Lotes asociados corresponden a F2 |
| 2026-11-27 | Rafa | R04 | COMPLETADO | app/Models/User.php, app/Policies/FincaPolicy.php, app/Providers/AppServiceProvider.php, app/Http/Controllers/Api/AuthController.php, app/Http/Requests/LoginRequest.php, routes/api.php | Pruebas de roles, 401 con token inválido/revocado, 403, límites de login y API con 429; suite final 9 pruebas, 115 aserciones | Cada fase debe aplicar Policy y middleware; caché compartida en despliegue distribuido |
| 2026-11-27 | Rafa | R05 | COMPLETADO | tests/Feature/FincaApiTest.php, tests/Feature/AuthApiTest.php, docs/endpoints/F1.md, docs/DECISIONES_TECNICAS.md, bruno/*, README.md | php artisan test: 9 pruebas y 115 aserciones; Pint --test y composer validate correctos; route:list: 8 rutas | En ese momento faltaban ejecutar Bruno y verificar MySQL; ambos comprobados posteriormente |
| 2026-11-27 | Rafa | R01 | COMPLETADO | .env.example, README.md, composer.lock, migraciones y seeders existentes; docs/DECISIONES_TECNICAS.md | MySQL 8.0.46 y pdo_mysql temporales: migrate, seed repetido y suite completa 9 pruebas/115 aserciones; también SQLite | Instalación persistente de MySQL en cada equipo según README; Laravel confirmado por el profesor |
| 2026-11-27 | Rafa | R05 | COMPLETADO | bruno/*.bru, README.md | Bruno CLI 4.4.0 contra MySQL aislado: 8 solicitudes, 8 pruebas de respuesta HTTP aprobadas; token e ID transferidos entre solicitudes | Aceptación de Alonso pendiente; código de muestra debe cambiarse antes de repetir por unicidad |
| 2026-11-27 | Alonso | Recepción F1 | COMPLETADO | Repositorio clonado, configuración local de .env y SQLite | PHP 8.5.0, Composer 2.8.12, Laravel 13.44.1; 9 pruebas aprobadas y 115 aserciones | F1 aceptada |
| 2026-11-27 | Alonso | A01 | COMPLETADO | app/Models/Lote.php, migración de lotes, LoteController.php, LoteResource.php, Form Requests, LoteFactory.php, LoteSeeder.php y routes/api.php | 6 pruebas automatizadas y 11 pruebas manuales en Bruno aprobadas | Ninguno |
| 2026-11-27 | Alonso | A02 | COMPLETADO | app/Models/Seccion.php, migración de secciones, SeccionController.php, SeccionResource.php, Form Requests, SeccionFactory.php, SeccionSeeder.php y routes/api.php | 8 pruebas automatizadas y 13 pruebas manuales en Bruno aprobadas | Distribución de áreas y condición productiva corresponden a F3 |
| 2026-11-27 | Alonso | A03 | COMPLETADO | FincaController.php, LoteController.php, SeccionController.php, IntegridadJerarquicaTest.php y DECISIONES_TECNICAS.md | 5 pruebas automatizadas de integridad jerárquica aprobadas; restricciones de superficies y eliminación lógica verificadas | Ninguno |
| 2026-11-27 | Alonso | A04 | COMPLETADO | LotePolicy.php, SeccionPolicy.php, DatabaseSeeder.php, ER.md, ER_F2.drawio y ER_F2.svg | Pruebas de autenticación, autorización, relaciones y seeders reproducibles en SQLite | Verificación gráfica de diagramas y limpieza de tokens de Bruno |
| 2026-11-27 | Alonso | A05 | COMPLETADO | LoteApiTest.php, SeccionApiTest.php, IntegridadJerarquicaTest.php, docs/endpoints/F2.md, DECISIONES_TECNICAS.md, Documento_tecnico.docx, Documentacion_endpoints.docx, README.md y bruno/* | 28 pruebas automatizadas acumuladas y 24 pruebas manuales de F2 aprobadas según resultados obtenidos en SQLite | Pint, revisión final de seguridad, commit, push y aceptación por Andrew |
| 2026-12-01 | Andrew | Recepción técnica F3 | VERIFICADA, sin aceptación formal adicional del equipo | main en e16c6dd | 44 pruebas y 331 aserciones aprobadas en SQLite; migraciones y seeders locales correctos | Pint detectó formato pendiente en tres archivos de F3 |
| 2026-12-01 | Andrew | Ajuste de formato heredado F3 | COMPLETADO | SeccionController.php, UpdateSeccionAreasRequest.php y SeccionApiTest.php | Pint aplicado solo a los tres archivos; regresión 44 pruebas/331 aserciones, Pint y diff check aprobados | Ajuste exclusivamente de estilo, separado del desarrollo funcional F4 |
| 2026-12-01 | Andrew | N01 | COMPLETADO | catálogo de etapas, migración, modelo, factory, seeder, API, Policy, pruebas, Bruno y documentación Markdown | 9 pruebas/52 aserciones propias; suite acumulada 53 pruebas/383 aserciones en SQLite | N02–N04 y consolidación Word/diagramas gráficos pendientes |
| 2026-12-01 | Andrew | N02 | COMPLETADO | unidades productivas, integridad de superficies e integración F3–F4 | 9 pruebas/51 aserciones propias en SQLite | Concurrencia real MySQL y Bruno manual pendientes |
| 2026-12-01 | Andrew | N03 | COMPLETADO | historial y servicio transaccional de cambio de etapa | 8 pruebas/42 aserciones propias en SQLite | Validación real de bloqueos en MySQL pendiente |
| 2026-12-01 | Andrew | N04 | COMPLETADO | consultas productivas y servicio reutilizable para F5 | 8 pruebas/37 aserciones propias; suite acumulada 78 pruebas/513 aserciones | N05, Word, diagramas gráficos y Bruno manual pendientes |
| 2026-12-01 | Andrew | N05 y auditoría F4 | EN_REVISION | auditoría, reglas de vigencia, seeder demo, Bruno F4, ER_F4, Word y Markdown; cambios aún sin commit | 83 pruebas/559 aserciones; Bruno CLI 23/23; 13 migraciones SQLite; seed F4 repetido; Pint aprobado; HTTP 429 real | Aceptación de F5, MySQL/concurrencia y revisión visual pendientes |



Agregar filas; no eliminar historial. Una tarea solo se marca `[x]` cuando su criterio se verifica. Si una regresión invalida una tarea, desmarcarla y agregar una nueva fila explicando el motivo. Registrar avance como tareas verificadas / 25; no confundirlo con porcentaje real de esfuerzo.

### Plantilla de entrega entre integrantes (copiar por fase)

- Fase / responsable:
- Fecha / rama / commit de entrega:
- Tareas verificadas y endpoints implementados:
- Archivos creados o modificados:
- Cambios de datos y pasos de migración:
- Comandos de instalación, ejecución y pruebas:
- Resultados reales (incluidos fallos o pruebas no ejecutadas):
- Decisiones y contratos que deben conservarse:
- Bloqueos, pendientes y riesgos:
- Próximo integrante y primera tarea:
- Aceptación (persona, fecha, evidencia):

### Entrega F1 a Alonso — 2026-11-27

- Estado: EN_REVISION, sin aceptación ni commit de entrega; todos los archivos están sin seguimiento en el repositorio actual. Revisar y crear el commit de equipo cuando corresponda; no se hizo push.
- Implementado y verificado: R01–R05 en SQLite y MySQL. Endpoints: login, logout, usuario y CRUD de fincas. El código de una finca eliminada permanece reservado.
- Archivos: aplicación y migración incremental en `proyecto-pinera/app`, `database`, `routes`; pruebas en `tests/Feature`; contratos en `docs`, colección `bruno`, `README.md`, `.env.example`, `composer.json` y `composer.lock`. Boost fue instalado según `AGENTS.md`; no se reinicializó la aplicación.
- Datos: migraciones sin modificar las anteriores; `php artisan migrate` y, solo localmente, `php artisan db:seed`. Datos de ejemplo y credenciales locales están documentados en README. No correr `migrate:fresh` sobre datos compartidos.
- Comandos y resultados: `composer install`, configurar `.env` y `php artisan key:generate`, `php artisan migrate`, `php artisan db:seed`, `php artisan route:list --path=api`, `php artisan test`, `./vendor/bin/pint --test`. Migración/seed aislados en SQLite; suite final 9 pruebas/115 aserciones y Pint correctos; Composer validado. MySQL 8.0.46: migraciones y seed ejecutados y suite 9 pruebas/115 aserciones aprobada; Bruno CLI 4.4.0: 8 solicitudes y 8 pruebas aprobadas.
- Conservar contratos DEC-02, rutas y seguridad; integrar lotes/secciones con FK a fincas, Policies explícitas y middleware autenticado/limitado. Antes de implementar borrado jerárquico, resolver DEC-03 y proteger la integridad de hijos. No asumir que las entidades conceptuales ya existen.
- Para ejecutar MySQL de forma habitual cada integrante debe instalar MySQL y `pdo_mysql` y configurar su `.env`; la verificación usó paquetes y servidor temporales, no una instalación persistente. El profesor confirmó el uso de Laravel 13 como API REST. No se modificó `.env` ni datos locales existentes.
- Próximo integrante: Alonso, empezar A01 después de revisar y aceptar la entrega según el acuerdo del equipo. Aceptación: pendiente de Alonso, fecha y evidencia no disponibles.

### Entrega F4 al integrante 5 — 2026-12-01

**Seguimiento de aceptación — 2026-12-02:** el integrante 5 informó que el equipo dio el visto bueno a F4. Se registra como aceptación comunicada por el equipo; los nombres de quienes la otorgaron no fueron proporcionados. La corrección posterior de concurrencia en MySQL y sus resultados están documentados en `proyecto-pinera/docs/AUDITORIA_F4.md`. Las referencias a aceptación pendiente en el traspaso siguiente reflejan su estado histórico. La identidad del integrante 5 y las discrepancias de responsables F3/F5 siguen pendientes de confirmación.

- Estado: EN_REVISION. Rama `fase-4-etapas-productivas` publicada; N01–N05 están comprometidas y el Pull Request #3 hacia `main` permanece abierto como borrador, sin merge. La aceptación formal sigue pendiente.
- Recibe F1–F4: autenticación/roles, fincas, lotes, secciones, áreas, catálogo, unidades e historial. Las 13 rutas F4 y sus contratos están en `docs/endpoints/F4.md` y Word.
- Superficies: una unidad reserva `superficie_sembrada`; la suma no supera `secciones.area_sembrada`. Inactivas conservan reserva e historia. Área sin unidad y unidad sin etapa son conceptos distintos.
- Etapas: cada transición cierra la anterior y conserva historial. Futura es programada; producción actual exige fecha efectiva y jerarquía activa. La unicidad abierta se garantiza en el servicio transaccional.
- Servicio F5: `ConsultaProduccionPorEtapa::resumenPorEtapa(?fincaId, ?loteId)` devuelve unidades, secciones distintas y superficie por etapa; `totalesAsignacion(...)` separa sembrada, asignada, sin unidad, con etapa y sin etapa. No sumar todo el historial ni duplicar secciones dentro de una etapa.
- Entorno: `composer install`, copiar `.env`, generar clave, configurar base aislada, `php artisan migrate`, `php artisan db:seed`; demo F4 opcional con `php artisan db:seed --class=F4DemoSeeder`; ejecutar suite y Pint. PHPUnit usa SQLite en memoria.
- Seguridad: Sanctum y `throttle:api`; administrador/operador escriben y consulta sólo lee. No guardar tokens. Bruno F4 usa logins locales y códigos dinámicos.
- Evidencia: 83 pruebas/559 aserciones y Bruno 23/23. PHP 8.4.27 no tiene `pdo_mysql` y no hay MySQL local; validar migraciones, transacciones y concurrencia en MySQL aislado antes de afirmarlas. El SVG se revisó visualmente; los DOCX superaron validación ZIP/XML, pero su exportación visual automatizada quedó bloqueada.
- F5 conserva P01–P05 y DEC-06. Debe construir RF-06 reutilizando agregaciones; no reimplementar F1–F4 ni alterar el significado de vigencia sin decisión documentada. Auditoría completa: `proyecto-pinera/docs/AUDITORIA_F4.md`.
- Aceptación: pendiente del integrante 5; nombre no confirmado.

#### Recepción exacta para el integrante 5

1. Revisar el Pull Request #3 y registrar la aceptación formal de F4; no marcar F4 como COMPLETADO antes de esa aceptación.
2. Para revisar la rama antes del merge: `git fetch origin` y `git switch --track origin/fase-4-etapas-productivas` (si la rama local ya existe, usar `git switch fase-4-etapas-productivas` y `git pull --ff-only`).
3. Leer este traspaso, `proyecto-pinera/README.md`, `proyecto-pinera/docs/AUDITORIA_F4.md`, `proyecto-pinera/docs/endpoints/F4.md` y `proyecto-pinera/docs/DECISIONES_TECNICAS.md`.
4. Tras la aceptación y el merge autorizado por el equipo: `git switch main`, `git pull --ff-only origin main` y `git switch -c fase-5-reportes`.
5. En `proyecto-pinera`: ejecutar `composer install`, crear/configurar el `.env` local sin publicarlo, `php artisan key:generate`, preparar una base aislada, `php artisan migrate`, `php artisan db:seed`, `php artisan test` y `php vendor/bin/pint --test`.
6. Implementar P01–P05 reutilizando los servicios de F3/F4. Validar MySQL y concurrencia en un entorno aislado antes de presentar esa evidencia; no reutilizar bases compartidas ni tokens de demostración.

## 7. Checklist final de entregables y evaluación

- [ ] Código fuente completo de la API (30 puntos).
- [ ] Script o mecanismo de creación de base de datos (entregable obligatorio, sin puntaje separado en la tabla).
- [ ] Diagrama entidad-relación (10 puntos).
- [ ] Documentación de endpoints (5 puntos).
- [ ] Colección Bruno o equivalente (2.5 puntos).
- [ ] Documento técnico de decisiones y reglas de negocio (2.5 puntos).
- [ ] Defensa: los cinco integrantes conocen el flujo completo, ejecutan una demostración y explican sus módulos (50 puntos).

El enunciado indica que cada estudiante debe entregar los entregables completos. La distribución interna no sustituye esa obligación; confirmar modalidad de entrega grupal con el profesor.

## 8. Prompt de inicio para cualquier IA

> Soy [integrante]. Lee ASIGNACIONES_PROYECTO.md y el enunciado original. Inspecciona el repositorio Laravel 13, composer.json, migraciones, rutas, Policies y pruebas; verifica la última entrega. No reinicialices un proyecto existente. Identifica mi fase y las tareas pendientes. Si no estoy habilitado, no implementes y explica el bloqueo. Si estoy habilitado, propón un plan breve y trabaja solo en mis tareas, respetando contratos anteriores. Ejecuta pruebas, actualiza la documentación y registra evidencia real en este Markdown después de cada tarea. No marques completado lo que no hayas verificado. Al finalizar, prepara el traspaso al siguiente integrante y solicita aceptación.
