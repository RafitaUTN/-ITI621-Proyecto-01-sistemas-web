# Modelo entidad-relación — Fases F1, F2, F3 y F4

Las entidades USER, PERSONAL_ACCESS_TOKEN, FINCA, LOTE
y SECCION se encuentran implementadas.

En F3 se amplía la entidad SECCION para incorporar
la distribución de áreas y las consultas por condición
productiva, correspondientes a RF-03 y RF-04.

ETAPA_PRODUCTIVA, UNIDAD_PRODUCTIVA e HISTORIAL_ETAPA se encuentran
implementadas en F4.

```mermaid
erDiagram
    USER ||--o{ PERSONAL_ACCESS_TOKEN : posee
    FINCA ||--o{ LOTE : contiene
    LOTE ||--o{ SECCION : contiene
    SECCION ||--o{ UNIDAD_PRODUCTIVA : subdivide
    UNIDAD_PRODUCTIVA ||--o{ HISTORIAL_ETAPA : registra
    ETAPA_PRODUCTIVA ||--o{ HISTORIAL_ETAPA : clasifica

    USER {
        bigint id PK
        string name
        string email UK
        string password
        string rol
    }

    PERSONAL_ACCESS_TOKEN {
        bigint id PK
        string tokenable_type
        bigint tokenable_id
        text name
        string token UK
        text abilities
        timestamp last_used_at
        timestamp expires_at
        timestamp created_at
        timestamp updated_at
    }

    FINCA {
        bigint id PK
        string nombre
        string codigo UK
        string ubicacion
        decimal area_total
        string estado
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    LOTE {
        bigint id PK
        bigint finca_id FK
        string codigo
        string nombre
        decimal area_total
        string estado
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    SECCION {
        bigint id PK
        bigint lote_id FK
        string codigo
        string nombre
        decimal area_total
        decimal area_sin_preparar
        decimal area_preparada
        decimal area_sembrada
        string estado
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    ETAPA_PRODUCTIVA {
        bigint id PK
        string codigo UK
        string nombre
        text descripcion
        smallint orden UK "UNSIGNED; máximo 65535"
        string estado
        timestamp created_at
        timestamp updated_at
    }

    UNIDAD_PRODUCTIVA {
        bigint id PK
        bigint seccion_id FK
        string codigo
        string nombre
        decimal superficie_sembrada
        date fecha_siembra
        string estado
        timestamp created_at
        timestamp updated_at
    }

    HISTORIAL_ETAPA {
        bigint id PK
        bigint unidad_productiva_id FK
        bigint etapa_productiva_id FK
        date fecha_inicio
        date fecha_fin
        text observaciones
        string estado
        timestamp created_at
        timestamp updated_at
    }
```

## Restricciones implementadas en F2

- Cada lote pertenece a una finca existente.
- Cada sección pertenece a un lote existente.
- El código del lote es único dentro de su finca.
- El código de sección es único dentro de su lote.
- Las superficies se expresan en hectáreas con cuatro decimales.
- La suma de las áreas de los lotes no puede superar el área
  total de la finca.
- La suma de las áreas de las secciones no puede superar
  el área total del lote.
- Se utiliza eliminación lógica mediante SoftDeletes.
- No se permite eliminar registros padres con hijos
  que no hayan sido eliminados lógicamente.
- No se permite reducir superficies por debajo del área
  ocupada por los registros hijos.
- Los registros inactivos conservan su superficie asignada.
- No se permite trasladar una sección a otro lote.
- No se permite registrar ni actualizar registros hijos
  cuando sus respectivos padres están inactivos.

## Ampliaciones implementadas en F3

### Distribución de áreas (RF-04)

Se incorporan tres atributos a la tabla secciones:

| Campo | Tipo | Valor inicial |
|---|---|---|
| area_sin_preparar | DECIMAL(12,4) | 0.0000 |
| area_preparada | DECIMAL(12,4) | 0.0000 |
| area_sembrada | DECIMAL(12,4) | 0.0000 |

