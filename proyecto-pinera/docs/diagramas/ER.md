
# Modelo entidad-relación — Fases F1 y F2

Las entidades USER, PERSONAL_ACCESS_TOKEN, FINCA, LOTE
y SECCION se encuentran implementadas.

Las entidades UNIDAD_PRODUCTIVA, ETAPA_PRODUCTIVA e
HISTORIAL_ETAPA corresponden al diseño conceptual
de las siguientes fases.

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
        string estado
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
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

## Consideraciones para las siguientes fases

La asociación polimórfica de tokens de Sanctum permite
otros tipos de titular; actualmente solo se utiliza User.

La distribución de áreas y las consultas por condición
productiva serán implementadas en F3.

Las unidades productivas, etapas e historial serán
implementadas en F4.

Los reportes consolidados y la integración final serán
implementados en F5.
