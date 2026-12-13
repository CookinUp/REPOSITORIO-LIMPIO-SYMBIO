# RECUPERACION HISTORICA DE SYMBIO

Versión: Diciembre 2026

Autor: Rafa da Silva

---

# Objetivo

Este documento registra las funcionalidades recuperadas durante la reconstrucción del repositorio principal de SYMBIO a partir de backups históricos y desarrollos almacenados en archivos ZIP.

La finalidad es:

- Mantener trazabilidad histórica.
- Evitar pérdidas funcionales.
- Documentar la procedencia de módulos recuperados.
- Facilitar futuras auditorías técnicas.
- Reducir la dependencia de copias ZIP dispersas.

---

# Situación inicial

Antes de esta reconstrucción existían:

- Múltiples copias ZIP.
- Versiones parciales.
- Versiones especializadas.
- Funcionalidades sin trazabilidad.
- Riesgo de pérdida de código.

Se decide crear un repositorio maestro:

```text
REPOSITORIO-LIMPIO-SYMBIO
```

como fuente única de verdad.

---

# FASE 1 - RECUPERACIÓN DE FUNCIONALIDADES PRINCIPALES

## Guía de Sala

Recuperado:

```text
cartas/sala-pdf.php
```

Funcionalidad:

- PDF de sala.
- Soporte para guía operativa de servicio.

Estado:

✅ Integrado.

---

## Contratos

Recuperado:

```text
superadmin/contratos.php
superadmin/contrato-pdf.php
src/pages/superadmin/SuperAdminContratos.jsx
```

Funcionalidad:

- Gestión de contratos.
- Generación PDF.
- Administración de clientes.

Estado:

✅ Integrado.

---

## Contratos + IVA

Evolución posterior del módulo de contratos.

Recuperado:

- IVA configurable.
- Costes mensuales.
- Costes anuales.
- Firmas.
- Cláusulas.

Estado:

✅ Integrado.

---

# FASE 2 - IMPORTADOR OCR

## Importador completo

Recuperado:

```text
recipes-v2.php
recipe-parser.php
BaseRecipesPage.jsx
FichasTecnicasPage.jsx
```

Funcionalidad:

- Importación PDF.
- Importación DOCX.
- Importación XLSX.
- OCR de imágenes.
- OCR de recetas.

Estado:

✅ Integrado.

---

## OCR Multi Receta

Evolución posterior.

Recuperado:

- Detección de múltiples recetas.
- Separación automática.
- OCR avanzado.

Estado:

✅ Integrado.

---

# FASE 3 - COSTES Y PRODUCTOS

## Auditoría de productos

Recuperado:

- Auditoría de catálogo.
- Protección de borrado.
- Relación con recetas y fichas.

Estado:

✅ Integrado.

---

## Calculadora de mermas

Recuperado:

- Coste real.
- Porcentaje de merma.
- Rendimiento.
- Coste neto.

Estado:

✅ Integrado.

---

## Historial de costes

Recuperado:

- Evolución de costes.
- Históricos.
- Comparativas.

Estado:

✅ Integrado.

---

## Food Cost Real

Recuperado:

- FC real.
- KPIs económicos.
- Seguimiento histórico.

Estado:

✅ Integrado.

---

# FASE 4 - CARTAS

## Cartas por secciones

Recuperado:

- Estructuración avanzada de cartas.

Estado:

✅ Integrado.

---

## PVP de cartas

Recuperado:

- Rentabilidad.
- PVP.
- KPIs.

Estado:

✅ Integrado.

---

## KPI de cartas

Recuperado:

- Métricas comerciales.
- Indicadores de rentabilidad.

Estado:

✅ Integrado.

---

## Dashboard de cartas

Recuperado:

- Dashboard específico.
- Analítica comercial.

Estado:

✅ Integrado.

---

## QR y documentación de sala

Recuperado:

- Etiquetas QR.
- PDFs de sala.

Estado:

✅ Integrado.

---

# FASE 5 - MENÚS Y EVENTOS

## Menús de eventos

Recuperado:

- Gestión de eventos.
- Composición de menús.

Estado:

✅ Integrado.

---

## Compras desde menús

Recuperado:

- Generación automática de compras.

Estado:

✅ Integrado.

---

## Producción de menús

Recuperado:

- Listas de producción.
- Planificación.

Estado:

✅ Integrado.

---

# FASE 6 - APPCC

## APPCC

Recuperado:

- Registros.
- Control APPCC.

Estado:

✅ Integrado.

---

## KPI APPCC

Recuperado:

- Indicadores de cumplimiento.
- Dashboard sanitario.

Estado:

✅ Integrado.

---

## Dashboard APPCC

Recuperado:

- Seguimiento APPCC.
- Analítica.

Estado:

✅ Integrado.

---

# FASE 7 - DASHBOARD Y OPERATIVAS

## Dashboard principal

Recuperado:

- KPIs globales.
- Indicadores generales.

Estado:

✅ Integrado.

---

## Dashboard operativas

Recuperado:

- Producción.
- Operaciones.

Estado:

✅ Integrado.

---

## Sidebar

Recuperado:

- Navegación unificada.

Estado:

✅ Integrado.

---

# FASE 8 - INFRAESTRUCTURA

## API Suppliers

Recuperado:

```text
suppliers/
```

Estado:

✅ Integrado.

Importancia:

Crítica.

Es una de las APIs recuperadas que no existían en otras copias disponibles.

---

## Chat

Recuperado.

Estado:

✅ Integrado.

---

## Onboarding

Recuperado.

Estado:

✅ Integrado.

---

## Sistema de licencias

Recuperado y corregido.

Estado:

✅ Integrado.

---

## RGPD

Recuperado:

- Eliminación de cuentas.
- Exportación de datos.
- Mapeado de datos personales.

Estado:

✅ Integrado.

---

# FASE 9 - REORGANIZACIÓN DEL PROYECTO

Se establece:

```text
REPOSITORIO-LIMPIO-SYMBIO
```

como repositorio principal.

Se separan:

```text
Repositorio
Backups ZIP
Documentación
```

Se elimina la dependencia operativa de archivos ZIP como fuente de verdad.

---

# RESULTADO

Se consolida una primera versión estable del repositorio maestro de SYMBIO.

Objetivos logrados:

✅ Recuperación funcional.

✅ Recuperación de backend.

✅ Recuperación de frontend.

✅ Recuperación de APPCC.

✅ Recuperación de dashboards.

✅ Recuperación de menús.

✅ Recuperación de importación OCR.

✅ Recuperación de sistemas económicos.

✅ Recuperación de SaaS y licencias.

✅ Historial Git consolidado.

---

# Estado actual

Fuente oficial:

```text
REPOSITORIO-LIMPIO-SYMBIO
```

Sistema de control de versiones:

```text
Git + GitHub
```

Objetivo futuro:

Continuar la evolución de SYMBIO sobre una única base de código documentada y controlada.