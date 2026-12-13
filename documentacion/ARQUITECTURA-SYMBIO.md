# ARQUITECTURA SYMBIO

Versión: Diciembre 2026

Autor: Rafa da Silva / Cookin'Up

---

# 1. Visión general

SYMBIO es una plataforma SaaS de gestión gastronómica profesional diseñada para unificar en un único ecosistema todos los procesos relacionados con la gestión operativa, económica, documental y sanitaria de empresas de restauración.

La plataforma conecta productos, recetas, fichas técnicas, cartas, menús, APPCC, operativas, consultoría y analítica empresarial bajo una única fuente de datos.

Su objetivo es eliminar la duplicidad documental y permitir que toda la información fluya automáticamente entre módulos.

---

# 1.1 Arquitectura funcional de negocio

```mermaid
flowchart TD

    P[Productos]
    R[Recetas Base]
    F[Fichas Técnicas]
    C[Cartas]
    M[Menús]
    CO[Compras]
    PR[Producción]
    AP[APPCC]
    KP[KPI y Analytics]

    P --> R
    R --> F
    F --> C
    F --> M
    M --> CO
    M --> PR

    P --> AP
    R --> AP
    F --> AP
    M --> AP
    PR --> AP

    C --> KP
    M --> KP
    AP --> KP
    PR --> KP

    subgraph SaaS
        U[Usuarios]
        L[Licencias]
        RE[Restaurantes]
        BC[Business Clients]
        SA[Superadmin]
    end

    U --> P
    U --> R
    U --> F
    U --> C
    U --> M

    RE --> U
    BC --> RE
    L --> RE
    SA --> L

    subgraph Consultoría
        CONS[Consultoría]
    end

    CONS --> KP
    CONS --> C
    CONS --> M
    CONS --> F
```

## Interpretación

La información nace en Productos.

Los productos alimentan las Recetas Base.

Las recetas generan Fichas Técnicas.

Las Fichas Técnicas alimentan Cartas y Menús.

Los Menús generan Compras y Producción.

Todos los procesos están supervisados por APPCC.

Toda la actividad acaba alimentando el sistema de KPIs y Dashboard.

---

# 1.2 Arquitectura técnica

```mermaid
flowchart LR

    React["Frontend React + Vite"]
    PHP["Backend PHP"]
    DB["MySQL"]

    React --> PHP
    PHP --> DB

    subgraph Backend
        PRODUCTS[products]
        RECIPES[base-recipes]
        FICHAS[fichas]
        CARTAS[cartas]
        MENUS[menus]
        APPCC[appcc]
        APPCCREG[appcc-registros]
        OPERATIVAS[operativas]
        CONSULTORIA[consultoria]
        BUSINESS[business-clients]
        RESTAURANTS[restaurants]
        USERS[users]
        LICENSES[licenses]
        SUPERADMIN[superadmin]
        AUTH[auth]
    end

    PHP --> PRODUCTS
    PHP --> RECIPES
    PHP --> FICHAS
    PHP --> CARTAS
    PHP --> MENUS
    PHP --> APPCC
    PHP --> APPCCREG
    PHP --> OPERATIVAS
    PHP --> CONSULTORIA
    PHP --> BUSINESS
    PHP --> RESTAURANTS
    PHP --> USERS
    PHP --> LICENSES
    PHP --> SUPERADMIN
    PHP --> AUTH

    PRODUCTS --> DB
    RECIPES --> DB
    FICHAS --> DB
    CARTAS --> DB
    MENUS --> DB
    APPCC --> DB
    APPCCREG --> DB
    OPERATIVAS --> DB
    CONSULTORIA --> DB
    BUSINESS --> DB
    RESTAURANTS --> DB
    USERS --> DB
    LICENSES --> DB
    SUPERADMIN --> DB
```

---

# 2. Arquitectura tecnológica

## Frontend

Tecnologías:

- React
- Vite
- Tailwind CSS

Responsabilidades:

- Interfaz de usuario
- Dashboards
- KPIs
- Gestión documental
- Herramientas operativas

---

## Backend

Tecnología:

- PHP

Responsabilidades:

- APIs
- Seguridad
- Persistencia
- Generación PDF
- Gestión multiempresa
- Gestión de licencias

---

## Base de datos

Tecnología:

- MySQL

Responsabilidades:

- Productos
- Recetas
- Fichas técnicas
- Cartas
- Menús
- APPCC
- Usuarios
- Licencias

---

# 3. Módulos funcionales

## Productos

Funciones:

- Gestión de ingredientes
- Formatos de compra
- Costes
- Mermas
- Coste real
- Auditoría de productos
- Gestión de proveedores

---

## Recetas Base

Funciones:

- Escandallos
- Producción base
- Subrecetas
- Costes
- Importador OCR

---

## Fichas Técnicas

Funciones:

- Coste teórico
- Coste real
- Historial de costes
- Food Cost real
- PVP objetivo
- APPCC integrado
- Complejidad operativa

---

## Cartas

Funciones:

- Gestión de cartas
- Cartas por secciones
- KPI de cartas
- PVP
- Rentabilidad
- PDFs
- Guía de sala
- Etiquetas QR

---

## Menús

Funciones:

- Menús degustación
- Menús eventos
- Compras automáticas
- Producción
- Costes agregados
- Listas de producción

---

## APPCC

