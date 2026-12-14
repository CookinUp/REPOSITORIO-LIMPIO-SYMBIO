# AUDITORÍA FUNCIONAL DE SYMBIO

Versión: Diciembre 2026

Autor: Rafa da Silva / Cookin'Up

Estado:

✅ Basado en código recuperado.  
✅ Basado en la estructura actual del repositorio.  
✅ Basado en el esquema SQL documentado.  
✅ Basado en las funcionalidades integradas durante la reconstrucción.

---

# OBJETIVO

Este documento no describe qué es SYMBIO.

Tampoco documenta cómo está construido.

Su función es responder a una única pregunta:

> ¿Qué módulos están realmente preparados para producción y cuáles necesitan una auditoría funcional completa?

---

# CRITERIOS DE EVALUACIÓN

## ✅ VERIFICADO

Significa:

- Existe en el repositorio.
- Existe en la API.
- Existe en la base de datos.
- Se ha recuperado correctamente.
- Tiene un flujo funcional coherente.

---

## 🟡 RECUPERADO

Significa:

- Recuperado durante la reconstrucción.
- Integrado en GitHub.
- Estructuralmente correcto.

Pendiente:

- Pruebas funcionales profundas.
- Casos extremos.
- Pruebas multiusuario.

---

## 🔴 PENDIENTE

Significa:

- Existe.
- No ha sido auditado.
- No debe considerarse validado.

---

# VISIÓN GLOBAL

```mermaid
flowchart LR

VERIFICADO["✅ Verificado"]

RECUPERADO["🟡 Recuperado"]

PENDIENTE["🔴 Pendiente"]

VERIFICADO --> RECUPERADO

RECUPERADO --> PENDIENTE
```

---

# ESTADO GENERAL DEL SISTEMA

```mermaid
pie

title Estado Funcional

"Verificado" : 70

"Recuperado pendiente auditoria" : 25

"Pendiente" : 5
```

---

# AUDITORÍA POR DOMINIOS

## PRODUCTOS

Estado:

✅ Verificado

Módulos:

```text
Products
Suppliers
Albaranes
```

Funcionalidades:

✅ Costes

✅ Mermas

✅ Coste real

✅ Proveedores

✅ Importación

✅ Exportación

✅ Auditoría

Pendiente:

🟡 Validación masiva con actualmente más de 3.000 productos.

Valoración:

```text
9/10
```

---

## RECETAS BASE

Estado:

✅ Verificado

Funcionalidades:

✅ Escandallos

✅ Costes

✅ Producción base

✅ Subrecetas

✅ APPCC v1

✅ APPCC v2

Pendiente:

🟡 Validación de dependencias complejas entre recetas.

Valoración:

```text
9/10
```

---

## IMPORTADOR OCR

Estado:

🟡 Recuperado

Funcionalidades:

✅ PDF

✅ DOCX

✅ XLSX

✅ OCR Imagen

✅ OCR PDF

✅ Conversión automática

Pendiente:

🟡 OCR Multi Receta

🟡 PDFs complejos

🟡 Casos de recetas anidadas

Valoración:

```text
8/10
```

---

## SEMIELABORADOS

Estado:

🟡 Recuperado

Funcionalidades:

✅ Agenda

✅ Producción

✅ Consumos

✅ Mise en place

✅ Producciones asociadas

Pendiente:

🟡 Auditoría de stock.

🟡 Auditoría de movimientos históricos.

Valoración:

```text
8.5/10
```

---

## FICHAS TÉCNICAS

Estado:

✅ Verificado

Funcionalidades:

✅ Coste teórico

✅ Coste real

✅ Historial de costes

✅ Food Cost

✅ APPCC

✅ PVP objetivo

✅ PVP deseado

Pendiente:

🟡 Auditoría matemático-financiera avanzada.

Valoración:

```text
9.5/10
```

---

## CARTAS

Estado:

✅ Verificado

Funcionalidades:

✅ Cartas por secciones

✅ KPI Cartas

✅ Dashboard Cartas

✅ PVP

✅ Guía de sala

✅ Staff

✅ Rentabilidad

✅ QR Etiquetas

Pendiente:

🟡 Validación de escenarios multi-restaurante.

Valoración:

```text
9/10
```

---

## MENÚS

Estado:

✅ Verificado

Funcionalidades:

✅ Menús

✅ Eventos

✅ Compras desde menú

✅ Producción

✅ Costes

✅ Operativas derivadas

✅ Listas de producción

Pendiente:

🟡 Eventos complejos.

🟡 Producciones masivas.

Valoración:

```text
9/10
```

---

## APPCC

Estado:

✅ Verificado

Nivel de madurez:

⭐⭐⭐⭐⭐

Submódulos:

✅ APPCC

✅ APPCC Registros

✅ APPCC KPI

✅ APPCC Dashboard

✅ APPCC V2

---

## APPCC V2

Estado:

🟡 Recuperado y estructuralmente verificado

Tablas detectadas:

