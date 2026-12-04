# 🛒 Sistema de Gestión de Inventario y Ventas — Tienda "Natalia"

Sistema de control de inventario y registro de ventas enfocado en comercios minoristas de venta directa al contado. El proyecto resuelve la necesidad de trazabilidad de productos entre exhibición y depósito, gestión de clientes sin fines de facturación tributaria y automatización de alertas de reabastecimiento.

---

## 📄 Vista General del Proyecto

* **Módulo Principal (Core):** Gestión de ventas diarias al contado (Efectivo y QR), registro de clientes para historial de compras e integración de detalles de venta con precios congelados al momento de la venta.
* **Módulo Secundario:** Gestión de inventario multinivel (diferenciando `STOCK_ESTANTE` y `STOCK_ALMACEN`) y alertas de stock mínimo para compras mayoristas.
* **Materia:** INF312 — Base de Datos I.

### Contenido de la carpeta

| Archivo | Descripción |
|---|---|
| `README.md` | Resumen del proyecto, modelo de datos y reglas de negocio (este archivo). |
| `base_de_datos1.md` | Documentación conceptual: narración del cliente, suposiciones, entidades y DER. |
| `normalizacion.md` | Proceso de normalización de 0FN a 3FN con tablas de ejemplo. |

---

## 📝 Documentación Conceptual (`base_de_datos1.md`)

### Narración del Cliente
> *"Soy la Sra. Natalia Guzmán, propietaria de la Tienda Natalia. Vendo papelería y artículos variados. Al ser un negocio de venta minorista al por menor, todas nuestras ventas son al contado (efectivo o QR) y no emitimos facturas fiscales. Actualmente anoto todo en un cuaderno borrador cuando voy a comprar mercadería a los mercados mayoristas para saber a cuánto debo vender la unidad. Necesito un sistema para controlar el stock de los productos que tengo exhibidos en los estantes y en el depósito o almacén de respaldo. Para cada venta se debe registrar un cliente para llevar un control e historial de compras, aunque no se emita factura por el tipo de negocio minorista. Necesito registrar el nombre, marca, categoría, precio de compra, precio de venta, las unidades en estante y en almacén. Al final del día quiero saber cuánto vendí en total, cuánto cobré en efectivo, cuánto por QR y qué productos tuvieron más salida. Además, necesito que el sistema me avise cuando a un producto le queden pocas unidades para incluirlo en mi lista de compras."*

### Suposiciones del Dominio
1. **Facturación e historial:** No se emiten facturas fiscales debido a la modalidad de comercio minorista de venta rápida. Se incluye la entidad `CLIENTE` para mantener la trazabilidad e historial comercial.
2. **Control de inventario:** Se dividen las existencias en `STOCK_ESTANTE` (disponibilidad para venta inmediata) y `STOCK_ALMACEN` (depósito de reserva).
3. **Persistencia de precios:** El precio unitario se fija en el momento exacto del registro en `DETALLE_VENTA`, para conservar el valor histórico frente a futuros cambios de `PRECIO_VENTA` en `PRODUCTO`.
4. **Cliente obligatorio y "Cliente mostrador":** Como cada venta exige un cliente (cardinalidad 1..1), se registra un cliente genérico llamado `CLIENTE MOSTRADOR` para las ventas en las que la persona no desea dar sus datos.
5. **Un solo almacén por producto:** `STOCK_ALMACEN` se guarda dentro de `PRODUCTO`, por lo que cada producto se custodia en un único almacén (`ID_ALMACEN`). Si en el futuro hubiera varios depósitos con el mismo producto, se crearía una tabla `INVENTARIO (ID_PRODUCTO, ID_ALMACEN, STOCK)`.
6. **Atributos derivados:** `SUBTOTAL` (`CANTIDAD` × `PRECIO_UNITARIO`) y `MONTO_TOTAL` (suma de los subtotales de la venta) se pueden recalcular, pero se conservan para agilizar el reporte de cierre del día. El sistema debe mantenerlos consistentes al registrar cada venta.
7. **Identificadores:** Los IDs son códigos de texto (por ejemplo `CLI01`, `M01`, `A01`, `P10`, `V001`, `D01`).

