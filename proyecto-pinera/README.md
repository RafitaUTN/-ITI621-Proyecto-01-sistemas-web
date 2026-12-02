# ITI-621 API de fincas productoras de piña

**Seguimiento de aceptación:** el integrante 5 informó el 2026-12-02 que el equipo dio el visto bueno a F4. Los nombres de quienes la otorgaron y los responsables contradictorios de F3/F5 siguen por confirmar. Las referencias históricas a la aceptación pendiente describen el estado anterior a ese aviso.

## F5 — Reportes (en revisión)

Los reportes de áreas y producción se describen en [endpoints F5](docs/endpoints/F5.md) y [DEC-06](docs/DECISIONES_TECNICAS.md#dec-06--reportes-f5-para-revisión-del-equipo). Requieren autenticación y no incluyen datos eliminados. La aceptación formal de F4 y la validación MySQL/concurrencia permanecen pendientes.

Guion de defensa: iniciar sesión; mostrar finca, lote y sección; actualizar distribución de áreas; crear unidad y asociar etapa; consultar ambos reportes y explicar que unidades subdividen área ya sembrada, que una sección se cuenta una vez por etapa y que F5 reutiliza F3/F4. Finalizar mostrando errores de autorización y pruebas.

Bitácora de recepción F5, trabajo local en revisión: 87 pruebas y 593 aserciones SQLite aprobadas; tres reportes consultados por HTTP mediante PowerShell con respuesta 200. La aceptación de F4, la confirmación de responsables contradictorios en asignaciones, MySQL/concurrencia y revisión visual de DOCX siguen pendientes. Estas cifras no sustituyen la evidencia Bruno 23/23 que F4 reportó anteriormente.

Actualización Bruno F5: CLI 4.4.0 ejecutada mediante npx contra SQLite local, seis solicitudes y seis pruebas aprobadas, incluyendo login, tres reportes y logout; instrucciones y alcance en `docs/endpoints/F5.md`. La evidencia anterior de F4 sigue siendo independiente. Siguen pendientes la cobertura integral F5, MySQL/concurrencia y revisión visual de DOCX.

Actualización de regresión F5: 93 pruebas y 708 aserciones aprobadas en SQLite en memoria; Pint aprobado. Incluye 403 para rol sin permiso, 429 tras 60 respuestas 200, estados inactivos y eliminados, jerarquías vacías y límites de vigencia. El reporte de áreas pasó de 16 a 3 consultas en un escenario de tres fincas, seis lotes y seis secciones. Bruno 6/6 corresponde a la ejecución anterior a esta optimización; no se volvió a ejecutar en esta verificación.

Cierre en revisión: instalación independiente con `composer install`, `.env` y archivo SQLite exclusivos, `key:generate`, 13 migraciones, `db:seed` y `db:seed --class=F4DemoSeeder`; API en puerto 8136, suite 94 pruebas/723 aserciones y Bruno F5 6/6 posteriores a la optimización. El entorno Bruno temporal se eliminó tras logout. MySQL y concurrencia continúan bloqueados por ausencia de servidor; aceptación F4 y responsables F3/F5 requieren confirmación del equipo.

Para la defensa: iniciar sesión con una cuenta local; crear finca (20 ha), lote (15 ha) y sección (10 ha); actualizar áreas a 2 ha sin preparar, 1 preparada y 6 sembradas; crear una unidad de 4 ha y asociarla a siembra; consultar los tres reportes. Se esperan 1 ha disponible en la sección, 4 ha asignadas, 2 ha sembradas sin asignar y una sección con 4 ha en la etapa. Cerrar sesión y explicar Sanctum, Policies y límite. Los permisos 403 y 429 están cubiertos por las pruebas Feature; no mostrar tokens ni claves. Distinguir las etapas vigentes de las programadas y la reserva de unidades inactivas.

Este recorrido se ensayó por HTTP en la copia y SQLite aisladas del puerto 8136: login 200; creación finca, lote, sección y unidad 201; actualización de áreas y etapa 200; los tres reportes 200 con los valores anteriores; logout 204. No se utilizó la base activa del puerto 8126.

Fases F1–F4 implementadas: autenticación, fincas, lotes, secciones, áreas, etapas, unidades productivas e historial. F4 está **EN_REVISION**, pendiente de aceptación formal. Ver [auditoría F4](docs/AUDITORIA_F4.md), [endpoints Word](docs/endpoints/Documentacion_endpoints.docx), [documento técnico](Documento_tecnico.docx) y [ER F4 editable](docs/diagramas/ER_F4.drawio) ([SVG](docs/diagramas/ER_F4.svg)).

## Instalación

Requisitos: PHP >= 8.3 con extensiones requeridas por Composer y `pdo_mysql`, Composer 2 y MySQL. Crear una base vacía y un usuario con permisos; copiar `.env.example` a `.env` y configurar las credenciales locales. No compartir `.env`. Sin frontend no se requiere npm.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve
```

El seeder solo crea datos de demostración en `local` o `testing`, sin sobrescribir usuarios existentes: `administrador@example.test`, `operador@example.test` y `consulta@example.test`, contraseña local de demostración `password`. No usar estas credenciales fuera de un entorno local. `FIN-001` es una finca de muestra. En producción crear usuarios mediante un procedimiento administrativo seguro; no hay endpoint público de registro ni asignación de roles.

```bash
php artisan route:list --path=api
php artisan test
./vendor/bin/pint --test
```

Por defecto las pruebas usan SQLite en memoria y caché en memoria configuradas en `phpunit.xml`; necesitan `pdo_sqlite`. Las variables DB del entorno pueden sobrescribir esa configuración: confirme que apuntan a una base de prueba aislada antes de ejecutarlas, nunca a datos reales. SQLite también sirve para una instalación local de prueba, definiendo `DB_CONNECTION=sqlite` y `DB_DATABASE` como ruta absoluta de un archivo vacío. MySQL 8.0.46 fue verificado en una instancia temporal aislada, con migraciones, datos iniciales y pruebas. Para ejecutarlo normalmente, instalar y configurar MySQL y `pdo_mysql` en cada equipo. No ejecutar `migrate:fresh` sobre una base ajena. Revisión de Laravel 13.44.1, Sanctum 4.5.0, PHP 8.3.6 y Composer 2.7.1; las versiones exactas de paquetes están en `composer.lock`.

Importar `bruno/` en Bruno, seleccionar el entorno local y ejecutar las solicitudes en orden: Login guarda el token y Crear finca guarda el ID para las siguientes solicitudes. El código de ejemplo debe ser único; tras borrar una finca, elegir otro código antes de repetir. Los ejemplos contienen datos ficticios.

## Actualización de los entregables

Cada integrante debe actualizar `docs/endpoints/Documentacion_endpoints.docx` y `Documento_tecnico.docx` con las rutas, decisiones y reglas que haya implementado y probado. Los archivos Markdown de `docs/` conservan el detalle de F1 como referencia; los documentos Word son los entregables acumulativos.

El diagrama `docs/diagramas/ER_F1.drawio` se abre y edita en diagrams.net o mediante su XML. El azul identifica entidades de F1 y el gris punteado representa diseños futuros. Tras editar las entidades o relaciones, ejecutar `python3 docs/diagramas/render_diagrama.py` para actualizar `docs/diagramas/ER_F1.svg`, visible en un navegador. El generador cubre cajas de texto y relaciones simples con los estilos existentes; si se agregan formas o estilos diferentes, revisar y ajustar el generador o exportar el SVG desde diagrams.net. Actualizar el código Mermaid en `docs/diagramas/ER.md` cuando cambie el modelo, para mantenerlo coherente.

## Fase F2 — Administración de lotes y secciones

Responsable: Integrante 2 — Alonso Morales.

Estado: Implementación y pruebas completadas.

### Funcionalidades implementadas

- CRUD de lotes.
- CRUD de secciones.
- Consulta de lotes asociados a una finca.
- Consulta de secciones asociadas a un lote.
- Validación de superficies acumuladas.
- Restricciones de integridad jerárquica.
- Eliminación lógica mediante SoftDeletes.
- Validaciones mediante Form Requests.
- Respuestas mediante API Resources.
- Autorización mediante Policies.
- Factories y seeders de lotes y secciones.

### Resultados de pruebas

| Componente | Pruebas aprobadas |
|---|---:|
| Fase F1 | 9 |
| Lotes | 6 |
| Secciones | 8 |
| Integridad jerárquica | 5 |
| Total automatizadas | 28 |
| Bruno - Lotes | 11 |
| Bruno - Secciones | 13 |
| Total manuales F2 | 24 |

### Configuración local alternativa con SQLite

La configuración original de MySQL se conserva
en el archivo .env.example.

Para utilizar SQLite localmente:

1. Ejecutar composer install.
2. Crear el archivo .env a partir de .env.example.
3. Ejecutar php artisan key:generate.
4. Crear el archivo database/database.sqlite.
5. Configurar en .env:

   DB_CONNECTION=sqlite
   DB_DATABASE=database/database.sqlite

   Eliminar las demás variables DB_* de MySQL.

6. Ejecutar php artisan config:clear.
7. Ejecutar php artisan migrate.
8. Ejecutar php artisan db:seed.
9. Ejecutar php artisan test.
10. Ejecutar php artisan serve.

Las pruebas de F2 se realizaron utilizando SQLite.

### Documentación actualizada

- docs/diagramas/ER.md
- docs/diagramas/ER_F2.drawio
- docs/diagramas/ER_F2.svg
- docs/DECISIONES_TECNICAS.md
- docs/endpoints/F2.md
- docs/endpoints/Documentacion_endpoints.docx
- Documento_tecnico.docx

### Colección Bruno

Se incorporaron las siguientes carpetas:

- F2 - Lotes.
- F2 - Secciones.

Se conserva la colección original de la fase F1.

### Continuidad — Fase F3

El integrante 3 recibe la estructura de fincas,
lotes y secciones implementada y probada.

La siguiente fase deberá desarrollar:

- Distribución de áreas de las secciones.
- Área sin preparar.
- Área preparada.
- Área sembrada.
- Área disponible.
- Consultas por condición productiva.
- Validaciones correspondientes a la gestión de áreas.

## Fase F3 — Gestión de áreas y condiciones productivas

Responsable: Integrante 3 — Pamela.

Requerimientos funcionales: RF-03 y RF-04.

Estado: implementación completada y cierre documental
en proceso.

### Funcionalidades implementadas

- Consulta de áreas por sección.
- Actualización de superficies productivas.
- Cálculo dinámico del área disponible.
- Resumen de superficies por lote y finca.
- Filtros por condición productiva.
- Validación de superficies clasificadas.
- Integridad jerárquica.
- Seguridad mediante roles.
- Transacciones y bloqueos.
- Conservación de filtros en la paginación.

### Endpoints incorporados

| Método | Endpoint |
|---|---|
| GET | /api/secciones/{seccion}/areas |
| PATCH | /api/secciones/{seccion}/areas |
| GET | /api/lotes/{lote}/areas |
| GET | /api/fincas/{finca}/areas |
| GET | /api/secciones?condicion=sembrada |
| GET | /api/secciones?condicion=preparada |
| GET | /api/secciones?condicion=sin_preparar |
| GET | /api/secciones?condicion=disponible |

### Resultados de pruebas

| Componente | Pruebas aprobadas |
|---|---:|
| Fase F1 | 9 |
| Fase F2 | 19 |
| Fase F3 | 16 |
| Total automatizadas | 44 |
| Solicitudes Bruno revisadas | 12 |

Resultado final: 44 pruebas aprobadas y 331 aserciones.

Las pruebas de F3 se realizaron utilizando SQLite.

### Colección Bruno

Carpeta incorporada:

bruno/F3 - Gestion de areas

Se debe iniciar sesión y configurar los tokens
de administrador y consulta en el entorno local.

No publicar tokens ni archivos privados.

### Documentación F3

- [Endpoints F3](docs/endpoints/F3.md)
- [Decisiones técnicas](docs/DECISIONES_TECNICAS.md)
- [Modelo entidad-relación](docs/diagramas/ER.md)
- [Diagrama editable](docs/diagramas/ER_F3.drawio)
- [Diagrama SVG](docs/diagramas/ER_F3.svg)

### Continuidad — Fase F4

La siguiente fase deberá implementar:

- Unidades productivas.
- Etapas productivas.
- Historial de etapas.
- Validaciones de superficies sembradas.
- Integración con las funcionalidades de F3.

## Fase F4 — N01: catálogo de etapas productivas

Responsable actual: Andrew Mena. N01–N05 se encuentran implementadas y
verificadas en SQLite. F4 permanece EN_REVISION hasta la aceptación del
integrante 5 y la validación adicional documentada para MySQL.

Rutas disponibles bajo Sanctum y `throttle:api`:

| Método | Endpoint |
|---|---|
| GET | /api/etapas-productivas |
| POST | /api/etapas-productivas |
| GET | /api/etapas-productivas/{etapaProductiva} |
| PUT/PATCH | /api/etapas-productivas/{etapaProductiva} |

El catálogo incluye las nueve etapas de referencia mediante un seeder
idempotente. El campo `orden` solo determina la presentación y no obliga
una secuencia de transición. Administrador y operador pueden registrar y
actualizar; consulta solo puede leer. No existe endpoint de eliminación.

La suite acumulada después de N01 contiene 53 pruebas y 383 aserciones.
Importar `bruno/F4 - Etapas productivas` para las solicitudes manuales.

### N02–N04: unidades, historial y consultas

Cada unidad productiva pertenece a una sección y reserva una superficie
sembrada. La suma de unidades no puede superar `area_sembrada`; las
unidades inactivas continúan reservando superficie. No hay eliminación
de unidades ni historial.

El endpoint de cambio de etapa sirve para la asociación inicial y las
transiciones posteriores. Cierra el registro vigente y crea el nuevo en
una transacción. No impone el orden del catálogo y admite transiciones
el mismo día.

Rutas incorporadas:

- `GET|POST /api/unidades-productivas`
- `GET /api/unidades-productivas/{unidadProductiva}`
- `GET /api/secciones/{seccion}/unidades-productivas`
- `PATCH /api/unidades-productivas/{unidadProductiva}/etapa`
- `GET /api/unidades-productivas/{unidadProductiva}/etapa`
- `GET /api/unidades-productivas/{unidadProductiva}/historial`
- `GET /api/secciones/{seccion}/etapas`
- `GET /api/etapas-productivas/{etapaProductiva}/secciones`

La verificación final elevó la suite a 83 pruebas y 559 aserciones en SQLite.
Distingue etapa actual de programación futura y excluye de producción
vigente las unidades o jerarquías inactivas sin liberar superficie ni
borrar historial.

### N05: demostración, ejecución y traspaso

```bash
php artisan db:seed --class=F4DemoSeeder
```

El seeder sólo actúa en `local`/`testing`, es idempotente y crea un
escenario aislado con cuatro unidades, etapas distintas y compartidas,
una unidad sin etapa, historial múltiple y área sin asignar. No forma
parte del seeder general.

Bruno CLI 4.4.0 aprobó 23/23 solicitudes contra SQLite aislado y una
ráfaga HTTP separada confirmó 429. Versiones locales: PHP 8.4.27,
Laravel 13.44.1 y Composer 2.11.2. No hay `pdo_mysql` ni servidor MySQL
en 3306, por lo que MySQL y concurrencia real siguen pendientes. La
[auditoría F4](docs/AUDITORIA_F4.md) contiene matriz y continuidad F5.
