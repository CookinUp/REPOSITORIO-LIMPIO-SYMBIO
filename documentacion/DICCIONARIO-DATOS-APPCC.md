# DICCIONARIO DE DATOS APPCC DE SYMBIO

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
appcc_equipos
appcc_plantillas
appcc_registros
appcc_registros_v2

appcc_v2_temperaturas
appcc_v2_produccion
appcc_v2_produccion_materias
appcc_v2_produccion_pcc
appcc_v2_recepcion
appcc_v2_trazabilidad
appcc_v2_abatimientos
appcc_v2_aceites
appcc_v2_agua
appcc_v2_verduras
appcc_v2_anisakis
appcc_v2_limpiezas
appcc_v2_plagas
appcc_v2_lavavajillas
appcc_v2_formacion
appcc_v2_formacion_asistentes
```

---

# OBJETIVO

Documentar el modelo de datos APPCC de SYMBIO.

El sistema APPCC de SYMBIO no se limita a registros genéricos.

Incluye:

- Control sanitario.
- Trazabilidad.
- Recepción de mercancías.
- Producción.
- PCC.
- Formación.
- Limpiezas.
- Agua.
- Aceites.
- Anisakis.
- Verduras.
- Lavavajillas.
- Plagas.
- KPI APPCC.

---

# ARQUITECTURA APPCC

```mermaid
flowchart TD

EQ[Equipos]

PL[Plantillas]

REG[APPCC Registros]

REGV2[APPCC Registros V2]

TEMP[Temperaturas]

REC[Recepción]

PROD[Producción]

TRAZ[Trazabilidad]

ABAT[Abatimientos]

ACE[Aceites]

AGUA[Agua]

VERD[Verduras]

ANI[Anisakis]

LIMP[Limpiezas]

PLAG[Plagas]

LAVA[Lavavajillas]

FORM[Formación]

EQ --> REG

PL --> REG

REG --> REGV2

REGV2 --> TEMP
REGV2 --> REC
REGV2 --> PROD
REGV2 --> TRAZ
REGV2 --> ABAT
REGV2 --> ACE
REGV2 --> AGUA
REGV2 --> VERD
REGV2 --> ANI
REGV2 --> LIMP
REGV2 --> PLAG
REGV2 --> LAVA
REGV2 --> FORM
```

---

# APPCC CLÁSICO

## appcc_equipos

Descripción:

Catálogo de equipos y puntos de control.

Clave primaria:

```text
id
```

Campos destacados:

```text
restaurant_id
client_id

nombre

tipo

ubicacion

temperatura_min
temperatura_max

periodicidad

hora_control

qr_code
```

Tipos de equipo:

```text
camara_refrigerada
camara_congelacion
freidora
bano_maria
abatidor
horno
plancha
agua
superficie
utensilio
aceite
plaga
personal
trazabilidad
agua_cloro
lavavajillas
recepcion
servicio
anisakis
desinfeccion_verduras
produccion
```

Estado:

✅ Verificado

---

## appcc_plantillas

Descripción:

Plantillas maestras de control.

Campos:

```text
nombre
tipo

temperatura_min
temperatura_max

periodicidad

referencia_legal

schema_version
```

Estado:

✅ Verificado

---

## appcc_registros

Descripción:

Modelo APPCC original.

Campos destacados:

```text
equipo_id

fecha
hora

temperatura

estado

observaciones

accion_correctora

firmado_por

validado_por
```

Relación:

```text
appcc_registros
→ appcc_equipos
```

Estado:

✅ Verificado

---

# APPCC V2

## appcc_registros_v2

Descripción:

Sistema central APPCC V2.

Clave primaria:

```text
id
```

Clave única:

```text
uuid
```

Claves foráneas:

```text
client_id

restaurant_id

equipo_id

firmado_por_id

validado_por_id
```

Campos principales:

```text
tipo_registro

schema_version

fecha
hora

estado

observaciones

accion_correctora

validado

mes_anio

mes_cerrado
```

Estado:

✅ Verificado

---

# CATALOGO DE TIPOS

## appcc_v2_tipos

Descripción:

Define los distintos modelos APPCC.

Campos:

```text
codigo

nombre

familia

tabla_detalle

schema_version
```

Estado:

✅ Verificado

---

# TEMPERATURAS

## appcc_v2_temperaturas

Descripción:

Control de temperaturas.

Campos:

```text
temperatura_c

limite_min_c
limite_max_c

producto

punto_control

turno

conforme
```

Estado:

✅ Verificado

---

# RECEPCIÓN

## appcc_v2_recepcion

Descripción:

Control APPCC de recepción.

Campos:

```text
producto

proveedor

lote

tipo_producto

temperatura_c

envase_estado

etiquetado_estado

aceptado

conforme
```

Estado:

✅ Verificado

---

# TRAZABILIDAD

## appcc_v2_trazabilidad

Descripción:

Trazabilidad alimentaria.

Campos:

```text
producto

proveedor

lote

albaran

fecha_caducidad

temperatura_recepcion_c

cantidad

unidad

etiqueta_url

conforme
```

Estado:

✅ Verificado

---

# PRODUCCIÓN

## appcc_v2_produccion

Descripción:

Producción alimentaria.

Campos:

```text
producto_final

lote_final

cantidad_fabricada

unidad

fecha_caducidad

responsable_produccion

liberado
```

Estado:

✅ Verificado

---

## appcc_v2_produccion_materias

Descripción:

Materias primas vinculadas.

Campos:

```text
materia

proveedor

lote

cantidad

unidad
```

Estado:

✅ Verificado

---

## appcc_v2_produccion_pcc

Descripción:

Puntos críticos de control.

Campos:

```text
etapa

