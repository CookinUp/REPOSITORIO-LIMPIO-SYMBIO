# DICCIONARIO DE DATOS GASTRONOMÍA DE SYMBIO

Versión: Diciembre 2026

Autor: Rafa da Silva / Cookin'Up

Base documentada:

```text
g302224_symbio_db
```

Estado:

✅ Verificado contra esquema SQL real.

---

# OBJETIVO

Documentar el dominio gastronómico principal de SYMBIO.

Este documento cubre:

- Productos
- Proveedores
- Albaranes
- Recetas Base
- Semielaborados
- Fichas Técnicas
- Cartas
- Menús
- Producción
- Costes gastronómicos

Toda la información se basa en tablas, relaciones e índices presentes en el esquema SQL.

---

# MAPA GASTRONÓMICO

```mermaid
erDiagram

SUPPLIERS ||--o{ PRODUCTS : supplies

PRODUCT_FAMILIES ||--o{ PRODUCTS : organizes

PRODUCTS ||--o{ PRODUCT_ALLERGENS : contains

ALLERGENS ||--o{ PRODUCT_ALLERGENS : classifies

PRODUCTS ||--o{ BASE_RECIPE_INGREDIENTS : ingredient

BASE_RECIPES ||--o{ BASE_RECIPE_INGREDIENTS : contains

BASE_RECIPES ||--o{ FICHA_BASE_RECIPES : used_in

FICHAS_TECNICAS ||--o{ FICHA_BASE_RECIPES : contains

FICHAS_TECNICAS ||--o{ FICHA_INGREDIENTS : contains

PRODUCTS ||--o{ FICHA_INGREDIENTS : ingredient

FICHAS_TECNICAS ||--o{ CARTA_FICHAS : published

CARTAS ||--o{ CARTA_FICHAS : contains

CARTA_SECCIONES ||--o{ CARTA_FICHAS : organizes

MENUS_EVENTOS ||--o{ MENU_COMPOSICION : contains

FICHAS_TECNICAS ||--o{ MENU_COMPOSICION : included
```

---

# FLUJO GASTRONÓMICO

```mermaid
flowchart LR

SUP[Proveedor]

PROD[Producto]

REC[Receta Base]

SEMI[Semielaborado]

FIC[Ficha Técnica]

CAR[Carta]

MENU[Menú Evento]

COMP[Compras]

PRODUC[Producción]

SUP --> PROD

PROD --> REC

REC --> SEMI

SEMI --> FIC

FIC --> CAR

FIC --> MENU

MENU --> COMP

MENU --> PRODUC
```

---

# NÚCLEO DE PRODUCTOS

## products

Descripción:

Tabla principal de materias primas.

Clave primaria:

```text
id
```

Claves foráneas:

```text
client_id → clients.id

family_id → product_families.id

supplier_id → suppliers.id

conservation_code → conservation_types.code
```

Campos destacados:

```text
name
unit

format_quantity
format_unit

purchase_cost

waste_percent

unit_cost

net_weight

real_unit_cost

vat_rate

price_with_vat
```

Funcionalidad:

- Ficha maestra de producto.
- Coste de compra.
- Merma.
- Coste real.
- Proveedor asociado.

Estado:

✅ Verificado

---

## product_families

Descripción:

Clasificación principal de productos.

Estado:

✅ Verificado

---

## product_allergens

Descripción:

Relación producto ↔ alérgeno.

Claves foráneas:

```text
product_id → products.id

allergen_id → allergens.id
```

Estado:

✅ Verificado

---

## allergens

Descripción:

Catálogo oficial de alérgenos.

Estado:

✅ Verificado

---

# PROVEEDORES

## suppliers

Descripción:

Proveedores gastronómicos.

Clave primaria:

```text
id
```

Claves foráneas:

```text
client_id → clients.id
```

Campos principales:

```text
name
cif
phone
email
website

contact_name
contact_phone
contact_email
```

Estado:

✅ Verificado

---

# ALBARANES

## albaranes

Actualmente existen módulos API para recepción y procesado de albaranes.

La estructura SQL dedicada a albaranes gastronómicos no está presente en el esquema actual.

Estado:

🟡 Funcionalidad verificada en aplicación.

🟡 Pendiente de identificar tablas definitivas.

---

# RECETAS BASE

## base_recipes

Descripción:

Receta gastronómica reutilizable.

Clave primaria:

```text
id
```

Claves foráneas:

```text
client_id → clients.id

family_id → recipe_families.id

station_id → kitchen_stations.id

product_id → products.id
```

Campos destacados:

```text
name

elaboration

description

ingredients_text

prep_time

net_quantity

portions

conservation_code

total_cost

cost_per_portion

weighted_waste
```

Estado:

✅ Verificado

---

## base_recipe_ingredients

Descripción:

Ingredientes que componen una receta.

Relaciones:

```text
base_recipe_id → base_recipes.id

product_id → products.id

sub_recipe_id → base_recipes.id
```

Estado:

✅ Verificado

---

## recipe_families

Descripción:

Familias gastronómicas de recetas.

Estado:

✅ Verificado

---

## kitchen_stations

Descripción:

Partidas de cocina.

Estado:

✅ Verificado

---

# SEMIELABORADOS

```mermaid
flowchart LR

REC[Recetas Base]

STOCK[Semielaborados Stock]

MOV[Movimientos]

CIERRE[Cierres]

REC --> STOCK

STOCK --> MOV

STOCK --> CIERRE
```

