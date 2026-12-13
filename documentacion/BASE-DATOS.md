# BASE DE DATOS DE SYMBIO

Versión: Diciembre 2026

Autor: Rafa da Silva / Cookin'Up

---

# Introducción

Este documento describe el modelo lógico de datos de SYMBIO.

No representa todavía el esquema físico completo de MySQL.

Su objetivo es documentar las entidades principales del sistema y las relaciones entre ellas.

---

# DIAGRAMA GENERAL

```mermaid
flowchart TD

    BC[Business Client]
    RE[Restaurante]
    U[Usuario]

    SUP[Proveedor]
    P[Producto]

    R[Receta Base]
    S[Semielaborado]
    F[Ficha Técnica]

    C[Carta]
    M[Menú]

    AP[APPCC]
    OP[Operativas]

    KPI[Dashboard y KPI]

    BC --> RE
    RE --> U

    SUP --> P

    P --> R
    R --> S
    S --> F

    F --> C
    F --> M

    P --> AP
    F --> AP
    M --> AP

    M --> OP

    C --> KPI
    M --> KPI
    AP --> KPI
    OP --> KPI
```

---

# ENTIDADES PRINCIPALES

## BUSINESS CLIENT

Representa la empresa cliente de SYMBIO.

Relaciones:

```text
Business Client
└── Restaurantes
```

Entidad raíz comercial.

---

## RESTAURANTE

Representa una unidad operativa de negocio.

Ejemplos:

- Restaurante
- Hotel
- Catering
- Beach Club

Relaciones:

```text
Restaurante
├── Usuarios
├── Productos
├── Cartas
├── Menús
├── APPCC
└── Operativas
```

---

## USUARIO

Representa una persona con acceso al sistema.

Tipos:

- Usuario normal
- Administrador
- Superadmin

Relaciones:

```text
Usuario
└── Restaurante
```

---

# PRODUCTOS

Representan ingredientes y artículos.

Información principal:

- Nombre
- Unidad
- Coste
- Merma
- Coste real
- Familia

Relaciones:

```text
Producto
├── Proveedor
├── Recetas Base
├── APPCC
└── Compras
```

---

# PROVEEDORES

Representan empresas suministradoras.

Información principal:

- Nombre
- Contacto
- Condiciones

Relaciones:

```text
Proveedor
└── Productos
```

---

# RECETAS BASE

Representan elaboraciones reutilizables.

Información principal:

- Ingredientes
- Costes
- Escandallo

Relaciones:

```text
Receta Base
├── Productos
├── Semielaborados
└── Fichas Técnicas
```

---

# SEMIELABORADOS

Representan preparaciones intermedias.

Ejemplos:

- Caldos
- Salsas
- Fondos
- Mise en place

Relaciones:

```text
Semielaborado
├── Recetas Base
└── Fichas Técnicas
```

---

# FICHAS TÉCNICAS

Representan platos finales.

Información principal:

- Coste
- Food Cost
- PVP
- Historial
- APPCC

Relaciones:

```text
Ficha Técnica
├── Recetas Base
├── Semielaborados
├── Cartas
├── Menús
└── APPCC
```

---

# CARTAS

Representan ofertas comerciales.

Relaciones:

```text
Carta
├── Fichas Técnicas
└── KPI
```

---

# MENÚS

Representan agrupaciones de platos.

Relaciones:

```text
Menú
├── Fichas Técnicas
├── Compras
├── Producción
├── APPCC
└── KPI
```

---

# COMPRAS

Información derivada de menús y producción.

Origen:

```text
Menús
Producción
```

Destino:

```text
Productos
Proveedores
```

---

# PRODUCCIÓN

Representa planificación y ejecución productiva.

Relaciones:

```text
Producción
├── Menús
├── Semielaborados
├── Operativas
└── KPI
```

---

# APPCC

Control de seguridad alimentaria.

Relaciones:

```text
APPCC
├── Productos
├── Fichas
├── Menús
├── Producción
└── KPI APPCC
```

---

# OPERATIVAS

Representan procedimientos internos.

Relaciones:

```text
Operativas
├── Producción
├── APPCC
└── KPI
```

---

# CONSULTORÍA

Representa la actividad de consultoría gastronómica.

Incluye:

- Auditorías
- Informes
- Presupuestos
- Facturación
- Visitas

---

# LICENCIAS

Representan el modelo SaaS.

Relaciones:

```text
Licencia
└── Restaurante
```

Funciones:

- Activación
- Suspensión
- Control de acceso

---

# CONTRATOS

Representan la relación comercial con clientes.

Relaciones:

```text
Contrato
├── Business Client
├── Restaurante
└── Licencia
```

---

# DASHBOARD Y KPI

Representan la capa de análisis.

Origen de datos:

```text
Productos
Recetas
Fichas
Cartas
Menús
APPCC
Operativas
```

Destino:

```text
Dashboard
Reportes
Indicadores
```

---

# CAPAS DEL SISTEMA

```mermaid
flowchart TD

A[Licencias y Clientes]

B[Usuarios y Restaurantes]

C[Productos y Proveedores]

D[Recetas Base]

E[Semielaborados]

F[Fichas Técnicas]

G[Cartas y Menús]

H[Producción y Operativas]

I[APPCC]

J[Dashboard y KPI]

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

# ESTADO ACTUAL

Estado documental:

🟡 Parcialmente verificado.

El modelo lógico está extraído de los módulos existentes en el repositorio.

Pendiente:

- Auditoría completa de tablas SQL.
- Diccionario de datos físico.
- Relaciones exactas de base de datos.
- Índices y restricciones.

---

# Próximo documento recomendado

```text
DOCUMENTACION/DICCIONARIO-DATOS.md
```

Objetivo:

Documentar tablas, campos, claves y relaciones físicas de MySQL.