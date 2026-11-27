# Modelo inicial y diseño conceptual

Solo USER, PERSONAL_ACCESS_TOKEN y FINCA existen en F1. Las demás entidades y relaciones son propuestas para las fases futuras; sus responsables deberán precisar claves, campos y restricciones.

```mermaid
erDiagram
    USER ||--o{ PERSONAL_ACCESS_TOKEN : posee
    FINCA ||--o{ LOTE : contiene
    LOTE ||--o{ SECCION : contiene
    SECCION ||--o{ UNIDAD_PRODUCTIVA : subdivide
    UNIDAD_PRODUCTIVA ||--o{ HISTORIAL_ETAPA : registra
    ETAPA_PRODUCTIVA ||--o{ HISTORIAL_ETAPA : clasifica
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
    USER {
        bigint id PK
        string name
        string email UK
        string password
        string rol
    }
```

La asociación polimórfica de tokens de Sanctum permite otros tipos de titular; en F1 solo se usa User. La distribución de áreas y las reglas de independencia y transición quedan por definir en F3 y F4.
