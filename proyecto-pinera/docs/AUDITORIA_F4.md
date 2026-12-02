# Auditoría técnica y matriz de cumplimiento F4

**Seguimiento del equipo, 2026-12-02:** el integrante 5 comunicó el visto bueno del equipo a F4; no se proporcionaron los nombres de quienes lo otorgaron. Las referencias posteriores a aceptación pendiente conservan el estado histórico de la auditoría. La corrección de concurrencia MySQL se documenta al final de este archivo.

Fecha de verificación: 2026-12-01. Rama: `fase-4-etapas-productivas`. Estado: **EN_REVISION**; la aceptación formal del siguiente integrante está pendiente.

## Matriz RF-05, tareas y evidencia

| Requisito | Ruta principal | Tarea / DEC-05 | Implementación responsable | Prueba y evidencia | Estado / limitación |
|---|---|---|---|---|---|
| Registrar etapas | `POST /api/etapas-productivas` | N01; catálogo administrable | Controller, Store Request, Policy, Resource | `EtapaProductivaApiTest`; Bruno 02, 05 y 06 | Verificado en SQLite; código y orden únicos |
| Consultar catálogo | `GET /api/etapas-productivas` y `GET /{id}` | N01; orden sólo presenta | Modelo, controlador y Resource | `EtapaProductivaApiTest`; Bruno 01 y 03 | Verificado; paginación de 15 |
| Actualizar etapas | `PUT/PATCH /api/etapas-productivas/{id}` | N01; sin borrado | Update Request y controlador | `EtapaProductivaApiTest`; Bruno 04 | Verificado; actualización parcial acumulativa |
| Asociar etapas a superficie | `PATCH /api/unidades-productivas/{id}/etapa` | N02–N03; unidad independiente | `RegistrarUnidadProductiva`, `CambiarEtapaProductiva` | pruebas de unidad/historial; Bruno 07–10 | Verificado; sección sin área se rechaza |
| Cambiar etapa | misma ruta PATCH | N03; sin orden agrícola impuesto | servicio transaccional y bloqueo jerárquico | transiciones, mismo día, inactiva y rollback; Bruno 12/18 | Verificado en SQLite; concurrencia MySQL pendiente |
| Consultar etapa actual | `GET /api/unidades-productivas/{id}/etapa` | N04–N05; actual ≠ futura | `historialVigente`/`historialProgramado` | prueba de fecha futura; Bruno 11 | Verificado; expone motivo, actual y programada |
| Consultar historial | `GET /api/unidades-productivas/{id}/historial` | N03–N04 | relación y Resource | historial múltiple/finalizado; Bruno 13 | Verificado; inactividad no lo elimina |
| Secciones por etapa | `GET /api/etapas-productivas/{id}/secciones` | N04; deduplicar | Controller y Resource | dos unidades y exclusión finalizada; Bruno 15 | Sólo producción actual activa |
| Unidades independientes | `POST/GET /api/unidades-productivas` | N02; superficie sin duplicar | tabla, modelo, Request, servicio y Resource | acumulación, independencia, código por sección | Verificado; no hay update/delete deliberadamente |
| Etapas por sección | `GET /api/secciones/{id}/etapas` | N04 | Controller y Resource | etapas distintas/sin etapa; Bruno 14 | Separa área sin unidad y unidad sin etapa |

## Reglas auditadas

- Las áreas usan `DECIMAL(12,4)`, máximo `99999999.9999`, y comparaciones escaladas por 10 000.
- Toda unidad reserva superficie. Reducir `area_sembrada` bajo la suma o eliminar una sección con unidades devuelve 422 sin cambios parciales.
- Producción vigente requiere unidad, sección, lote y finca activos y el intervalo `fecha_inicio <= hoy < fecha_fin` (o fin nulo). Una transición futura conserva la etapa anterior hasta la fecha efectiva; varias transiciones forman una cola ordenada y no participan anticipadamente en agregados.
- Historial y reserva se conservan ante inactividad. La historia no se confunde con producción actual.
- Orden de bloqueo: finca → lote → sección → unidad → historiales/etapa. SQLite verifica rollback, no contención real de `FOR UPDATE`.
- Una etapa abierta se garantiza transaccionalmente bajo bloqueo. No se añadió índice parcial por falta de equivalencia sencilla SQLite/MySQL; escrituras directas fuera del servicio son una limitación.
- `ConsultaProduccionPorEtapa` comparte criterio con los endpoints, cuenta secciones distintas, suma cada unidad una vez y filtra opcionalmente por finca/lote.
- Sanctum, Policies y `throttle:api` protegen las 37 rutas acumuladas. Administrador/operador escriben F4; consulta sólo lee.

## Datos reproducibles

```bash
php artisan db:seed --class=F4DemoSeeder
```

Sólo actúa en `local`/`testing`. Es idempotente y crea códigos `*-F4-DEMO`: 10.0000 ha sembradas, cuatro unidades por 6.5000 ha, 3.5000 ha sin unidad, dos unidades en una etapa, una en otra, una sin etapa y una con historial múltiple. No forma parte del seeder general ni modifica datos heredados.

## Evidencia ejecutada

| Verificación | Resultado real |
|---|---|
| PHPUnit / SQLite memoria | 83 pruebas, 559 aserciones, aprobadas |
| Migraciones SQLite aislado | 13 desde cero |
| Seeder F4 | dos ejecuciones sin duplicados |
| Bruno CLI 4.4.0 | 23 solicitudes, 23 pruebas aprobadas |
| HTTP 429 separado | 65 solicitudes: 57×200 y 8×429; primera 429 en posición 58 |
| Pint | aprobado |
| Composer | validate/platform aprobados; instalación real aislada de 117 paquetes y scripts correcta; audit locked sin vulnerabilidades conocidas |
| Diagrama | Draw.io y SVG XML válidos; SVG revisado visualmente en navegador |
| DOCX | ZIP y XML válidos; Word abrió los documentos durante su reconstrucción, pero la exportación visual automatizada quedó bloqueada |