---

## semielaborados_stock

Descripción:

Stock de semielaborados.

Campos destacados:

```text
base_recipe_id

cantidad_disponible

cantidad_minima

ubicacion

fecha_produccion

fecha_caducidad

lote
```

Estado:

✅ Verificado

---

## semielaborados_movimientos

Descripción:

Movimientos de stock.

Tipos:

```text
entrada
salida
ajuste
merma
```

Estado:

✅ Verificado

---

## semielaborados_cierres

Descripción:

Inventarios cerrados.

Tipos:

```text
mensual
temporada
anual
```

Estado:

✅ Verificado

---

# FICHAS TÉCNICAS

## fichas_tecnicas

Descripción:

Platos finales.

Clave primaria:

```text
id
```

Claves foráneas:

```text
client_id → clients.id

restaurant_id → restaurants.id

partida_id → partidas.id
```

Campos destacados:

```text
name

composition

elaboration

presentation

food cost

pvp

pvp_deseado

gross_margin

complexity_points

total_cost

cost_per_portion
```

Estado:

✅ Verificado

---

## ficha_ingredients

Descripción:

Ingredientes de la ficha técnica.

Relaciones:

```text
ficha_id → fichas_tecnicas.id

product_id → products.id
```

Estado:

✅ Verificado

---

## ficha_base_recipes

Descripción:

Relación ficha ↔ receta base.

Estado:

✅ Verificado

---

## ficha_cost_history

Descripción:

Historial económico.

Campos destacados:

```text
coste_anterior

coste_nuevo

pvp_anterior

pvp_nuevo

fc_anterior

fc_nuevo
```

Estado:

✅ Verificado

---

## ficha_mise_en_place

Descripción:

Mise en place asociada.

Estado:

✅ Verificado

---

# CARTAS

## cartas

Descripción:

Carta gastronómica.

Campos destacados:

```text
name

season

year

objetivo_food_cost

ticket_medio_pax

cubiertos_previstos_dia

beneficio_bruto_previsto_dia
```

Estado:

✅ Verificado

---

## carta_secciones

Descripción:

Secciones de carta.

Estado:

✅ Verificado

---

## carta_fichas

Descripción:

Platos incluidos en una carta.

Relaciones:

```text
carta_id → cartas.id

ficha_id → fichas_tecnicas.id
```

Estado:

✅ Verificado

---

## carta_revisiones

Descripción:

Historial de revisiones.

Estado:

✅ Verificado

---

## carta_revision_platos

Descripción:

Análisis de rendimiento de platos.

Campos destacados:

```text
uds_vendidas

food_cost

margen_bruto

clasificacion

facturacion
```

Clasificaciones:

```text
ESTRELLA
VACA
PUZZLE
PERRO
```

Estado:

✅ Verificado

---

# MENÚS EVENTOS

## menus_eventos

Descripción:

Menús gastronómicos para eventos.

Campos destacados:

```text
nombre_evento

fecha_evento

n_personas

es_catering

coste_ingreso_comida

coste_ingreso_bebida

pvp_recomendado
```

Estado:

✅ Verificado

---

## menu_composicion

Descripción:

Composición del menú.

Relación:

```text
menu_id → menus_eventos.id

ficha_id
```

Estado:

✅ Verificado

---

## menu_copa_bienvenida

Descripción:

Bebidas y aperitivos de bienvenida.

Estado:

✅ Verificado

---

## menu_produccion_tareas

Descripción:

Seguimiento de producción.

Campos destacados:

```text
task_key
completada
completed_by
completed_at
```

Estado:

✅ Verificado

---

# PRODUCCIÓN

La producción gastronómica está distribuida entre:

```text
menus_eventos

menu_produccion_tareas

semielaborados_stock

semielaborados_movimientos

operativa_tareas
```

Estado:

✅ Verificado

---

# CONSERVACIÓN

## conservation_types

Descripción:

Tipos de conservación alimentaria.

Campos:

```text
code
name
temp_min
temp_max
```

Estado:

✅ Verificado

---

# PARTIDAS

## partidas

Descripción:

Partidas de cocina.

Estado:

✅ Verificado

---

# RELACIONES PRINCIPALES

```mermaid
flowchart TD

SUP[Proveedor]

PROD[Producto]

REC[Receta]

SEMI[Semielaborado]

FIC[Ficha]

CAR[Carta]

MENU[Menú]

SUP --> PROD

PROD --> REC

REC --> SEMI

SEMI --> FIC

FIC --> CAR

FIC --> MENU
```

---

# ESTADO DE VERIFICACIÓN

| Área | Estado |
|--------|----------|
| Productos | ✅ |
| Proveedores | ✅ |
| Alérgenos | ✅ |
| Recetas Base | ✅ |
| Semielaborados | ✅ |
| Fichas Técnicas | ✅ |
| Cartas | ✅ |
| Menús Eventos | ✅ |
| Producción | ✅ |
| Conservación | ✅ |
| Partidas | ✅ |

---

# CONCLUSIÓN

El modelo gastronómico de SYMBIO está estructurado alrededor de una cadena de producción perfectamente definida:

```text
Proveedor
↓
Producto
↓
Receta Base
↓
Semielaborado
↓
Ficha Técnica
↓
Carta
↓
Menú
↓
Producción
```

Toda la capa gastronómica está respaldada por tablas, claves e índices reales del esquema SQL analizado.