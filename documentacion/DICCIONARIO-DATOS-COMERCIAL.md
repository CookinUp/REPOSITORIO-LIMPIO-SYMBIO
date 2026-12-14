# DICCIONARIO DE DATOS COMERCIAL DE SYMBIO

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
symbio_contratos
symbio_facturas
symbio_factura_lineas
symbio_presupuestos
symbio_presupuesto_detalle

consultoria_presupuestos
consultoria_presupuesto_detalle
consultoria_facturas
consultoria_gastos
consultoria_servicios
consultoria_trabajos
consultoria_visitas
consultoria_albaranes
consultoria_albaran_lineas

payments
payment_advances
```

---

# OBJETIVO

Documentar el dominio comercial y económico de SYMBIO.

Este dominio gestiona:

- Contratos SaaS.
- Facturación SaaS.
- Presupuestos SaaS.
- Actividad de consultoría.
- Presupuestos profesionales.
- Facturación profesional.
- Visitas de consultoría.
- Servicios.
- Gastos.
- Cobros.

---

# VISIÓN GENERAL

```mermaid
flowchart TD

CLIENTE[Cliente SaaS]

LICENCIA[Licencia]

CONTRATO[Contrato]

FACTURA[Factura]

PRESUPUESTO[Presupuesto]

CLIENTE --> LICENCIA

LICENCIA --> CONTRATO

CONTRATO --> FACTURA

PRESUPUESTO --> FACTURA
```

---

# ÁREA SaaS

## Flujo Comercial SaaS

```mermaid
erDiagram