Bruno se ejecutó directamente desde el repositorio contra `127.0.0.1:8124` y SQLite exclusivo. Se retiró únicamente el BOM UTF-8 de 23 archivos históricos F2/entorno que impedía a CLI 4.4.0 interpretar la colección; su contenido restante se conservó byte por byte. Los archivos F4 están en UTF-8 sin BOM. No se usó la interfaz gráfica y `Local.bru` quedó sin tokens.

## MySQL, concurrencia y pendientes

PHP 8.4.27 carga `mysqlnd`, pero PDO sólo ofrece `pgsql` y `sqlite`; falta `pdo_mysql`. No hay servidor en `127.0.0.1:3306` ni servicio MySQL/MariaDB detectado. F4 **no fue verificada en MySQL**.

Para cerrarlo en un equipo autorizado: habilitar `pdo_mysql` en PHP de prueba, levantar MySQL aislado, crear una base exclusiva, configurar `DB_*`, ejecutar migraciones, seeders y suite, y usar dos conexiones para concurrencia de unidades/transiciones. Verificar DECIMAL, FK RESTRICT, únicos y rollback. No usar bases compartidas ni cambiar configuración global sin autorización.

## Continuidad para F5

F5 recibe F1–F4, autenticación, tablas y `ConsultaProduccionPorEtapa`:

- `resumenPorEtapa(?int $fincaId = null, ?int $loteId = null)` devuelve etapa, unidades, secciones distintas y superficie vigente.
- `totalesAsignacion(...)` devuelve área sembrada, asignada, sin unidad, con etapa actual y sin etapa actual.
- No sumar historial completo. Filtrar registro abierto, fecha efectiva y jerarquía activa. Una sección puede aparecer en varias etapas, pero una vez dentro de cada etapa.
- Inactivas conservan reserva/historia y se excluyen de producción; futuras son programadas.
- P01–P05 y DEC-06 pertenecen a F5. No reimplementar unidades, historial, seguridad ni agregaciones F3/F4.

F4 está preparada para revisión y traspaso en SQLite. No está formalmente completada hasta la aceptación siguiente. Persisten validación MySQL/concurrencia y revisión visual de los DOCX.

## Corrección de concurrencia MySQL — revisión posterior

En MySQL 8.0.46 con `REPEATABLE-READ`, dos creaciones concurrentes de 6 ha para una sección de 10 ha devolvieron 201 y reservaron 12 ha. Las lecturas ordinarias iniciales de jerarquía fijaban una instantánea; el `SUM` posterior al bloqueo seguía leyendo esa instantánea. Dos conexiones independientes reprodujeron el mecanismo: suma ordinaria 0.0000 frente a lectura actual bloqueante 6.0000 tras un commit externo.

`RegistrarUnidadProductiva` ahora lee las superficies con `lockForUpdate` después de bloquear finca, lote y sección; la lectura es actual y conserva el contrato 422. Se probó con dos procesos HTTP y una tercera conexión que retuvo el bloqueo de finca: `performance_schema.data_lock_waits` confirmó dos transacciones distintas esperando. Tras liberar, creación 201/422, una unidad y 6.0000 de 10.0000 ha; cambios simultáneos a la misma etapa 200/422, dos intervalos contiguos y uno abierto. No se afirma que todas las combinaciones concurrentes hayan sido verificadas.

La regresión reproducible está en `tests/Concurrency/mysql-f4.cjs` y `mysql-f4-db.php`. Ejecutar **solo en una copia de aplicación y un contenedor MySQL exclusivos**, con una base vacía de revisión llamada `iti621_api_review`, migraciones y seeders ya aplicados. El script crea datos y no los borra. Requiere Node, PHP con pdo_mysql, Docker y MySQL con `performance_schema.data_lock_waits` accesible a root dentro del contenedor. La contraseña de root del contenedor debe estar en su variable de entorno `MYSQL_ROOT_PASSWORD`.

1. En la copia aislada, configurar `.env` con la base exclusiva y copiar `tests/Concurrency/mysql-probe.php` como `public/review-connection-7429.php`. Nunca desplegar ese archivo en producción.
2. Desde `public/` de esa copia, iniciar dos procesos independientes: `php -S 127.0.0.1:8142 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php` y lo mismo en 8143. La copia debe contener la corrección vigente. El script comprueba ambos procesos antes de escribir y aborta si no usan la base MySQL requerida.
3. En la terminal del script establecer `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE=iti621_api_review`, `DB_USERNAME`, `DB_PASSWORD`, `REVIEW_PHP` (ruta al ejecutable PHP), `REVIEW_MYSQL_CONTAINER` y `REVIEW_LOGIN_PASSWORD` (contraseña local de demostración). No guardar ni imprimir contraseñas; `REVIEW_MYSQL_CONTAINER` selecciona el contenedor exclusivo. Ejecutar `node tests/Concurrency/mysql-f4.cjs` desde la aplicación.
4. Verificar 201/422, 200/422, superficie final y ausencia de superposición. Cerrar los procesos y retirar el probe de la copia. No usar `artisan serve` con recarga y variables `DB_*` externas sin comprobar el motor efectivo: ese modo puede filtrarlas.

Regresión final: SQLite 94 pruebas/723 aserciones; MySQL 95/725 en base exclusiva distinta, incluyendo una prueba temporal adicional que verificó driver y base desde PHPUnit; Pint aprobado. Aceptación formal F4 pendiente del equipo.