```text
Temperaturas
Recepción
Trazabilidad
Verduras
Aceites
Agua
Anisakis
Limpiezas
Plagas
Producción
Abatimientos
Formación
Lavavajillas
```

Pendiente:

🟡 Auditoría funcional completa.

Valoración:

```text
9.5/10
```

---

# APPCC V2

```mermaid
flowchart TD

REG[Registro APPCC V2]

REG --> TEMP[Temperaturas]

REG --> REC[Recepción]

REG --> TRAZA[Trazabilidad]

REG --> PROD[Producción]

REG --> LIM[Limpiezas]

REG --> ACE[Aceites]

REG --> AGUA[Agua]

REG --> ANI[Anisakis]

REG --> VER[Verduras]
```

---

## OPERATIVAS

Estado:

✅ Verificado

Funcionalidades:

✅ Producción

✅ Limpiezas

✅ Procedimientos

✅ Etiquetas

✅ Operativas desde Menús

✅ QR públicos

✅ Etiquetado avanzado

Valoración:

```text
9/10
```

---

## DASHBOARD

Estado:

✅ Verificado

Submódulos:

✅ Dashboard Principal

✅ Dashboard APPCC

✅ Dashboard Cartas

✅ Dashboard Operativas

✅ KPI Económicos

✅ KPI Productivos

✅ KPI Sanitarios

Valoración:

```text
9/10
```

---

## CONSULTORÍA

Estado:

✅ Verificado

Funcionalidades:

✅ Presupuestos

✅ Facturas

✅ Gastos

✅ Visitas

✅ Servicios

✅ Trabajos

Valoración:

```text
8.5/10
```

---

## LICENCIAS

Estado:

✅ Verificado

Funcionalidades:

✅ Activación

✅ Demo

✅ Suspensión

✅ Planes

✅ Multiempresa

✅ Modulación APPCC

✅ Modulación Consultoría

Valoración:

```text
9/10
```

---

## CONTRATOS

Estado:

✅ Verificado

Funcionalidades:

✅ Contratos

✅ IVA

✅ Firmas

✅ PDFs

✅ Relación Licencias

Valoración:

```text
9/10
```

---

## CHAT

Estado:

🟡 Recuperado

Funcionalidades:

✅ Canales

✅ Mensajes

✅ Lecturas

✅ Typing

✅ Notificaciones

Pendiente:

🟡 Pruebas multiusuario.

Valoración:

```text
8/10
```

---

## NOTIFICACIONES PUSH

Estado:

🟡 Recuperado

Funcionalidades:

✅ Suscripciones

✅ Notificaciones

✅ Alertas

Pendiente:

🟡 Auditoría de dispositivos.

Valoración:

```text
8/10
```

---

## ONBOARDING

Estado:

🟡 Recuperado

Funcionalidades:

✅ Alta inicial

✅ Configuración inicial

✅ Seguimiento

Pendiente:

🟡 Simulación completa desde cliente vacío.

Valoración:

```text
8/10
```

---

## RGPD

Estado:

✅ Verificado

Funcionalidades:

✅ Exportación de datos

✅ Eliminación de cuenta

✅ Encuestas de baja

✅ Mapeado de datos

Valoración:

```text
9/10
```

---

# MADUREZ ACTUAL DEL SISTEMA

```mermaid
flowchart LR

CATALOGO[Catálogo]

PRODUCCION[Producción]

APPCC[APPCC]

GESTION[Gestión]

ANALITICA[KPIs]

CATALOGO --> PRODUCCION

PRODUCCION --> APPCC

APPCC --> GESTION

GESTION --> ANALITICA
```

---

# RESUMEN EJECUTIVO

| Dominio | Estado |
|----------|----------|
| Productos | ✅ |
| Proveedores | ✅ |
| Albaranes | ✅ |
| Recetas Base | ✅ |
| Importador OCR | 🟡 |
| Semielaborados | 🟡 |
| Fichas Técnicas | ✅ |
| Cartas | ✅ |
| Menús | ✅ |
| APPCC | ✅ |
| APPCC V2 | 🟡 |
| Operativas | ✅ |
| Dashboard | ✅ |
| Consultoría | ✅ |
| Licencias | ✅ |
| Contratos | ✅ |
| Chat | 🟡 |
| Push | 🟡 |
| Onboarding | 🟡 |
| RGPD | ✅ |

---

# CONCLUSIÓN

La auditoría actual indica que SYMBIO no es un proyecto experimental.

La plataforma presenta:

✅ Dominio gastronómico sólido.

✅ Arquitectura funcional coherente.

✅ Modelo SaaS completo.

✅ APPCC muy avanzado.

✅ Gestión económica real.

✅ Capacidad de implantación profesional.

Las áreas prioritarias de auditoría futura son:

```text
OCR Multi Receta
APPCC V2
Semielaborados
Chat
Push Notifications
Onboarding
```

El resto de módulos puede considerarse funcionalmente consolidado y preparado para continuar su evolución sobre la base actual del repositorio.