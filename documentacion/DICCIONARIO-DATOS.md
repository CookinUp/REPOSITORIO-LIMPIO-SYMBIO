# DICCIONARIO DE DATOS DE SYMBIO

Versión: Diciembre 2026

Autor: Rafa da Silva / Cookin'Up

Base documentada:

```text
g302224_symbio_db
```

Estado:

✅ Basado en esquema SQL real.

---

# OBJETIVO

Este documento actúa como índice maestro del modelo de datos de SYMBIO.

Su propósito es:

- Identificar dominios de negocio.
- Localizar entidades principales.
- Servir como punto de entrada al modelo de datos.
- Separar la documentación por áreas funcionales.

---

# VISIÓN GLOBAL DE DATOS

```mermaid
flowchart TD

SAAS[SaaS]

GASTRO[Gastronomía]

APPCC[APPCC]

CONS[Consultoría]

COM[Facturación y Contratos]

CHAT[Chat]

SAAS --> GASTRO

GASTRO --> APPCC

CONS --> COM

SAAS --> CHAT
```

---

# DOCUMENTOS RELACIONADOS

Este índice se complementa con los siguientes documentos:

```text
DICCIONARIO-DATOS-SAAS.md

DICCIONARIO-DATOS-GASTRONOMIA.md

DICCIONARIO-DATOS-APPCC.md

DICCIONARIO-DATOS-CONSULTORIA.md

DICCIONARIO-DATOS-COMERCIAL.md
```

---

# MAPA GENERAL DE RELACIONES

```mermaid
erDiagram

CLIENTS ||--o{ LICENSES : owns

LICENSES ||--o{ RESTAURANTS : enables

RESTAURANTS ||--o{ USERS : contains

SUPPLIERS ||--o{ PRODUCTS : supplies

PRODUCTS ||--o{ BASE_RECIPES : ingredient

BASE_RECIPES ||--o{ FICHAS_TECNICAS : used_in

FICHAS_TECNICAS ||--o{ CARTAS : published

FICHAS_TECNICAS ||--o{ MENUS_EVENTOS : included

MENUS_EVENTOS ||--o{ MENU_PRODUCCION_TAREAS : generates

RESTAURANTS ||--o{ APPCC_REGISTROS_V2 : controls

USERS ||--o{ CHAT_MENSAJES : writes

CLIENTS ||--o{ BUSINESS_CLIENTS : owns

CLIENTS ||--o{ SYMBIO_CONTRATOS : contracts

CLIENTS ||--o{ SYMBIO_FACTURAS : invoices
```

---

# DOMINIOS FUNCIONALES

## SaaS

Responsabilidad:

Gestión de licencias, clientes, usuarios y restaurantes.

Tablas principales:

```text
clients
licenses
restaurants
users
sessions
devices
user_permissions
plans
```

Estado:

✅ Verificado

---

## Gastronomía

Responsabilidad:

Gestión operativa de cocina.

Tablas principales:

```text
products
suppliers
base_recipes
base_recipe_ingredients

fichas_tecnicas
ficha_ingredients

cartas
carta_fichas
carta_secciones

menus_eventos
menu_composicion
menu_produccion_tareas

semielaborados_stock
semielaborados_movimientos
```

Estado:

✅ Verificado

---

## APPCC

Responsabilidad:

Control sanitario y trazabilidad.

Tablas principales:

```text
appcc_equipos

appcc_registros

appcc_registros_v2

appcc_v2_temperaturas
appcc_v2_produccion
appcc_v2_trazabilidad
appcc_v2_recepcion
appcc_v2_aceites
appcc_v2_limpiezas
appcc_v2_plagas
appcc_v2_agua
appcc_v2_verduras
appcc_v2_anisakis
```

Estado:

✅ Verificado

---

## Operativas

Responsabilidad:

Gestión de tareas y producción diaria.

Tablas principales:

```text
operativas_diarias

operativa_tareas

operativa_limpiezas_cat
```

Estado:

✅ Verificado

---

## Consultoría

Responsabilidad:

Gestión de actividad profesional.

Tablas principales:

```text
consultoria_presupuestos

consultoria_presupuesto_detalle

consultoria_facturas

consultoria_gastos

consultoria_servicios

consultoria_trabajos

consultoria_visitas
```

Estado:

✅ Verificado

---

## Comercial

Responsabilidad:

Relación económica con clientes.

Tablas principales:

```text
symbio_contratos

symbio_facturas

symbio_factura_lineas

symbio_presupuestos

symbio_presupuesto_detalle
```

Estado:

✅ Verificado

---

## Comunicación

Responsabilidad:

Comunicación interna.

Tablas principales:

```text
chat_canales

chat_mensajes

chat_lecturas

chat_typing

notifications

push_subscriptions
```

Estado:

✅ Verificado

---

# NIVEL DE DOCUMENTACIÓN

| Dominio | Estado |
|----------|----------|
| SaaS | ✅ Verificado |
| Gastronomía | ✅ Verificado |
| APPCC | ✅ Verificado |
| Operativas | ✅ Verificado |
| Consultoría | ✅ Verificado |
| Comercial | ✅ Verificado |
| Comunicación | ✅ Verificado |

---

# PRÓXIMO NIVEL DE DOCUMENTACIÓN

Los documentos de detalle deberán incluir:

- Tablas.
- Campos.
- Tipos SQL.
- Índices.
- Claves primarias.
- Claves foráneas.
- Restricciones.

Partiendo de este índice maestro.