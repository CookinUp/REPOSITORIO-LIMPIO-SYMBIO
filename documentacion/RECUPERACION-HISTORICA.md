# RECUPERACION HISTORICA DE SYMBIO

Versión: Diciembre 2026

Autor: Rafa da Silva

---

# OBJETIVO

Este documento registra el proceso de reconstrucción y consolidación del repositorio principal de SYMBIO a partir de backups históricos, módulos recuperados y desarrollos dispersos en múltiples archivos ZIP.

Su finalidad es:

- Mantener trazabilidad histórica.
- Documentar la procedencia de funcionalidades recuperadas.
- Facilitar futuras auditorías.
- Consolidar una única fuente de verdad.
- Reducir dependencia de backups ZIP.

---

# SITUACIÓN DE PARTIDA

Antes de iniciar la reconstrucción existían:

- Múltiples ZIP históricos.
- Copias completas.
- Copias parciales.
- Módulos desarrollados fuera del repositorio principal.
- Funcionalidades sin trazabilidad.
- Ausencia de control de versiones consolidado.

Problemas identificados:

```text
Duplicidad de código
Versiones inconsistentes
Módulos perdidos
Falta de trazabilidad
Dependencia de backups ZIP
```

---

# PROCESO DE RECUPERACIÓN

```mermaid
flowchart LR

ZIP[ZIP Historico]

AN[Analisis]

COMP[Comparacion]

INT[Integracion]

GIT[Git]

GH[GitHub]

ZIP --> AN

AN --> COMP

COMP --> INT

INT --> GIT

GIT --> GH
```

---

# CREACIÓN DEL REPOSITORIO MAESTRO

Resultado:

```text
REPOSITORIO-LIMPIO-SYMBIO
```

Se establece como:

✅ Fuente oficial de código.

✅ Repositorio principal.

✅ Base de futuras versiones.

✅ Sustitución de ZIPs como fuente de verdad.

---

# FASE 1 - CONTRATOS

## Módulo contratos

Estado:

✅ Verificado

Recuperado:

```text
contratos.php
contrato-pdf.php
SuperAdminContratos.jsx
```

Funciones:

- Gestión contractual.
- PDFs de contratos.
- Relación cliente-licencia.

---

## IVA en contratos

Estado:

✅ Verificado

Recuperado:

- IVA configurable.
- Precio mensual.
- Precio anual.
- Firmas.
- Cláusulas adicionales.

---

# FASE 2 - IMPORTADOR OCR

## Importador OCR

Estado:

✅ Verificado

Recuperado:

```text
recipe-parser.php
recipes-v2.php
BaseRecipesPage.jsx
FichasTecnicasPage.jsx
```

Funciones:

- PDF
- DOCX
- XLSX
- OCR Imagen
- OCR PDF

---

## OCR Multi Receta

Estado:

🟡 Pendiente de auditoría funcional avanzada

Recuperado:

- Reconocimiento de múltiples recetas.
- Segmentación automática.
- Procesado OCR avanzado.

---

# FASE 3 - PRODUCTOS

## Auditoría de productos

Estado:

✅ Verificado

Recuperado:

- Auditoría de catálogo.
- Validaciones.
- Protección de borrado.

---

## Calculadora de mermas

Estado:

✅ Verificado

Recuperado:

- Coste real.
- Merma.
- Rendimiento.
- Coste neto.

---

## Historial Food Cost

Estado:

🟡 Pendiente de auditoría económica profunda

Recuperado:

- Evolución de costes.
- Historiales.
- KPIs económicos.

---

# FASE 4 - CARTAS

## Cartas por secciones

Estado:

✅ Verificado

Recuperado:

- Secciones.
- Organización avanzada.

---

## KPI Cartas

Estado:

✅ Verificado

Recuperado:

- Indicadores comerciales.
- Rentabilidad.

---

## Dashboard Cartas

Estado:

✅ Verificado

Recuperado:

- Dashboard específico.
- Analítica comercial.

---

## Guía de Sala

Estado:

✅ Verificado

Recuperado:

```text
sala-pdf.php
```

---

## Etiquetas QR

Estado:

✅ Verificado

Recuperado:

- Etiquetas QR.
- URLs públicas.
- Trazabilidad documental.

---

## PVP de Cartas

Estado:

🟡 Pendiente de revisión económica profunda

Recuperado:

- PVP.
- Rentabilidad.
- KPIs.

---

# FASE 5 - MENÚS

## Menús para Eventos

Estado:

✅ Verificado

Recuperado:

- Eventos.
- Menús especiales.

---

## Compras desde Menús

Estado:

✅ Verificado

Recuperado:

```text
shopping-list-service.php
```

---

## Producción de Menús

Estado:

✅ Verificado

Recuperado:

```text
produccion.php
```

---

## Listas de Producción

Estado:

✅ Verificado

Recuperado:

- Producción automatizada.
- Preparación operativa.

---

# FASE 6 - APPCC

## APPCC

Estado:

✅ Verificado

Recuperado:

- APPCC documental.
- Generador APPCC.
- PDFs APPCC.

---

## APPCC Registros

Estado:

✅ Verificado

Recuperado:

- Equipos.
- Registros.
- Plantillas.

---

## APPCC V2

Estado:

✅ Verificado

Recuperado:

```text
kpi.php
kpi-data.php
combined.php
registry.php
report-data.php
```

Incluye:

- KPI APPCC.
- Reporting.
- Analítica.

---

## KPI APPCC

Estado:

✅ Verificado

---

## Dashboard APPCC

Estado:

✅ Verificado

---

# FASE 7 - DASHBOARD

## Dashboard Principal

Estado:

✅ Verificado

Recuperado:

```text
HomePage.jsx
analytics.php
```

---

## Dashboard Operativas

Estado:

✅ Verificado

---

## Dashboard Cartas

Estado:

✅ Verificado

---

## Historial Food Cost Real

Estado:

✅ Verificado

Recuperado:

- Historiales avanzados.
- KPIs económicos.

---

# FASE 8 - OPERATIVAS

Estado:

✅ Verificado

Recuperado:

- Producción.
- 