---

## 📊 Modelo Entidad-Relación (DER)

Entidades, atributos, claves primarias (PK), claves foráneas (FK) y cardinalidades del sistema:

```mermaid
erDiagram
    CLIENTE ||--o{ VENTA : realiza
    METODO_DE_PAGO ||--o{ VENTA : se_aplica_en
    ALMACEN ||--o{ PRODUCTO : guarda
    VENTA ||--|{ DETALLE_VENTA : posee
    PRODUCTO ||--o{ DETALLE_VENTA : incluye

    CLIENTE {
        string ID_CLIENTE PK
        string NOMBRE
        string TELEFONO
    }
    METODO_DE_PAGO {
        string ID_METODO PK
        string DESCRIPCION
    }
    ALMACEN {
        string ID_ALMACEN PK
        string NOMBRE_ALMACEN
        string UBICACION
    }
    PRODUCTO {
        string ID_PRODUCTO PK
        string ID_ALMACEN FK
        string NOMBRE
        string MARCA
        string CATEGORIA
        decimal PRECIO_COMPRA
        decimal PRECIO_VENTA
        int STOCK_ESTANTE
        int STOCK_ALMACEN
        int STOCK_MIN
    }
    VENTA {
        string ID_VENTA PK
        string ID_CLIENTE FK
        string ID_METODO FK
        datetime FECHA_HORA
        decimal MONTO_TOTAL "derivado"
    }
    DETALLE_VENTA {
        string ID_DETALLE PK
        string ID_VENTA FK
        string ID_PRODUCTO FK
        int CANTIDAD
        decimal PRECIO_UNITARIO
        decimal SUBTOTAL "derivado"
    }
```

> 📌 *Versión en imagen del DER:* se puede colocar aquí el diagrama exportado desde draw.io.

---

## 🧩 Diagrama de Clases (UML)

```mermaid
classDiagram
    direction TB

    class Almacen {
        +String idAlmacen
        +String nombreAlmacen
        +String ubicacion
        +guardarProducto()
    }
    class Cliente {
        +String idCliente
        +String nombre
        +String telefono
        +realizarVenta()
    }
    class MetodoPago {
        +String idMetodo
        +String descripcion
    }
    class Producto {
        +String idProducto
        +String nombre
        +String marca
        +String categoria
        +Decimal precioVenta
        +Decimal precioCompra
        +int stockEstante
        +int stockAlmacen
        +int stockMin
        +String idAlmacen
        +descontarStockEstante(int cantidad)
        +verificarAlertaStock() bool
    }
    class Venta {
        +String idVenta
        +DateTime fechaHora
        +Decimal montoTotal
        +String idCliente
        +String idMetodo
        +calcularMontoTotal()
    }
    class DetalleVenta {
        +String idDetalle
        +String idVenta
        +String idProducto
        +int cantidad
        +Decimal precioUnitario
        +Decimal subtotal
        +calcularSubtotal()
    }

    Almacen "1" --> "0..*" Producto : Guarda
    Cliente "1" --> "0..*" Venta : Realiza
    MetodoPago "1" --> "0..*" Venta : Se aplica en
    Venta "1" *-- "1..*" DetalleVenta : Posee
    Producto "1" --> "0..*" DetalleVenta : Incluido en

    note for DetalleVenta "subtotal y montoTotal son derivados. UNIQUE (idVenta, idProducto)"
```

---

## 🗄️ Esquema de Entidades y Relaciones

| Entidad | Clave primaria | Atributos | Claves foráneas |
|---|---|---|---|
| `CLIENTE` | `ID_CLIENTE` | `NOMBRE`, `TELEFONO` | — |
| `METODO_DE_PAGO` | `ID_METODO` | `DESCRIPCION` | — |
| `ALMACEN` | `ID_ALMACEN` | `NOMBRE_ALMACEN`, `UBICACION` | — |
| `PRODUCTO` | `ID_PRODUCTO` | `NOMBRE`, `MARCA`, `CATEGORIA`, `PRECIO_COMPRA`, `PRECIO_VENTA`, `STOCK_ESTANTE`, `STOCK_ALMACEN`, `STOCK_MIN` | `ID_ALMACEN` → `ALMACEN` |
| `VENTA` | `ID_VENTA` | `FECHA_HORA`, `MONTO_TOTAL` (derivado) | `ID_CLIENTE` → `CLIENTE`, `ID_METODO` → `METODO_DE_PAGO` |
| `DETALLE_VENTA` | `ID_DETALLE` | `CANTIDAD`, `PRECIO_UNITARIO`, `SUBTOTAL` (derivado) | `ID_VENTA` → `VENTA`, `ID_PRODUCTO` → `PRODUCTO` |

