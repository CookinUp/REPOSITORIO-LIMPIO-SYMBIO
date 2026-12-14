# GUÍA DE IMPLANTACIÓN DE SYMBIO

Versión: Diciembre 2026

Autor: Rafa da Silva / Cookin'Up

Estado:

✅ Basada en la arquitectura actual del repositorio.  
✅ Basada en los módulos funcionales documentados.  
✅ Basada en el modelo de datos y estructura SaaS verificada.

---

# OBJETIVO

Esta guía describe el procedimiento recomendado para implantar SYMBIO en un restaurante, grupo de restauración, catering o empresa gastronómica.

La implantación correcta no consiste en introducir datos.

La implantación correcta consiste en construir una fuente única de verdad para toda la operación gastronómica.

---

# FILOSOFÍA DE IMPLANTACIÓN

SYMBIO no debe implantarse como un software.

Debe implantarse como un sistema operativo gastronómico.

Cada módulo depende del anterior.

Por ese motivo existe un orden recomendado de implantación.

---

# NIVELES DE MADUREZ

```mermaid
flowchart LR

A[Instalado]

B[Catalogado]

C[Costes Controlados]

D[Producción Controlada]

E[APPCC Activo]

F[Gestión por KPI]

A --> B

B --> C

C --> D

D --> E

E --> F
```

---

# VISIÓN GENERAL DEL PROCESO

```mermaid
flowchart TD

CLIENTE[Alta Cliente]

USUARIOS[Usuarios]

CATALOGO[Catálogo]

PRODUCCION[Producción]

VENTA[Cartas y Menús]

APPCC[APPCC]

OPERATIVAS[Operativas]

ANALYTICS[KPIs y Dashboard]

CLIENTE --> USUARIOS

USUARIOS --> CATALOGO

CATALOGO --> PRODUCCION

PRODUCCION --> VENTA

VENTA --> APPCC

APPCC --> OPERATIVAS

OPERATIVAS --> ANALYTICS
```

---

# DEPENDENCIAS ENTRE MÓDULOS

```mermaid
flowchart TD

PROVEEDORES

PRODUCTOS

ALBARANES

RECETAS

SEMIELABORADOS

FICHAS

CARTAS

MENUS

APPCC

OPERATIVAS

KPI

PROVEEDORES --> PRODUCTOS

ALBARANES --> PRODUCTOS

PRODUCTOS --> RECETAS

RECETAS --> SEMIELABORADOS

SEMIELABORADOS --> FICHAS

FICHAS --> CARTAS

FICHAS --> MENUS

MENUS --> APPCC

APPCC --> OPERATIVAS

OPERATIVAS --> KPI
```

---

# FASE 1 - ALTA DEL CLIENTE

## Objetivo

Crear la empresa dentro del ecosistema SaaS.

## Módulos implicados

```text
Clients
Licenses
Business Clients
Restaurants
```

## Información mínima requerida

- Razón social.
- CIF/NIF.
- Dirección fiscal.
- Email principal.
- Teléfono.
- Tipo de licencia.

## Resultado esperado

✅ Cliente operativo.

✅ Licencia activa.

✅ Restaurante creado.

---

# FASE 2 - CREACIÓN DE USUARIOS

## Objetivo

Configurar accesos y personal responsable.

## Módulos implicados

```text
Users
Permissions
Devices
```

## Usuarios recomendados

- Administrador.
- Dirección.
- Chef ejecutivo.
- Jefe de cocina.
- Consultoría.

## Resultado esperado

✅ Usuarios creados.

✅ Roles definidos.

✅ Accesos operativos.

---

# FASE 3 - PROVEEDORES

## Objetivo

Crear la red de suministro.

## Módulo

```text
Suppliers
```

## Datos mínimos

- Nombre.
- CIF.
- Contacto.
- Email.

## Resultado esperado

✅ Base de proveedores operativa.

---

# FASE 4 - PRODUCTOS

## Objetivo

Construir el catálogo gastronómico.

## Módulo

```text
Products
```

## Información mínima

- Nombre.
- Unidad.
- Coste.
- Familia.
- Proveedor.

## Recomendación

No cargar inicialmente la totalidad del catálogo.

Priorizar:

- Productos críticos.
- Productos de mayor consumo.
- Productos de mayor impacto económico.

## Resultado esperado

✅ Catálogo funcional.

---

# FASE 5 - ALBARANES

## Objetivo

Controlar la recepción de mercancías.

## Módulo

```text
Albaranes
```

## Funciones principales

- Escaneo.
- Recepción.
- Trazabilidad.

## Resultado esperado

✅ Flujo de recepción operativo.

---

# FASE 6 - RECETAS BASE

## Objetivo

Construir la base productiva del sistema.

## Módulo

```text
Base Recipes
```

## Ejemplos

- Fondos.
- Caldos.
- Salsas.
- Bases.
- Mise en place.

## Resultado esperado

✅ Producción estructurada.

---

# FASE 7 - SEMIELABORADOS

## Objetivo

Reducir duplicidad y mejorar trazabilidad.

## Módulo

```text
Semielaborados
```

## Funciones

- Agenda.
- Producción.
- Consumos.
- Mise en place.