parametro

limite_critico

valor_obtenido

conforme
```

Estado:

✅ Verificado

---

# ABATIMIENTOS

## appcc_v2_abatimientos

Descripción:

Control de abatimiento.

Campos:

```text
producto

tipo_abatimiento

hora_entrada

hora_salida

temperatura_entrada_c

temperatura_salida_c

duracion_minutos

conforme
```

Estado:

✅ Verificado

---

# ACEITES

## appcc_v2_aceites

Descripción:

Control de aceites.

Campos:

```text
metodo_medicion

compuestos_polares_pct

temperatura_c

aceite_cambiado

conforme
```

Estado:

✅ Verificado

---

# AGUA

## appcc_v2_agua

Descripción:

Control de agua.

Campos:

```text
punto_medicion

cloro_residual_mg_l

ph

temperatura_c

conforme
```

Estado:

✅ Verificado

---

# VERDURAS

## appcc_v2_verduras

Descripción:

Desinfección de verduras.

Campos:

```text
producto_variedad

desinfectante

concentracion_ppm

tiempo_inmersion_min

aclarado_posterior

conforme
```

Estado:

✅ Verificado

---

# ANISAKIS

## appcc_v2_anisakis

Descripción:

Control de anisakis.

Campos:

```text
especie

proveedor

lote_albaran

consumo_crudo

metodo_tratamiento

temperatura_c

duracion_horas

parasitos_visibles

conforme
```

Estado:

✅ Verificado

---

# LIMPIEZAS

## appcc_v2_limpiezas

Descripción:

Control de limpiezas.

Campos:

```text
zona_elemento

producto_limpieza

metodo_aplicacion

concentracion

tiempo_contacto_min

resultado_visual

verificado_por

conforme
```

Estado:

✅ Verificado

---

# PLAGAS

## appcc_v2_plagas

Descripción:

Control de plagas.

Campos:

```text
zona

trampas_revisadas

evidencias_ausentes

empresa_control

aviso_empresa

conforme
```

Estado:

✅ Verificado

---

# LAVAVAJILLAS

## appcc_v2_lavavajillas

Descripción:

Control de lavavajillas.

Campos:

```text
temperatura_lavado_c

temperatura_aclarado_c

detergente

abrillantador

filtros_limpios

conforme
```

Estado:

✅ Verificado

---

# FORMACIÓN

## appcc_v2_formacion

Descripción:

Formación APPCC.

Campos:

```text
formador_nombre

formador_empresa

contenido

duracion_minutos

certificado_url
```

Estado:

✅ Verificado

---

## appcc_v2_formacion_asistentes

Descripción:

Asistentes formación.

Campos:

```text
nombre

dni

apto

firma_url
```

Estado:

✅ Verificado

---

# CIERRES MENSUALES

## appcc_cierres_mes

Descripción:

Consolidación mensual APPCC.

Campos:

```text
mes_anio

total_registros

registros_correctos

registros_incidencias

registros_pendientes

porcentaje_cumplimiento
```

Estado:

✅ Verificado

---

# MODELO DE RELACIONES

```mermaid
erDiagram

APPCC_EQUIPOS ||--o{ APPCC_REGISTROS : contains

APPCC_REGISTROS ||--|| APPCC_REGISTROS_V2 : migrates

APPCC_REGISTROS_V2 ||--|| APPCC_V2_TEMPERATURAS : extends
APPCC_REGISTROS_V2 ||--|| APPCC_V2_RECEPCION : extends
APPCC_REGISTROS_V2 ||--|| APPCC_V2_TRAZABILIDAD : extends
APPCC_REGISTROS_V2 ||--|| APPCC_V2_PRODUCCION : extends
APPCC_REGISTROS_V2 ||--|| APPCC_V2_ACEITES : extends
APPCC_REGISTROS_V2 ||--|| APPCC_V2_AGUA : extends
APPCC_REGISTROS_V2 ||--|| APPCC_V2_VERDURAS : extends
APPCC_REGISTROS_V2 ||--|| APPCC_V2_ANISAKIS : extends
APPCC_REGISTROS_V2 ||--|| APPCC_V2_LIMPIEZAS : extends
APPCC_REGISTROS_V2 ||--|| APPCC_V2_PLAGAS : extends
APPCC_REGISTROS_V2 ||--|| APPCC_V2_LAVAVAJILLAS : extends
APPCC_REGISTROS_V2 ||--|| APPCC_V2_FORMATACION : extends
```

---

# ESTADO DE VERIFICACIÓN

| Área | Estado |
|--------|----------|
| Equipos | ✅ |
| Plantillas | ✅ |
| APPCC clásico | ✅ |
| APPCC V2 | ✅ |
| Recepción | ✅ |
| Producción | ✅ |
| PCC | ✅ |
| Trazabilidad | ✅ |
| Aceites | ✅ |
| Agua | ✅ |
| Verduras | ✅ |
| Anisakis | ✅ |
| Limpiezas | ✅ |
| Plagas | ✅ |
| Lavavajillas | ✅ |
| Formación | ✅ |
| KPI APPCC | ✅ |
| Cierres mensuales | ✅ |

---

# CONCLUSIÓN

El modelo APPCC de SYMBIO es uno de los dominios más desarrollados de toda la plataforma.

No se limita a registros de temperatura.

Incluye:

```text
Recepción
↓
Producción
↓
PCC
↓
Trazabilidad
↓
Seguridad alimentaria
↓
Control documental
↓
KPI APPCC
```

integrados dentro de una única estructura de datos especializada y totalmente normalizada.