**Restricción adicional:** `UNIQUE (ID_VENTA, ID_PRODUCTO)` en `DETALLE_VENTA`, para que un producto no se repita como renglón dentro de la misma venta (equivale a la clave compuesta definida en 1FN).

### Cardinalidades Justificadas
* **`CLIENTE` (0..N) — `REALIZA` — (1..1) `VENTA`:** Un cliente puede realizar varias ventas (o ninguna aún); cada venta pertenece a un único cliente.
* **`METODO_DE_PAGO` (0..N) — `SE_APLICA_EN` — (1..1) `VENTA`:** Un método de pago puede usarse en muchas ventas; cada venta tiene un único método.
* **`ALMACEN` (0..N) — `GUARDA` — (1..1) `PRODUCTO`:** Un almacén custodia varios productos (o ninguno todavía); cada producto está asignado a un único almacén.
* **`VENTA` (1..1) — `POSEE` — (1..N) `DETALLE_VENTA`:** Una venta se compone de uno o varios renglones; cada detalle pertenece a una única venta.
* **`PRODUCTO` (1..1) — `INCLUYE` — (0..N) `DETALLE_VENTA`:** Un producto puede aparecer en muchos detalles de venta (o en ninguno si aún no se vendió); cada detalle corresponde a un único producto.

---

## 📐 Normalización

El proceso completo (0FN → 1FN → 2FN → 3FN), con tablas de ejemplo y la justificación de los atributos derivados y del precio unitario, está en [`normalizacion.md`](normalizacion.md).

**Resultado en 3FN:** `CLIENTE`, `METODO_DE_PAGO`, `ALMACEN`, `PRODUCTO`, `VENTA` y `DETALLE_VENTA`.

---

## 💾 Implementación en SQL (SQLite) — Hito Unidad IV

| Archivo | Contenido |
|---|---|
| `sql/01_ddl.sql` | Tablas con `PRIMARY KEY`, `FOREIGN KEY`, `CHECK`, `UNIQUE`; índices; triggers de las reglas de negocio. |
| `sql/02_datos.sql` | Datos de prueba coherentes con las tablas de normalización (6 productos, 3 clientes, 5 ventas). |
| `sql/03_vistas.sql` | `V_DETALLE_VENTAS`, `V_CIERRE_DIARIO`, `V_PRODUCTOS_MAS_VENDIDOS`, `V_ALERTA_REABASTECIMIENTO`. |
| `sql/04_consultas.sql` | 10 consultas (JOIN, LEFT JOIN, GROUP BY, CTE, funciones de ventana, `NOT EXISTS`, `EXPLAIN QUERY PLAN`) con resultado esperado. |
| `tienda.py` | Crea la BD desde cero, registra ventas con **transacciones** y consultas **parametrizadas** (sin SQL injection) y verifica los resultados. |

**Ejecución** (requiere Python 3 y SQLite 3.31 o superior):

```bash
python3 tienda.py
```

El script borra y vuelve a crear `tienda.db`, ejecuta los scripts en orden y muestra el resultado de las verificaciones (integridad, stock, montos, cierre del día, alertas, rollback ante stock insuficiente e intento de inyección SQL).

También se puede usar solo SQL: `sqlite3 tienda.db < sql/01_ddl.sql`, y luego `02_datos.sql`, `03_vistas.sql` y `04_consultas.sql`.

### Versiones para otros motores

El mismo modelo está disponible para MySQL, PostgreSQL y Oracle (FreeSQL). En cada carpeta, `01_ddl.sql` **solo crea las tablas e índices** (sin datos), para poblarlas después. Los demás archivos son opcionales.

