# Diagramas arquitectónicos

Sistema **cliente-servidor** organizado **por capas**: los tres entornos son clientes de un mismo servidor PHP, que es el único que habla con MySQL. Cada diagrama está también como imagen PNG en esta carpeta.

Las apps de escritorio y móvil aparecen como clientes de la API, que es la forma prevista de integrarlas.

## 1. Componentes

```mermaid
flowchart TD
    WEB[Sitio web en el navegador]
    ESC[App de escritorio]
    MOV[App móvil]
    subgraph SERVIDOR[Servidor PHP]
        ENT[index.php: entrada única]
        WC[WebControlador]
        VIS[Vistas HTML]
        AC[ApiControlador]
        SA[AutenticacionServicio]
        SM[MedicamentoServicio]
        SV[MovimientoServicio]
        RU[UsuarioRepositorio]
        RM[MedicamentoRepositorio]
        RV[MovimientoRepositorio]
    end
    BD[(MySQL)]
    WEB -->|HTML y sesión| ENT
    ESC -->|JSON y token| ENT
    MOV -->|JSON y token| ENT
    ENT --> WC
    ENT --> AC
    WC --> VIS
    WC --> SA
    WC --> SM
    WC --> SV
    AC --> SA
    AC --> SM
    AC --> SV
    SA --> RU
    SM --> RM
    SM --> SV
    SV --> RM
    SV --> RV
    RU --> BD
    RM --> BD
    RV --> BD
```

## 2. Despliegue

```mermaid
flowchart LR
    subgraph PC[Computador]
        NAV[Navegador]
        EXE[App de escritorio]
        PHP[Servidor PHP, puerto 8000]
        SQL[(MySQL, puerto 3308)]
    end
    subgraph CEL[Celular o emulador]
        APK[App móvil]
    end
    NAV -->|HTTP| PHP
    EXE -->|HTTP y JSON| PHP
    APK -->|HTTP y JSON por la red local| PHP
    PHP -->|PDO| SQL
```

## 3. Secuencia: registrar una salida

```mermaid
sequenceDiagram
    actor U as Usuario
    participant C as Controlador
    participant S as MovimientoServicio
    participant R as Repositorios
    participant B as MySQL
    U->>C: Salida de 3 unidades
    C->>S: registrar(datos, usuario)
    S->>S: Validar los datos
    S->>B: Iniciar transacción
    S->>R: stockParaActualizar(id)
    R->>B: SELECT ... FOR UPDATE
    B-->>S: Stock actual
    alt Hay stock suficiente
        S->>R: Guardar stock y movimiento
        R->>B: UPDATE e INSERT
        S->>B: Confirmar (COMMIT)
        S-->>C: Stock resultante
        C-->>U: Salida registrada
    else Stock insuficiente
        S->>B: Deshacer (ROLLBACK)
        S-->>C: Error 409
        C-->>U: Stock insuficiente
    end
```

## 4. Base de datos

```mermaid
erDiagram
    categorias ||--o{ medicamentos : clasifica
    medicamentos ||--o{ movimientos : tiene
    usuarios ||--o{ movimientos : registra
    usuarios ||--o{ tokens_api : usa
    usuarios {
        int id PK
        varchar usuario
        varchar nombre
        varchar clave_hash
    }
    tokens_api {
        char token_hash PK
        int usuario_id FK
        datetime expira_en
    }
    categorias {
        int id PK
        varchar nombre
    }
    medicamentos {
        int id PK
        varchar nombre
        int categoria_id FK
        varchar lote
        date fecha_vencimiento
        decimal precio
        int stock
        int stock_minimo
        tinyint activo
    }
    movimientos {
        int id PK
        int medicamento_id FK
        int usuario_id FK
        enum tipo
        int cantidad
        int stock_resultante
        varchar motivo
        datetime fecha
    }
```