Funciones:

- Plan APPCC
- Registros APPCC
- Control sanitario
- KPI APPCC
- Trazabilidad

---

## Operativas

Funciones:

- Producción
- Tareas
- Procedimientos
- Checklists
- Seguimiento operativo

---

## Consultoría

Funciones:

- Auditorías
- Informes
- Seguimiento de clientes
- Herramientas de consultoría

---

# 4. Sistema SaaS

## Restaurantes

- Gestión multi-restaurante
- Separación de datos
- Configuración individual

## Business Clients

- Gestión empresarial
- Datos fiscales
- Relación comercial

## Licencias

- Activación
- Validación
- Control de acceso
- Planes

## Usuarios

- Roles
- Permisos
- Control de acceso

## Superadmin

- Gestión global
- Licencias
- Contratos
- Clientes
- Supervisión del sistema

---

# 5. Sistemas avanzados

## Dashboard Principal

Incluye:

- KPI APPCC
- KPI Operativas
- KPI Cartas
- Costes
- Producción
- Actividad de usuarios

---

## Historial de Costes

Incluye:

- Evolución de precios
- Evolución Food Cost
- Historial económico

---

## Importador OCR

Incluye:

- PDF
- DOCX
- XLSX
- Imágenes
- OCR
- Reconocimiento de recetas múltiples

---

# 6. Funcionalidades recuperadas durante la reconstrucción

- Contratos
- IVA en contratos
- Importador OCR
- Food Cost real
- Historial de costes
- Dashboard APPCC
- KPI APPCC
- Dashboard Operativas
- Dashboard Cartas
- KPI Cartas
- Menús para Eventos
- Compras desde Menús
- Producción de Menús
- Auditoría de Productos
- Calculadora de Mermas
- API Suppliers
- Chat
- Onboarding
- RGPD
- Sistema de Licencias
- Sidebar unificado

---

# 7. Estado actual del sistema

Madurez funcional estimada:

9/10

Madurez técnica estimada:

7/10

Potencial comercial estimado:

9/10

Estado general:

SYMBIO ha evolucionado desde una herramienta de recetas a un ERP gastronómico especializado capaz de integrar operaciones, producción, APPCC, consultoría, gestión económica y análisis empresarial bajo una misma plataforma SaaS.

---

# 8. Objetivo estratégico

SYMBIO no debe entenderse como un software de recetas.

SYMBIO es un ERP gastronómico integral especializado para restauración capaz de conectar:

Producto → Receta → Ficha → Carta → Menú → Compra → Producción → APPCC → KPI

en una única fuente de verdad.

---

# 9. Diagramas
```mermaid

# 9.1 Arquitectura funcional de negocio

flowchart TD

    P[Productos]
    R[Recetas Base]
    F[Fichas Técnicas]
    C[Cartas]
    M[Menús]
    CO[Compras]
    PR[Producción]
    AP[APPCC]
    KP[KPI y Analytics]

    P --> R
    R --> F
    F --> C
    F --> M
    M --> CO
    M --> PR

    P --> AP
    R --> AP
    F --> AP
    M --> AP
    PR --> AP

    C --> KP
    M --> KP
    AP --> KP
    PR --> KP

    subgraph SaaS
        U[Usuarios]
        L[Licencias]
        RE[Restaurantes]
        BC[Business Clients]
        SA[Superadmin]
    end

    U --> P
    U --> R
    U --> F
    U --> C
    U --> M

    RE --> U
    BC --> RE
    L --> RE
    SA --> L

    subgraph Consultoría
        CONS[Consultoría]
    end

    CONS --> KP
    CONS --> C
    CONS --> M
    CONS --> F
    ![alt text](image-1.png)

# 9.2 ARQUITECTURA TÉCNICA

flowchart LR

    React["Frontend React + Vite"]
    PHP["Backend PHP"]
    DB["MySQL"]

    React --> PHP
    PHP --> DB

    subgraph Backend
        PRODUCTS[products]
        RECIPES[base-recipes]
        FICHAS[fichas]
        CARTAS[cartas]
        MENUS[menus]
        APPCC[appcc]
        APPCCREG[appcc-registros]
        OPERATIVAS[operativas]
        CONSULTORIA[consultoria]
        BUSINESS[business-clients]
        RESTAURANTS[restaurants]
        USERS[users]
        LICENSES[licenses]
        SUPERADMIN[superadmin]
        AUTH[auth]
    end

    PHP --> PRODUCTS
    PHP --> RECIPES
    PHP --> FICHAS
    PHP --> CARTAS
    PHP --> MENUS
    PHP --> APPCC
    PHP --> APPCCREG
    PHP --> OPERATIVAS
    PHP --> CONSULTORIA
    PHP --> BUSINESS
    PHP --> RESTAURANTS
    PHP --> USERS
    PHP --> LICENSES
    PHP --> SUPERADMIN
    PHP --> AUTH

    PRODUCTS --> DB
    RECIPES --> DB
    FICHAS --> DB
    CARTAS --> DB
    MENUS --> DB
    APPCC --> DB
    APPCCREG --> DB
    OPERATIVAS --> DB
    CONSULTORIA --> DB
    BUSINESS --> DB
    RESTAURANTS --> DB
    USERS --> DB
    LICENSES --> DB
    SUPERADMIN --> DB
![alt text](image-2.png)
```
---