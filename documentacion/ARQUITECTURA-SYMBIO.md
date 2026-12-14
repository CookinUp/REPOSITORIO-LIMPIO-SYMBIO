# ARQUITECTURA SYMBIO

Versión: Diciembre 2026

Autor: Rafa da Silva / Cookin'Up

---

# 1. VISIÓN GENERAL

SYMBIO es una plataforma SaaS de gestión gastronómica profesional diseñada para unificar en un único ecosistema todos los procesos relacionados con la gestión operativa, económica, documental y sanitaria de empresas de restauración.

La plataforma conecta productos, proveedores, recetas base, semielaborados, fichas técnicas, cartas, menús, APPCC, operativas, consultoría y análisis empresarial bajo una única fuente de datos.

Su objetivo es eliminar la duplicidad documental y permitir que toda la información fluya automáticamente entre módulos.

---

# 1.1 ARQUITECTURA FUNCIONAL DE NEGOCIO

```mermaid
flowchart TD

    SUP[Proveedores]
    P[Productos]
    R[Recetas Base]
    S[Semielaborados]
    F[Fichas Técnicas]
    C[Cartas]
    M[Menús]
    CO[Compras]
    PR[Producción]
    AP[APPCC]
    KPI[KPI y Analytics]

    SUP --> P

    P --> R
    R --> S
    S --> F

    F --> C
    F --> M

    M --> CO
    M --> PR

    P --> AP
    R --> AP
    F --> AP
    M --> AP
    PR --> AP

    C --> KPI
    M --> KPI
    AP --> KPI
    PR --> KPI

    subgraph SaaS
        U[Usuarios]
        RE[Restaurantes]
        BC[Business Clients]
        L[Licencias]
        SA[Superadmin]
    end

    RE --> U
    BC --> RE
    L --> RE
    SA --> L

    subgraph Servicios
        CHAT[Chat]
        ONB[Onboarding]
        RGPD[RGPD]
        PUSH[Push Notifications]
    end
```

## Interpretación

La información nace en Productos.

Los productos alimentan las Recetas Base.

Las recetas pueden convertirse en Semielaborados.

Los semielaborados generan Fichas Técnicas.

Las Fichas Técnicas se utilizan en Cartas y Menús.

Los Menús generan Compras y Producción.

APPCC supervisa toda la trazabilidad operativa y sanitaria.

Toda la actividad alimenta los sistemas KPI y Dashboard.

---

# 1.2 FLUJO OPERATIVO COMPLETO

```mermaid
flowchart LR

SUP[Proveedores]
ALB[Albaranes]
PROD[Productos]

REC[Recetas Base]
SEMI[Semielaborados]

FIC[Fichas Técnicas]

CAR[Cartas]
MEN[Menús]

COMP[Compras]
PRD[Producción]

APPCC[APPCC]

OPE[Operativas]

KPI[Dashboard y KPI]

SUP --> ALB
ALB --> PROD

PROD --> REC
REC --> SEMI
SEMI --> FIC

FIC --> CAR
FIC --> MEN

MEN --> COMP
MEN --> PRD

PRD --> OPE

PROD --> APPCC
FIC --> APPCC
MEN --> APPCC

APPCC --> KPI
CAR --> KPI
MEN --> KPI
OPE --> KPI
```

---

# 1.3 ARQUITECTURA SaaS

```mermaid
flowchart TD

CLIENTE[Business Client]

REST[Restaurant]

LIC[Licencia]

USR[Usuarios]

CHAT[Chat]
ONB[Onboarding]

CLIENTE --> REST

LIC --> REST

REST --> USR

USR --> CHAT

ONB --> REST

ONB --> USR
```

---

# 1.4 ARQUITECTURA TÉCNICA

```mermaid
flowchart LR

    REACT["Frontend React + Vite"]
    PHP["Backend PHP"]
    DB["MySQL"]

    REACT --> PHP
    PHP --> DB

    subgraph API Backend
        AUTH[auth]
        ACCOUNT[account]
        PRODUCTS[products]
        SUPPLIERS[suppliers]
        ALBARAN[albaran]
        RECIPES[base-recipes]
        FICHAS[fichas]
        CARTAS[cartas]
        MENUS[menus]
        SEMI[semielaborados]
        OPERATIVAS[operativas]
        APPCC[appcc]
        APPCCREG[appcc-registros]
        CONSULTORIA[consultoria]
        DASHBOARD[dashboard]
        CHAT[chat]
        ONBOARDING[onboarding]
        PUSH[push]
        USERS[users]
        RESTAURANTS[restaurants]
        CLIENTS[business-clients]
        LICENSES[licenses]
        SUPERADMIN[superadmin]
    end

    PHP --> AUTH
    PHP --> ACCOUNT
    PHP --> PRODUCTS
    PHP --> SUPPLIERS
    PHP --> ALBARAN
    PHP --> RECIPES
    PHP --> FICHAS
    PHP --> CARTAS
    PHP --> MENUS
    PHP --> SEMI
    PHP --> OPERATIVAS
    PHP --> APPCC
    PHP --> APPCCREG
    PHP --> CONSULTORIA
    PHP --> DASHBOARD
    PHP --> CHAT
    PHP --> ONBOARDING
    PHP --> PUSH
    PHP --> USERS
    PHP --> RESTAURANTS
    PHP --> CLIENTS
    PHP --> LICENSES
    PHP --> SUPERADMIN

    subgraph Plataforma
        MIGRATIONS[migrations]
        CONFIG[config]
        MIDDLEWARE[middleware]
        UTILS[utils]
    end
```

---

# 2. ARQUITECTURA TECNOLÓGICA

## Frontend

Tecnologías:

- React
- Vite
- Tailwind CSS

Responsabilidades:

- Interfaz de usuario.
- Dashboards.
- KPIs.
- Gestión documental.
- Operaciones.

---

## Backend

Tecnología:

- PHP

Responsabilidades:

- APIs.
- Persistencia.
- Seguridad.
- Generación PDF.
- Licencias.
- Multitenancy.

---

## Base de datos

Tecnología:

- MySQL

Responsabilidades:

- Productos.
- Proveedores.
- Recetas.
- Semielaborados.
- Fichas.
- Cartas.
- Menús.
- APPCC.
- Operativas.
- Usuarios.
- Licencias.

---

# 3. CAPAS DEL SISTEMA

```mermaid
flowchart TD

A[Clientes y Licencias]

B[Usuarios y Restaurantes]

C[Productos y Proveedores]

D[Recetas Base]

E[Semielaborados]

F[Fichas Técnicas]

G[Cartas y Menús]

H[Producción y Operativas]

I[APPCC]

J[KPI y Dashboard]

A --> B
B --> C
C --> D
D --> E
E --> F
F --> G
G --> H
H --> I
I --> J
```

---

# 4. MÓDULOS PRINCIPALES

## Productos

Estado:

✅ Verificado

Funciones:

- Catálogo de productos.
- Costes.
- Coste real.
- Mermas.
- Auditoría.
- Importación y exportación.

---

## Proveedores

Estado:

✅ Verificado

Funciones:

- Gestión de proveedores.
- Relación producto-proveedor.
- Importación y exportación.

---

## Albaranes

Estado:

✅ Verificado

Funciones:

- Escaneo.
- Procesado.
- Recepción de mercancías.

---

## Recetas Base

Estado:

✅ Verificado

Funciones:

- Escandallos.
- Producciones base.
- Subrecetas.
- Costes.

---

## Importador OCR

Estado:

✅ Verificado

Funciones:

- OCR PDF.
- OCR Imagen.
- DOCX.
- XLSX.
- Importación automática.

---

## Semielaborados

Estado:

✅ Verificado

Funciones:

- Agenda.
- Producción.
- Consumos.
- Mise en place.
- Producciones para cartas.

---

## Fichas Técnicas

Estado:

✅ Verificado

Funciones:

- Coste teórico.
- Coste real.
- Historial de costes.
- Food Cost.
- PVP objetivo.
- APPCC integrado.

---

## Cartas

Estado:

✅ Verificado

Funciones:

- Cartas por secciones.
- KPIs.
- Rentabilidad.
- Guía de sala.
- Etiquetas QR.

---

## Menús

Estado:

✅ Verificado

Funciones:

- Menús.
- Eventos.
- Compras automáticas.
- Producción.
- Operativas desde menú.
- Listas de producción.

---

## APPCC

Estado:

✅ Verificado

Funciones:

- APPCC documental.
- Registros APPCC.
- APPCC V2.
- KPI APPCC.
- Dashboard APPCC.
- Reporting.

---

## Operativas

Estado:

✅ Verificado

Funciones:

- Producción.
- Limpiezas.
- Procedimientos.
- Etiquetas.
- Operativas derivadas de menús.

---

## Consultoría

Estado:

✅ Verificado

Funciones:

- Auditorías.
- Facturación.
- Presupuestos.
- Visitas.
- Informes.

---

## Dashboard y KPI

Estado:

✅ Verificado

Funciones:

- Dashboard principal.
- Dashboard APPCC.
- Dashboard Cartas.
- Dashboard Operativas.
- Indicadores económicos.
- Indicadores productivos.

---

## Push Notifications

Estado:

✅ Verificado

Funciones:

- Alertas.
- Suscripciones.
- Notificaciones Push.

---

## Chat

Estado:

✅ Verificado

Funciones:

- Comunicación interna.

---

## Onboarding

Estado:

✅ Verificado

Funciones:

- Implantación inicial.
- Configuración inicial.

---

## RGPD y Cuenta

Estado:

✅ Verificado

Funciones:

- Exportación de datos.
- Eliminación de cuenta.
- Gestión de privacidad.

---

## Sistema SaaS

### Restaurantes

✅ Verificado

### Business Clients

✅ Verificado

### Licencias

✅ Verificado

### Usuarios

✅ Verificado

### Superadmin

✅ Verificado

Incluye:

- Licencias.
- Contratos.
- Facturación.
- Presupuestos.
- Clientes.
- Usuarios.

---

# 5. INFRAESTRUCTURA

## Config

Configuración global del sistema.

## Middleware

- Auth.
- CORS.
- Rate limiting.

## Utils

- JWT.
- Email.
- Helpers.
- Responses.

## Migraciones

Estado:

✅ Verificado

Funciones:

- Evolución del esquema.
- Nuevos módulos.
- Actualizaciones estructurales.

---

# 6. ESTADO ACTUAL DEL SISTEMA

Madurez funcional:

**9,5/10**

Madurez técnica:

**8/10**

Potencial comercial:

**9/10**

Estado general:

SYMBIO ha evolucionado desde una herramienta de recetas a un ERP gastronómico especializado capaz de integrar operaciones, costes, producción, APPCC, consultoría, gestión comercial y análisis empresarial dentro de una única plataforma.

---

# 7. VISIÓN ESTRATÉGICA

SYMBIO no debe entenderse como un software de recetas.

SYMBIO es un ERP gastronómico especializado capaz de conectar:

```text
Proveedor
↓
Producto
↓
Receta
↓
Semielaborado
↓
Ficha Técnica
↓
Carta
↓
Menú
↓
Compra
↓
Producción
↓
Operativas
↓
APPCC
↓
KPI
```

en una única fuente de verdad.