# DICCIONARIO DE DATOS PRODUCCIÓN Y OPERATIVAS DE SYMBIO

Versión: Diciembre 2026

Autor: Rafa da Silva / Cookin'Up

Base documentada:

```text
g302224_symbio_db
```

Estado:

✅ Verificado contra esquema SQL real.

Fuente:

```text
operativas_diarias
operativa_tareas
operativa_limpiezas_cat

semielaborados_stock
semielaborados_movimientos
semielaborados_cierres

menu_produccion_tareas
```

---

# OBJETIVO

Documentar el dominio de producción, operativas y control de ejecución de SYMBIO.

Este dominio es el encargado de transformar:

```text
Carta
↓
Menú
↓
Producción
↓
Tareas
↓
Control Diario
```

en acciones ejecutables por cocina.

---

# MAPA GENERAL

```mermaid
flowchart TD

MENU[Menú Evento]

PROD[Producción]

OPER[Operativa Diaria]

TAREA[Tareas]

SEMI[Semielaborados]

STOCK[Stock]

MENU --> PROD

PROD --> OPER

OPER --> TAREA

TAREA --> SEMI

SEMI --> STOCK
```

---

# FLUJO OPERATIVO

```mermaid
flowchart LR

Carta

Menu

Produccion

Operativas

Tareas

Etiquetas

Carta --> Menu

Menu --> Produccion

Produccion --> Operativas

Operativas --> Tareas

Tareas --> Etiquetas
```

---

# OPERATIVAS

## operativas_diarias

Descripción:

Entidad principal de producción diaria.

Clave primaria:

```text
id
```

Campos destacados:

```text
client_id

restaurant_id

carta_id

fecha

turno

chef_turno_id

estado
```

Estados:

```text
borrador
activa
cerrada
```

Objetivo:

Representa una jornada operativa completa.

Estado:

✅ Verificado

---

# TAREAS OPERATIVAS

## operativa_tareas

Descripción:

Elemento individual de trabajo.

Clave primaria:

```text
id
```

Clave foránea:

```text
operativa_id → operativas_diarias.id
```

Campos destacados:

```text
tipo

nombre

descripcion

cantidad

unidad

turno

estado

caducidad

temperatura_objetivo

temperatura_real
```

Tipos:

```text
mise_en_place
produccion
limpieza
appcc
```

Estados:

```text
pendiente
en_proceso
completado
```

Estado:

✅ Verificado

---

# RELACIÓN MENÚ → OPERATIVA

## Campos específicos

```text
menu_id

menu_task_key
```

Verificados en:

```text
operativa_tareas
```

【1-47d9a2】

Importancia:

Permiten sincronizar tareas generadas por menús.

Estado:

✅ Verificado

---

# LIMPIEZAS

## operativa_limpiezas_cat

Descripción:

Catálogo de limpiezas.

Campos destacados:

```text
nombre

zona

descripcion

frecuencia

turno
```

Frecuencias:

```text
diaria
semanal
mensual
por_turno
```

Estado:

✅ Verificado

---

# PRODUCCIÓN DE MENÚS

## menu_produccion_tareas

Descripción:

Seguimiento de producción asociada a eventos.

Campos destacados:

```text
menu_id

task_key

completada

completed_by

completed_at
```

Clave única:

```text
menu_id + task_key
```

Estado:

✅ Verificado

---

# SEMIELABORADOS

## DIAGRAMA

```mermaid
flowchart TD

RECETA[Receta Base]

STOCK[Stock]

MOV[Movimientos]

CIERRES[Cierres]

RECETA --> STOCK

STOCK --> MOV

STOCK --> CIERRES
```

---

## semielaborados_stock

Descripción:

Stock físico de semielaborados.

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

Ubicaciones:

```text
camara
congelador
almacen_seco
```

Estado:

✅ Verificado

---

## semielaborados_movimientos

Descripción:

Movimientos de stock.

Campos destacados:

```text
stock_id

tipo

cantidad

cantidad_anterior

cantidad_posterior

motivo
```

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

Campos destacados:

```text
tipo

fecha_cierre

fecha_inicio_periodo

total_valor
```

Tipos:

```text
mensual
temporada
anual
```

Estado:

✅ Verificado

---

# ETIQUETADO

Las tareas operativas incorporan soporte para etiquetado.

Campos identificados:

```text
etiqueta_impresa

etiqueta_cantidad

etiqueta_fecha_impresion

lote

caducidad_manual
```

【1-47d9a2】

Estado:

✅ Verificado

---

# CONTROL APPCC EN PRODUCCIÓN

La producción integra controles APPCC mediante:

```text
temperatura_objetivo

temperatura_real

es_critico

medida_correctora
```

dentro de:

```text
operativa_tareas
```

【1-47d9a2】

Estado:

✅ Verificado

---

# RELACIONES PRINCIPALES

```mermaid
erDiagram

OPERATIVAS_DIARIAS ||--o{ OPERATIVA_TAREAS : contains

MENU_EVENTOS ||--o{ MENU_PRODUCCION_TAREAS : generates

BASE_RECIPES ||--o{ SEMIELABORADOS_STOCK : produces

SEMIELABORADOS_STOCK ||--o{ SEMIELABORADOS_MOVIMIENTOS : tracks

SEMIELABORADOS_STOCK ||--o{ SEMIELABORADOS_CIERRES : audits

MENU_EVENTOS ||--o{ OPERATIVA_TAREAS : generates
```

---

# KPIs POSIBLES

Derivables directamente del modelo:

```text
Producción diaria.

Producción por turno.

Tareas completadas.

Tareas pendientes.

Tiempo medio de producción.

Mermas.

Stock de semielaborados.

Rotación de semielaborados.

Cumplimiento APPCC.

Etiquetas emitidas.
```

---

# RESUMEN DE TABLAS

## Operativas

```text
operativas_diarias
operativa_tareas
operativa_limpiezas_cat
```

✅ Verificado

---

## Producción

```text
menu_produccion_tareas
```

✅ Verificado

---

## Semielaborados

```text
semielaborados_stock
semielaborados_movimientos
semielaborados_cierres
```

✅ Verificado

---

# CONCLUSIÓN

El dominio Producción y Operativas convierte la información gastronómica en tareas ejecutables.

Flujo principal:

```text
Receta
↓
Semielaborado
↓
Ficha
↓
Menú
↓
Producción
↓
Operativas
↓
Etiquetado
↓
APPCC
```

Este dominio constituye la capa operativa diaria de SYMBIO y conecta directamente planificación, producción, stock y control sanitario.