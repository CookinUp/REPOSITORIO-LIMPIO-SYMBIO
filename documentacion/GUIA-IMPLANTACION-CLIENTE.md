# GUÍA DE IMPLANTACIÓN DE SYMBIO

Versión: Diciembre 2026

Autor: Rafa da Silva / Cookin'Up

---

# OBJETIVO

Esta guía describe el proceso recomendado para implantar SYMBIO en un nuevo cliente.

El objetivo es conseguir que el restaurante disponga de una base de datos operativa, fiable y útil desde el primer día.

---

# FILOSOFÍA DE IMPLANTACIÓN

SYMBIO no debe implantarse como un software.

Debe implantarse como un sistema operativo gastronómico.

La prioridad no es introducir datos.

La prioridad es construir una fuente única de verdad para toda la operación.

---

# RESUMEN DEL PROCESO

```mermaid
flowchart LR

A[Alta Cliente]
B[Configurar Empresa]
C[Productos]
D[Recetas Base]
E[Fichas Técnicas]
F[Cartas]
G[Menús]
H[APPCC]
I[Operativas]
J[Dashboard]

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

# FASE 1 - ALTA DEL CLIENTE

Objetivo:

Crear la empresa dentro de SYMBIO.

Módulos utilizados:

- Business Clients
- Restaurants
- Licenses

Información necesaria:

- Razón social
- CIF
- Dirección
- Teléfono
- Email
- Tipo de licencia

Resultado:

✅ Cliente operativo.

---

# FASE 2 - CREACIÓN DE USUARIOS

Objetivo:

Configurar accesos.

Módulos utilizados:

- Users
- Licenses

Definir:

- Administrador
- Dirección
- Cocina
- Consultoría

Resultado:

✅ Usuarios activos.

---

# FASE 3 - IMPORTACIÓN DE PRODUCTOS

Objetivo:

Construir el catálogo gastronómico.

Métodos:

- Manual
- Importador
- Plantillas

Información mínima:

- Nombre
- Unidad
- Coste
- Familia

Recomendación:

No comenzar con productos secundarios.

Priorizar:

- Materias primas principales.
- Productos de mayor consumo.

Resultado:

✅ Catálogo operativo.

---

# FASE 4 - PROVEEDORES

Objetivo:

Relacionar productos con proveedores.

Información mínima:

- Nombre proveedor
- Contacto
- Condiciones

Resultado:

✅ Sistema preparado para compras.

---

# FASE 5 - RECETAS BASE

Objetivo:

Crear elaboraciones reutilizables.

Ejemplos:

- Fondos
- Salsas
- Bases
- Mise en place

Resultado:

✅ Producción estructurada.

---

# FASE 6 - SEMIELABORADOS

Objetivo:

Reducir duplicidad y mejorar trazabilidad.

Resultado:

✅ Producción escalable.

---

# FASE 7 - FICHAS TÉCNICAS

Objetivo:

Construir platos finales.

Información mínima:

- Receta
- Escandallo
- Coste
- APPCC

Resultado:

✅ Platos listos para comercialización.

---

# FASE 8 - CARTAS

Objetivo:

Crear oferta comercial.

Funciones:

- Cartas
- Cartas por secciones
- KPI Cartas

Resultado:

✅ Carta publicada.

---

# FASE 9 - MENÚS

Objetivo:

Construir menús y eventos.

Funciones:

- Menús
- Producción
- Compras automáticas

Resultado:

✅ Menús operativos.

---

# FASE 10 - APPCC

Objetivo:

Puesta en marcha de seguridad alimentaria.

Configurar:

- Equipos
- Registros
- Plantillas
- Controles

Resultado:

✅ Sistema APPCC operativo.

---

# FASE 11 - OPERATIVAS

Objetivo:

Estandarizar tareas.

Configurar:

- Tareas
- Procedimientos
- Producción

Resultado:

✅ Operación normalizada.

---

# FASE 12 - DASHBOARD Y KPI

Objetivo:

Comenzar la medición.

Indicadores activados:

- Costes
- APPCC
- Cartas
- Menús
- Producción

Resultado:

✅ Sistema medible.

---

# ORDEN RECOMENDADO

```mermaid
flowchart TD

Productos
Recetas
Semielaborados
Fichas
Cartas
Menus
APPCC
Operativas
Dashboard

Productos --> Recetas
Recetas --> Semielaborados
Semielaborados --> Fichas
Fichas --> Cartas
Cartas --> Menus
Menus --> APPCC
APPCC --> Operativas
Operativas --> Dashboard
```

---

# ERRORES FRECUENTES

## Error 1

Intentar cargar todo el catálogo.

Solución:

Comenzar por el 20% de productos que generan el 80% de la actividad.

---

## Error 2

Crear fichas antes de tener recetas base.

Solución:

Construir primero la base gastronómica.

---

## Error 3

Configurar APPCC antes de terminar la operativa.

Solución:

APPCC debe apoyarse en procesos ya definidos.

---

# TIEMPOS DE IMPLANTACIÓN

## Restaurante pequeño

```text
1-2 semanas
```

## Restaurante medio

```text
2-4 semanas
```

## Grupo multi-restaurante

```text
4-12 semanas
```

---

# CRITERIOS DE ÉXITO

La implantación se considera finalizada cuando:

✅ Productos cargados.

✅ Proveedores configurados.

✅ Recetas base creadas.

✅ Fichas operativas.

✅ Carta activa.

✅ Menús activos.

✅ APPCC funcionando.

✅ Dashboard mostrando datos.

---

# VISIÓN FINAL

```mermaid
flowchart LR

P[Productos]
R[Recetas]
S[Semielaborados]
F[Fichas]
C[Cartas]
M[Menus]
A[APPCC]
O[Operativas]
D[Dashboard]

P --> R
R --> S
S --> F
F --> C
F --> M
M --> A
A --> O
O --> D
```

La implantación no termina cuando los datos están cargados.

La implantación termina cuando la operación diaria depende de SYMBIO para gestionar compras, producción, costes, APPCC y toma de decisiones.