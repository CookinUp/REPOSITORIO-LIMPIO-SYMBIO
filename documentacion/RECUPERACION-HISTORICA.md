# RECUPERACION HISTORICA DE SYMBIO

Versión: Diciembre 2026

Autor: Rafa da Silva

---

# OBJETIVO

Este documento registra el proceso de reconstrucción del repositorio principal de SYMBIO a partir de múltiples copias históricas almacenadas en archivos ZIP, desarrollos parciales y módulos recuperados.

Su finalidad es:

- Mantener trazabilidad histórica.
- Documentar la procedencia de funcionalidades recuperadas.
- Facilitar futuras auditorías técnicas.
- Identificar módulos pendientes de validación.
- Crear una línea temporal de evolución del producto.

---

# SITUACIÓN DE PARTIDA

Antes de esta reconstrucción existían:

- Múltiples copias ZIP.
- Backups parciales.
- Backups completos.
- Módulos desarrollados fuera del repositorio principal.
- Funcionalidades sin trazabilidad.
- Ausencia de una fuente única de verdad.

Como parte del proceso se crea:

```text
REPOSITORIO-LIMPIO-SYMBIO
```

que pasa a convertirse en la fuente oficial del proyecto.

---

# METODOLOGÍA DE RECUPERACIÓN

Para cada ZIP se siguió el siguiente proceso:

```mermaid
flowchart LR

ZIP[ZIP Historico]
A[Analisis]
B[Comparacion]
C[Integracion]
D[Commit]
E[GitHub]

ZIP --> A
A --> B
B --> C
C --> D
D --> E
```

---

# FASE 1 - CONTRATOS

## Contratos

Estado:

✅ Verificado

Recuperado:

```text
contratos.php
contrato-pdf.php
SuperAdminContratos.jsx
```

Funciones:

- Gestión de contratos.
- PDF contractual.
- Vinculación de clientes.

---

## Contratos + IVA

Estado:

✅ Verificado

Recuperado:

- IVA configurable.
- Cálculo mensual.
- Cálculo anual.
- Firma.
- Clausulado ampliado.

---

# FASE 2 - IMPORTADOR OCR

## Motor OCR

Estado:

✅ Verificado

Recuperado:

```text
recipe-parser.php
recipes-v2.php
```

Funciones:

- PDF
- DOCX
- XLSX
- OCR Imagen
- OCR PDF

---

## Integración con recetas base

Estado:

✅ Verificado

Recuperado:

```text
BaseRecipesPage.jsx
```

---

## Integración con fichas técnicas

Estado:

✅ Verificado

Recuperado:

```text
FichasTecnicasPage.jsx
```

---

## OCR Multi Receta

Estado:

🟡 Pendiente de auditoría funcional avanzada

Recuperado:

- OCR múltiple.
- Segmentación automática.
- Procesado de varias recetas.

---

# FASE 3 - PRODUCTOS

## Auditoría de productos

Estado:

✅ Verificado

Recuperado:

- Auditoría.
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

## Historial de Food Cost

Estado:

🟡 Pendiente de auditoría económica profunda

Recuperado:

- Historial.
- Evolución de costes.
- KPIs económicos.

---

# FASE 4 - CARTAS

## Cartas por secciones

Estado:

✅ Verificado

Recuperado:

```text
cartas/secciones.php
```

---

## KPI Cartas

Estado:

✅ Verificado

Funciones:

- Rentabilidad.
- Indicadores comerciales.
- Métricas.

---

## Dashboard Cartas

Estado:

✅ Verificado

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

- Etiquetado QR.
- Etiquetas públicas.

---

## PVP Cartas

Estado:

🟡 Pendiente de auditoría económica detallada

Recuperado:

- PVP.
- Rentabilidad.
- Costes.

---

# FASE 5 - MENÚS

## Menús Eventos

Estado:

✅ Verificado

Recuperado:

- Menús para eventos.
- Producción asociada.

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

## Listas de producción

Estado:

✅ Verificado

---

# FASE 6 - APPCC

## APPCC

Estado:

✅ Verificado

Recuperado:

- Módulos APPCC.
- Generador.
- PDFs.

---

## APPCC Registros

Estado:

✅ Verificado

Recuperado:

- Equipos.
- Plantillas.
- Registros.

---

## APPCC V2

Estado:

✅ Verificado

Recuperado:

```text
combined.php
kpi-data.php
kpi.php
registry.php
report-data.php
```

---

## KPI APPCC

Estado:

✅ Verificado

---

## Dashboard APPCC

Estado:

✅ Verificado

---

# FASE 7 - DASHBOARDS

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

# FASE 8 - OPERATIVAS

Estado:

✅ Verificado

Recuperado:

- Producción.
- Limpiezas.
- Procedimientos.
- Etiquetas.
- Tareas.

---

# FASE 9 - SEMIELABORADOS

Estado:

✅ Verificado

Recuperado:

- Agenda.
- Consumos.
- Producciones.
- Mise en place.

---

# FASE 10 - INFRAESTRUCTURA

## Suppliers API

Estado:

✅ Verificado

Importancia:

⭐⭐⭐⭐⭐ Crítica

Módulo recuperado que no existía en otras copias disponibles.

---

## Chat

Estado:

✅ Verificado

Recuperado:

```text
api/chat/
ChatPage.jsx
```

---

## Onboarding

Estado:

✅ Verificado

Recuperado:

```text
api/onboarding/
OnboardingWizard.jsx
```

---

## Push Notifications

Estado:

✅ Verificado

Recuperado:

```text
api/push/
```

---

## Sidebar

Estado:

✅ Verificado

Recuperado.

---

## RGPD

Estado:

✅ Verificado

Recuperado:

```text
api/account/
```

Funciones:

- Exportar datos.
- Eliminar cuenta.
- Mapeado datos personales.

---

## Licencias

Estado:

✅ Verificado

Recuperado y corregido.

---

# FASE 11 - REORGANIZACIÓN

Estado:

✅ Verificado

Acciones realizadas:

- Separación de ZIP históricos.
- Creación de repositorio limpio.
- GitHub como fuente oficial.
- Historial Git consolidado.

---

# RESUMEN DE ESTADO

## Módulos Verificados

```text
Contratos
Importador OCR
Productos
Proveedores
Albaranes
Semielaborados
Cartas
Menús
APPCC
APPCC V2
Dashboard
Operativas
Chat
Onboarding
RGPD
Licencias
Push Notifications
Suppliers API
```

---

## Pendientes de Auditoría Funcional Profunda

```text
OCR Multi Receta
Food Cost Real
Historial de Costes
PVP Cartas
```

---

# RESULTADO

```mermaid
flowchart TD

ZIPS[Backups Historicos]
REC[Recuperacion]
GIT[Repositorio Limpio]
GH[GitHub]

ZIPS --> REC
REC --> GIT
GIT --> GH
```

La reconstrucción permitió consolidar una versión estable de SYMBIO basada en una única fuente de verdad controlada mediante Git y GitHub.

El repositorio principal pasa a ser:

```text
REPOSITORIO-LIMPIO-SYMBIO
```

y sustituye definitivamente a los backups ZIP como mecanismo principal de evolución del proyecto.