| Carpeta | Motor | `01_ddl.sql` | `02_triggers.sql` | `03_datos.sql` | Más | Estado de las pruebas |
|---|---|---|---|---|---|---|
| `sql/` | SQLite 3.31+ | ✔ | (dentro del DDL) | ✔ | vistas y consultas | Probado |
| `mysql/` | MySQL 8.0.16+ / MariaDB | ✔ | ✔ (usa `DELIMITER`) | ✔ | vistas, consultas y transacciones | Probado en MariaDB 10.11 con modo estricto de MySQL 8 |
| `postgresql/` | PostgreSQL 12+ | ✔ | ✔ (funciones PL/pgSQL) | ✔ | — | Probado en PostgreSQL 16 |
| `oracle/` | Oracle 12c+ / FreeSQL | ✔ | ✔ (PL/SQL) | ✔ | — | DDL y datos escritos para Oracle; **no probados en un servidor Oracle** |

Orden de ejecución en cada motor: `01_ddl.sql` → `02_triggers.sql` → `03_datos.sql`.

En `mysql/` además hay un `crear_todo.sql` que junta `01_ddl.sql` y `02_triggers.sql` para crear la base, borrar las tablas si ya existen y crearlas de nuevo con sus índices y triggers en un solo paso: `mysql -u root -p < crear_todo.sql`.

Diferencias entre motores que se tuvieron en cuenta:
* **Tipos:** `TEXT`/`VARCHAR` en SQLite y MySQL, `VARCHAR2` y `NUMBER` en Oracle; fechas como `DATETIME` (MySQL), `TIMESTAMP` (PostgreSQL y Oracle).
* **Columna generada `SUBTOTAL`:** `STORED` en SQLite, MySQL y PostgreSQL; `VIRTUAL` en Oracle.
* **Triggers:** SQLite y MySQL los escriben inline (`SIGNAL` en MySQL), PostgreSQL necesita una función por trigger, y Oracle usa `RAISE_APPLICATION_ERROR`.
* **Oracle:** no tiene `ON UPDATE CASCADE` y no permite que un trigger consulte su propia tabla, por lo que `MONTO_TOTAL` solo se actualiza al insertar renglones (ver el aviso en `oracle/02_triggers.sql`).
* **MySQL:** el borrado en cascada no activa triggers, por lo que hay un trigger adicional que devuelve el stock al borrar una venta completa.

**Cómo se implementan las reglas de negocio:**
* **Validación de stock:** trigger `trg_detalle_valida_stock` rechaza la venta si `cantidad > stock_estante`.
* **Descuento automático:** trigger `trg_detalle_descuenta_stock`.
* **Atributos derivados:** `SUBTOTAL` es una columna generada (`cantidad * precio_unitario`) y `MONTO_TOTAL` lo mantienen los triggers `trg_monto_total_*`.
* **Alerta de reabastecimiento:** vista `V_ALERTA_REABASTECIMIENTO`.

---

## 🖥️ Interfaz Web (PHP + XAMPP)

La carpeta [`app/`](app/LEEME.md) contiene una interfaz web con cuatro pantallas: registrar venta, inventario con alertas, cierre del día e historial por cliente. Usa la base MySQL `tienda_natalia`.

## ⚙️ Reglas de Negocio Implementadas

1. **Validación de unidades:** La cantidad ingresada en `DETALLE_VENTA` se valida contra el saldo de `STOCK_ESTANTE`.
2. **Deducción automática:** Cada registro en `DETALLE_VENTA` decrementa automáticamente la existencia en `STOCK_ESTANTE`.
3. **Alerta de reabastecimiento:** Si `STOCK_ESTANTE` $\le$ `STOCK_MIN`, el sistema notifica la necesidad de reponer el estante. Si `STOCK_ALMACEN` tiene unidades, se sugiere una transferencia del almacén al estante; si `STOCK_ESTANTE + STOCK_ALMACEN` $\le$ `STOCK_MIN`, el producto se incluye en la lista de compras mayoristas.
4. **Cierre del día:** El sistema permite consultar el total vendido, el total cobrado en efectivo, el total cobrado por QR y los productos con mayor salida.
