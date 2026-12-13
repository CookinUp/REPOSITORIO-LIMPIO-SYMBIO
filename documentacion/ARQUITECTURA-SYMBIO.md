# ARQUITECTURA SYMBIO

Versión: Diciembre 2026

Autor: Rafa da Silva / Cookin'Up

---

# 1. Visión general

SYMBIO es una plataforma SaaS de gestión gastronómica profesional diseñada para unificar en un único ecosistema todos los procesos relacionados con la gestión operativa, económica, documental y sanitaria de empresas de restauración.

La plataforma conecta productos, proveedores, recetas base, semielaborados, fichas técnicas, cartas, menús, APPCC, operativas, consultoría y análisis empresarial bajo una única fuente de datos.

Su objetivo es eliminar la duplicidad documental y permitir que toda la información fluya automáticamente entre módulos.

---

# 1.1 Arquitectura funcional de negocio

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

Los semielaborados alimentan Fichas Técnicas.

Las Fichas Técnicas generan Cartas y Menús.

Los Menús generan Compras y Producción.

Todos los procesos están supervisados por APPCC.

Toda la actividad acaba alimentando sistemas KPI y Dashboard.

---

# 1.2 Arquitectura técnica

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
- Gestión operativa

---

## Backend

Tecnología:

- PHP

Responsabilidades:

- APIs
- Persistencia
- Seguridad
- Generación PDF
- Licencias
- Multiempresa

---

## Base de datos

Tecnología:

- MySQL

Responsabilidades:

- Productos
- Proveedores
- Recetas
- Fichas
- Cartas
- Menús
- APPCC
- Usuarios
- Licencias

---

# 3. Módulos funcionales

## Productos

Estado:

✅ Verificado

Funciones:

- Catálogo de productos
- Costes
- Mermas
- Coste real
- Auditoría
- Importación
- Exportación

---

## Proveedores

Estado:

✅ Verificado

Funciones:

- Gestión de proveedores
- Importación
- Exportación
- Asociación con productos

---

## Albaranes

Estado:

✅ Verificado

Funciones:

- Recepción de mercancía
- Escaneo
- Procesado
- Integración con productos

---

## Recetas Base

Estado:

✅ Verificado

Funciones:

- Escandallos
- Producciones base
- Subrecetas
- Costes
- Conversión de recetas a productos

---

## Importador OCR

Estado:

✅ Verificado

Funciones:

- PDF
- DOCX
- XLSX
- OCR Imagen
- OCR PDF
- Recetas múltiples
- Importación automática

---

## Semielaborados

Estado:

✅ Verificado

Funciones:

- Agenda
- Producción
- Consumos
- Mise en place
- Producciones asociadas a cartas

---

## Fichas Técnicas

Estado:

✅ Verificado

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

Estado:

✅ Verificado

Funciones:

- Cartas
- Cartas por secciones
- KPI
- Guía de sala
- PDFs
- Rentabilidad
- Etiquetas QR

---

## Menús

Estado:

✅ Verificado

Funciones:

- Menús
- Eventos
- Producción
- Compras
- Costes agregados
- Listas de producción

---

## APPCC

Estado:

✅ Verificado

Funciones:

- APPCC documental
- Registros APPCC
- KPI APPCC
- Dashboard APPCC
- Trazabilidad

Incluye APPCC V2 con dashboard y reporting avanzado.

---

## Operativas

Estado:

✅ Verificado

Funciones:

- Producción
- Tareas
- Limpiezas
- Procedimientos
- Etiquetas

---

## Consultoría

Estado:

✅ Verificado

Funciones:

- Auditorías
- Informes
- Facturación
- Presupuestos
- Visitas
- Históricos

---

## Dashboards y KPI

Estado:

✅ Verificado

Funciones:

- Dashboard principal
- Dashboard cartas
- Dashboard APPCC
- Dashboard operativas
- KPI económicos
- KPI productivos

---

## Push Notifications

Estado:

✅ Verificado

Funciones:

- Alertas
- Notificaciones push
- Suscripciones
- VAPID

---

## Chat

Estado:

✅ Verificado

Funciones:

- Comunicación interna
- Seguimiento

---

## Onboarding

Estado:

✅ Verificado

Funciones:

- Alta inicial
- Configuración inicial
- Implantación

---

## RGPD y Cuenta

Estado:

✅ Verificado

Funciones:

- Exportación de datos
- Eliminación de cuenta
- Mapeo de datos personales
- Cumplimiento RGPD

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

- Licencias
- Contratos
- Facturación
- Presupuestos
- Clientes
- Usuarios

---

# 4. Infraestructura

## Config

Gestión de configuración global.

## Middleware

- Autenticación
- CORS
- Rate Limiting

## Utilidades

- JWT
- Email
- Helpers
- Respuestas API

## Migraciones

Estado:

✅ Verificado

Funciones:

- Evolución de esquema
- Actualizaciones de base de datos
- Versionado estructural

---

# 5. Estado actual del sistema

Madurez funcional:

9,5/10

Madurez técnica:

8/10

Potencial comercial:

9/10

---

# 6. Objetivo estratégico

SYMBIO no debe entenderse como un software de recetas.

SYMBIO es un ERP gastronómico especializado capaz de conectar:

Producto → Receta → Semielaborado → Ficha Técnica → Carta → Menú → Compra → Producción → APPCC → KPI

en una única fuente de verdad.