CLIENTS ||--o{ SYMBIO_CONTRATOS : signs

LICENSES ||--o{ SYMBIO_CONTRATOS : relates

CLIENTS ||--o{ SYMBIO_FACTURAS : billed

SYMBIO_FACTURAS ||--o{ SYMBIO_FACTURA_LINEAS : contains

CLIENTS ||--o{ SYMBIO_PRESUPUESTOS : receives

SYMBIO_PRESUPUESTOS ||--o{ SYMBIO_PRESUPUESTO_DETALLE : contains
```

---

# CONTRATOS SaaS

## symbio_contratos

Descripción:

Contrato comercial asociado a una licencia.

Clave primaria:

```text
id
```

Campos destacados:

```text
numero

client_id

license_id

fecha_contrato

fecha_inicio

fecha_fin

plan_nombre

precio_mensual

precio_anual

iva_porcentaje

incluye_appcc

incluye_consultoria

permanencia_meses

firmado

fecha_firma
```

Aspectos relevantes:

- Contratación SaaS.
- APPCC opcional.
- Consultoría opcional.
- Facturación vinculada.

Estado:

✅ Verificado

---

# FACTURACIÓN SaaS

## symbio_facturas

Descripción:

Facturas emitidas por SYMBIO.

Clave primaria:

```text
id
```

Campos destacados:

```text
numero

client_id

license_id

periodo_inicio

periodo_fin

subtotal

iva_importe

total

estado

fecha_pago
```

Estados:

```text
borrador
pendiente
pagada
vencida
cancelada
anulada
cerrada
```

Estado:

✅ Verificado

---

## symbio_factura_lineas

Descripción:

Detalle de líneas de factura.

Relación:

```text
factura_id
→
symbio_facturas.id
```

Campos:

```text
descripcion

cantidad

precio_unitario

subtotal
```

Estado:

✅ Verificado

---

# PRESUPUESTOS SaaS

## symbio_presupuestos

Descripción:

Propuestas económicas de SYMBIO.

Campos:

```text
numero

titulo

descripcion

fecha

validez_hasta

subtotal

iva_importe

total

estado
```

Estados:

```text
borrador
enviado
aceptado
rechazado
```

Estado:

✅ Verificado

---

## symbio_presupuesto_detalle

Descripción:

Líneas de presupuesto.

Relación:

```text
presupuesto_id
→
symbio_presupuestos.id
```

Campos:

```text
descripcion

cantidad

precio_unitario

subtotal

iva_porcentaje

total
```

Estado:

✅ Verificado

---

# ÁREA CONSULTORÍA

## Flujo Consultoría

```mermaid
erDiagram

BUSINESS_CLIENTS ||--o{ CONSULTORIA_PRESUPUESTOS : receives

CONSULTORIA_PRESUPUESTOS ||--o{ CONSULTORIA_PRESUPUESTO_DETALLE : contains

CONSULTORIA_SERVICIOS ||--o{ CONSULTORIA_TRABAJOS : generates

CONSULTORIA_TRABAJOS ||--o{ CONSULTORIA_FACTURAS : bills

CONSULTORIA_VISITAS ||--o{ CONSULTORIA_TRABAJOS : supports
```

---

# CLIENTES DE CONSULTORÍA

## business_clients

Descripción:

Clientes empresariales de consultoría.

Campos destacados:

```text
name

nif

contact_name

contact_phone

contact_email

payment_method

vat_rate
```

Estado:

✅ Verificado

---

# SERVICIOS

## consultoria_servicios

Descripción:

Catálogo de servicios.

Campos:

```text
nombre

descripcion

precio_defecto

unidad
```

Estado:

✅ Verificado

---

# PRESUPUESTOS CONSULTORÍA

## consultoria_presupuestos

Descripción:

Presupuestos de consultoría.

Campos destacados:

```text
numero

titulo

descripcion_breve

memoria_operaciones

alcance_servicio

contenido_propuesta

dias_trabajo

subtotal

iva_importe

total
```

Estados:

```text
borrador
enviado
aceptado
rechazado
cancelado
```

Estado:

✅ Verificado

---

## consultoria_presupuesto_detalle

Descripción:

Detalle económico de propuestas.

Campos:

```text
descripcion

categoria

cantidad

precio_unitario

subtotal

iva_porcentaje

total
```

Estado:

✅ Verificado

---

# TRABAJOS

## consultoria_trabajos

Descripción:

Servicios ejecutados.

Campos destacados:

```text
presupuesto_id

servicio_id

descripcion

fecha

cantidad

precio_unitario

subtotal

iva_importe

total

cobrado
```

Estado:

✅ Verificado

---

# FACTURAS CONSULTORÍA

## consultoria_facturas

Descripción:

Facturación profesional.

Campos destacados:

```text
numero

fecha

fecha_vencimiento

subtotal

iva_importe

total

estado
```

Estados:

```text
borrador
pendiente
pagada
vencida
cancelada
anulada
cerrada
```

Estado:

✅ Verificado

---

# ALBARANES CONSULTORÍA

## consultoria_albaranes

Descripción:

Albaranes de servicios.

Campos:

```text
numero

fecha

subtotal

iva_importe

total

facturado
```

Estado:

✅ Verificado

---

## consultoria_albaran_lineas

Descripción:

Detalle de albaranes.

Campos:

```text
descripcion

cantidad

precio_unitario

subtotal
```

Estado:

✅ Verificado

---

# VISITAS

## consultoria_visitas

Descripción:

Seguimiento presencial o remoto.

Campos destacados:

```text
numero

fecha_visita

hora_inicio

hora_fin

tipo_visita

personas_presentes

objetivos

conclusiones

proximos_pasos
```

Tipos:

```text
presencial
telematica
mixta
```

Estado:

✅ Verificado

---

# GASTOS

## consultoria_gastos

Descripción:

Registro de gastos.

Campos:

```text
concepto

fecha

precio_unitario

total

ticket_url
```

Estado:

✅ Verificado

---

# COBROS

## payments

Descripción:

Cobros de servicios.

Campos destacados:

```text
service_name

quantity

unit_price

subtotal

vat_amount

total

is_paid
```

Estado:

✅ Verificado

---

## payment_advances

Descripción:

Anticipos.

Campos:

```text
service_name

amount

advance_date
```

Estado:

✅ Verificado

---

# FLUJO ECONÓMICO COMPLETO

```mermaid
flowchart LR

SERVICIO[Servicio]

PRESUPUESTO[Presupuesto]

TRABAJO[Trabajo]

FACTURA[Factura]

PAGO[Cobro]

SERVICIO --> PRESUPUESTO

PRESUPUESTO --> TRABAJO

TRABAJO --> FACTURA

FACTURA --> PAGO
```

---

# KPIs COMERCIALES POSIBLES

Derivables directamente del modelo:

```text
Facturación mensual.

Facturación anual.

MRR.

ARR.

Cobros pendientes.

Presupuestos enviados.

Presupuestos aceptados.

Tasa de conversión.

Ingresos por consultoría.

Ingresos SaaS.

Ingreso medio por cliente.

Rentabilidad por servicio.
```

---

# RESUMEN DE TABLAS

## SaaS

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

## Consultoría

```text
consultoria_servicios

consultoria_presupuestos
consultoria_presupuesto_detalle

consultoria_facturas

consultoria_albaranes
consultoria_albaran_lineas

consultoria_trabajos

consultoria_visitas

consultoria_gastos
```

Estado:

✅ Verificado

---

## Cobros

```text
payments
payment_advances
```

Estado:

✅ Verificado

---

# CONCLUSIÓN

El dominio comercial de SYMBIO está compuesto por dos áreas claramente diferenciadas:

```text
1. SaaS

Contratos
Licencias
Presupuestos
Facturas

2. Consultoría

Servicios
Presupuestos
Trabajos
Visitas
Facturas
Gastos
Cobros
```

La estructura permite controlar tanto el negocio SaaS de SYMBIO como la actividad profesional de consultoría gastronómica desde la misma plataforma.