No se crean nuevas tablas ni relaciones para esta fase.

El atributo area_disponible es calculado dinámicamente
y no se almacena como una columna independiente.

### Cálculo del área disponible

area_disponible = area_total - area_sin_preparar
                  - area_preparada - area_sembrada

El área sin preparar representa superficie clasificada
como pendiente de preparación. El área disponible
representa superficie todavía no incorporada a las
categorías productivas.

Las categorías se consideran mutuamente excluyentes
para evitar duplicaciones de superficies.

### Restricciones implementadas en F3

- Las superficies clasificadas no pueden ser negativas.
- Se permite un máximo de cuatro decimales.
- La suma de las superficies clasificadas no puede superar
  el área total de la sección.
- No se puede reducir el área total de una sección por
  debajo de su superficie clasificada.
- La finca, el lote y la sección deben estar activos
  para actualizar la distribución de áreas.
- Los registros eliminados lógicamente no se incluyen
  en las consultas ni en los resúmenes de áreas.
- Las actualizaciones utilizan transacciones y bloqueos
  para proteger la integridad de los datos.
- Los roles administrador y operador pueden actualizar
  la distribución de áreas.
- El rol consulta únicamente puede consultar información.

### Consultas por condición productiva (RF-03)

Las secciones pueden filtrarse por las siguientes condiciones:

- sin_preparar
- preparada
- sembrada
- disponible

Una sección pertenece al resultado de un filtro cuando
su superficie correspondiente es mayor que cero.

Una misma sección puede aparecer en diferentes consultas
si contiene superficies de distintas condiciones.

Los resultados se presentan mediante paginación de 15
registros y conservan el filtro aplicado en sus enlaces.

### Resúmenes de superficies

Se implementan resúmenes por lote y finca, incluyendo:

- Área total.
- Área total de las secciones.
- Área sin preparar.
- Área preparada.
- Área sembrada.
- Área disponible dentro de las secciones.
- Área sin asignar a secciones.
- Cantidad de secciones.
- Unidad de medida: hectáreas.

El área sin asignar a secciones se obtiene restando
la suma de las superficies de las secciones al área
total del lote o de la finca correspondiente.

## Consideraciones para las siguientes fases

La asociación polimórfica de tokens de Sanctum permite
otros tipos de titular; actualmente solo se utiliza User.

La distribución de áreas y las consultas por condición
productiva se encuentran implementadas en F3.

Las unidades productivas, etapas e historial se
implementaron en F4.

F4 deberá considerar la distribución de áreas de F3
para mantener la coherencia entre las superficies
sembradas y las unidades productivas.

Los reportes consolidados y la integración final serán
implementados en F5.

## Ampliación implementada en F4 — N01

El catálogo `etapas_productivas` contiene código y orden únicos, nombre,
descripción opcional, estado y marcas de tiempo. `orden` controla la
presentación del catálogo y no define transiciones obligatorias. No se
implementó eliminación. Las relaciones con unidades e historial se
implementaron posteriormente en N02 y N03.

## Ampliaciones implementadas en F4 — N02, N03 y N04

- Una sección contiene varias unidades productivas y cada unidad
  representa superficie efectivamente sembrada.
- `seccion_id + codigo` es único y las superficies usan `DECIMAL(12,4)`.
- Las claves foráneas hacia sección, unidad y etapa restringen el
  borrado para conservar el historial.
- El historial conserva registros finalizados y uno vigente por unidad
  mediante el flujo transaccional de la API.
- Las consultas de sección incluyen todas sus unidades y distinguen las
  que todavía no tienen etapa.
- Las consultas por etapa deduplican secciones y muestran las unidades
  vigentes correspondientes.

El diagrama definitivo es `ER_F4.drawio`, con vista `ER_F4.svg` generada
por `render_diagrama_f4.py`. Incluye PK, FK, únicos, decimales, borrado
lógico e índices relevantes; los diagramas F1–F3 se conservan.