## Resultado esperado

✅ Producción escalable.

---

# FASE 8 - FICHAS TÉCNICAS

## Objetivo

Crear platos finales listos para comercialización.

## Módulo

```text
Fichas Técnicas
```

## Información mínima

- Coste.
- Elaboración.
- Presentación.
- APPCC.

## Resultado esperado

✅ Platos comercializables.

---

# FASE 9 - CARTAS

## Objetivo

Crear la oferta gastronómica.

## Módulo

```text
Cartas
```

## Funciones

- Cartas por secciones.
- KPIs.
- Rentabilidad.
- Guía de sala.
- Etiquetas QR.

## Resultado esperado

✅ Carta operativa.

---

# FASE 10 - MENÚS

## Objetivo

Gestionar eventos y producción.

## Módulo

```text
Menús
```

## Funciones

- Eventos.
- Costes.
- Compras.
- Producción.

## Resultado esperado

✅ Menús operativos.

---

# FASE 11 - APPCC

## Objetivo

Implantar el sistema de seguridad alimentaria.

## Módulos

```text
APPCC
APPCC Registros
APPCC V2
```

## Configuración

- Equipos.
- Plantillas.
- Registros.
- Controles.

## Resultado esperado

✅ APPCC operativo.

---

# FASE 12 - OPERATIVAS

## Objetivo

Normalizar la ejecución diaria.

## Módulo

```text
Operativas
```

## Funciones

- Procedimientos.
- Tareas.
- Producción.
- Limpiezas.
- Operativas derivadas de menús.

## Resultado esperado

✅ Operación normalizada.

---

# FASE 13 - DASHBOARD Y KPI

## Objetivo

Comenzar la medición.

## Módulo

```text
Dashboard
```

## Indicadores

- KPI APPCC.
- KPI Cartas.
- KPI Operativas.
- KPI Económicos.

## Resultado esperado

✅ Sistema medible.

---

# FASE 14 - COMUNICACIÓN

## Objetivo

Coordinar equipos.

## Módulos

```text
Chat
Push Notifications
```

## Resultado esperado

✅ Comunicación integrada.

---

# FASE 15 - ONBOARDING

## Objetivo

Automatizar futuras implantaciones.

## Módulo

```text
Onboarding
```

## Resultado esperado

✅ Proceso repetible.

---

# CRITERIOS DE ÉXITO

La implantación se considera finalizada cuando:

✅ Productos cargados.

✅ Proveedores configurados.

✅ Recetas base creadas.

✅ Semielaborados configurados.

✅ Fichas técnicas completas.

✅ Carta activa.

✅ Menús operativos.

✅ APPCC funcionando.

✅ Operativas funcionando.

✅ Dashboard mostrando KPIs.

---

# ERRORES HABITUALES

## Error 1

Intentar cargar todo el catálogo histórico.

### Solución

Empezar por el 20% de productos que generan el 80% de la actividad.

---

## Error 2

Crear fichas antes que recetas.

### Solución

Seguir siempre:

```text
Producto
↓
Receta
↓
Semielaborado
↓
Ficha
```

---

## Error 3

Configurar APPCC antes de cerrar los procesos operativos.

### Solución

APPCC debe apoyarse en procedimientos ya definidos.

---

## Error 4

Crear menús sin controlar costes.

### Solución

Validar primero:

- Productos.
- Recetas.
- Fichas.

---

# TIEMPO DE IMPLANTACIÓN ORIENTATIVO

## Restaurante pequeño

```text
1-2 semanas
```

---

## Restaurante medio

```text
2-4 semanas
```

---

## Grupo multi-restaurante

```text
4-12 semanas
```

---

# ECOSISTEMA SYMBIO IMPLANTADO

```mermaid
flowchart LR

CLIENTE[Cliente]

SAAS[Licencia]

REST[Restaurante]

PROD[Productos]

FIC[Fichas]

CAR[Cartas]

MEN[Menús]

APPCC[APPCC]

KPI[Dashboard]

CLIENTE --> SAAS

SAAS --> REST

REST --> PROD

PROD --> FIC

FIC --> CAR

FIC --> MEN

MEN --> APPCC

APPCC --> KPI
```

---

# MODELO OPERATIVO FINAL

```mermaid
flowchart LR

PROV[Proveedor]

PROD[Producto]

REC[Receta]

SEMI[Semielaborado]

FIC[Ficha]

CAR[Carta]

MEN[Menú]

COMP[Compra]

PRODUC[Producción]

APPCC[APPCC]

OPER[Operativas]

KPI[Dashboard]

PROV --> PROD

PROD --> REC

REC --> SEMI

SEMI --> FIC

FIC --> CAR

FIC --> MEN

MEN --> COMP

MEN --> PRODUC

PRODUC --> APPCC

APPCC --> OPER

OPER --> KPI
```

---

# CONCLUSIÓN

La implantación no termina cuando los datos están cargados.

La implantación termina cuando:

- Las compras dependen de SYMBIO.
- La producción depende de SYMBIO.
- APPCC depende de SYMBIO.
- Las decisiones dependen de los KPIs.

En ese momento SYMBIO deja de ser un software y se convierte en el sistema operativo gastronómico de la empresa.