# MODULOS FUNCIONALES DE SYMBIO

Versión: Diciembre 2026

Autor: Rafa da Silva / Cookin'Up

---

# INTRODUCCIÓN

SYMBIO es una plataforma SaaS de gestión gastronómica diseñada para centralizar operaciones, costes, producción, APPCC, consultoría y análisis empresarial dentro de un único ecosistema.

Este documento describe los módulos funcionales actualmente presentes en el repositorio principal.

---

# MAPA FUNCIONAL GENERAL

```mermaid
flowchart LR

SUP[Proveedores]
P[Productos]
R[Recetas Base]
S[Semielaborados]
F[Fichas Técnicas]
C[Cartas]
M[Menus]
CO[Compras]
PR[Produccion]
A[APPCC]
D[Dashboard]

SUP --> P

P --> R
R --> S
S --> F

F --> C
F --> M

M --> CO
M --> PR

P --> A
R --> A
F --> A
M --> A

A --> D
C --> D
M --> D
PR --> D
```

---

# CICLO OPERATIVO COMPLETO

```mermaid
flowchart TD

PROVEEDOR[Proveedor]

ALBARAN[Albarán]

PRODUCTO[Producto]

RECETA[Receta Base]

SEMI[Semielaborado]

FICHA[Ficha Técnica]

CARTA[Carta]

MENU[Menú]

PRODUCCION[Producción]

APPCC[APPCC]

KPI[KPI y Dashboard]

PROVEEDOR --> ALBARAN
ALBARAN --> PRODUCTO

PRODUCTO --> RECETA

RECETA --> SEMI

SEMI --> FICHA

FICHA --> CARTA
FICHA --> MENU

MENU --> PRODUCCION

PRODUCTO --> APPCC
FICHA --> APPCC
MENU --> APPCC

CARTA --> KPI
MENU --> KPI
APPCC --> KPI
PRODUCCION --> KPI
```

---

# 1. PRODUCTOS

Estado:

✅ Verificado

Objetivo:

Gestionar ingredientes, materias primas y artículos.

Funciones:

- Catálogo de productos.
- Costes.
- Mermas.
- Coste real.
- Auditoría.
- Importación.
- Exportación.

Módulos relacionados:

- Proveedores
- Recetas Base
- APPCC
- Compras

---

# 2. PROVEEDORES

Estado:

✅ Verificado

Objetivo:

Gestionar proveedores y suministradores.

Funciones:

- Alta de proveedores.
- Relación producto-proveedor.
- Importación.
- Exportación.
- Clonado.

Dependencias:

```text
Proveedores → Productos
```

---

# 3. ALBARANES

Estado:

✅ Verificado

Objetivo:

Gestionar recepción de mercancías.

Funciones:

- Escaneo.
- Procesado.
- Vinculación con productos.
- Recepción de compras.

Dependencias:

```text
Proveedor → Albarán → Producto
```

---

# 4. RECETAS BASE

Estado:

✅ Verificado

Objetivo:

Gestionar elaboraciones reutilizables.

Funciones:

- Escandallos.
- Producciones base.
- Costes.
- Subrecetas.
- Conversión a producto.

Resultado:

Base estructural para fichas técnicas.

---

# 5. IMPORTADOR OCR

Estado:

✅ Verificado

Objetivo:

Reducir el tiempo de creación documental.

Funciones:

- PDF
- DOCX
- XLSX
- OCR Imagen
- OCR PDF
- Recetas múltiples

Resultado:

Creación automática de recetas y fichas técnicas.

---

# 6. SEMIELABORADOS

Estado:

✅ Verificado

Objetivo:

Gestionar producciones intermedias reutilizables.

Funciones:

- Agenda.
- Producción.
- Consumos.
- Mise en place.
- Producciones para cartas.

Relación:

```text
Receta Base → Semielaborado → Ficha Técnica
```

---

# 7. FICHAS TÉCNICAS

Estado:

✅ Verificado

Objetivo:

Gestionar platos finales.

Funciones:

- Coste teórico.
- Coste real.
- Historial de costes.
- Food Cost.
- PVP objetivo.
- APPCC integrado.
- Complejidad operativa.

---

# 8. CARTAS

Estado:

✅ Verificado

Objetivo:

Gestionar la oferta comercial.

Funciones:

- Cartas.
- Cartas por secciones.
- KPI Cartas.
- Rentabilidad.
- Guía de sala.
- Etiquetas QR.

---

# 9. MENÚS

Estado:

✅ Verificado

Objetivo:

Gestionar menús y eventos.

Funciones:

- Menús.
- Eventos.
- Compras automáticas.
- Producción.
- Operativas derivadas del menú.
- Listas de producción.

Relación:

```text
Menú → Compras
Menú → Producción
Menú → Operativas
```

---

# 10. APPCC

Estado:

✅ Verificado

Objetivo:

Garantizar seguridad alimentaria y trazabilidad.

Funciones:

- APPCC documental.
- APPCC registros.
- APPCC V2.
- KPI APPCC.
- Dashboard APPCC.
- Reporting.

Submódulos:

```text
APPCC
APPCC Registros
APPCC V2
```

---

# 11. OPERATIVAS

Estado:

✅ Verificado

Objetivo:

Normalizar procedimientos internos.

Funciones:

- Producción.
- Tareas.
- Limpiezas.
- Procedimientos.
- Etiquetas.
- Operativas automáticas desde menús.

---

# 12. CONSULTORÍA

Estado:

✅ Verificado

Objetivo:

Gestionar la actividad de consultoría gastronómica.

Funciones:

- Auditorías.
- Informes.
- Presupuestos.
- Facturas.
- Gastos.
- Historiales.
- Visitas.

---

# 13. DASHBOARD Y KPI

Estado:

✅ Verificado

Objetivo:

Centralizar indicadores de negocio.

Funciones:

- Dashboard principal.
- Dashboard APPCC.
- Dashboard Cartas.
- Dashboard Operativas.

Indicadores:

- Económicos.
- Productivos.
- Sanitarios.
- Comerciales.

---

# 14. PUSH NOTIFICATIONS

Estado:

✅ Verificado

Objetivo:

Notificaciones en tiempo real.

Funciones:

- Alertas.
- Suscripciones.
- Push Notifications.
- VAPID.

---

# 15. CHAT

Estado:

✅ Verificado

Objetivo:

Comunicación interna.

Funciones:

- Mensajería.
- Seguimiento.

---

# 16. ONBOARDING

Estado:

✅ Verificado

Objetivo:

Implantación inicial de clientes.

Funciones:

- Configuración inicial.
- Alta de restaurante.
- Asistente de implantación.

---

# 17. CUENTA Y RGPD

Estado:

✅ Verificado

Objetivo:

Garantizar el cumplimiento legal.

Funciones:

- Exportar datos.
- Eliminar cuenta.
- Gestión de privacidad.
- RGPD.

---

# 18. LICENCIAS

Estado:

✅ Verificado

Objetivo:

Gestionar el modelo SaaS.

Funciones:

- Activación.
- Suspensión.
- Planes.
- Validación.
- Licenciamiento.

---

# 19. RESTAURANTES Y CLIENTES

Estado:

✅ Verificado

Objetivo:

Gestionar estructura multiempresa.

Funciones:

- Restaurantes.
- Business Clients.
- Configuración empresarial.

---

# 20. USUARIOS

Estado:

✅ Verificado

Objetivo:

Gestionar accesos.

Funciones:

- Roles.
- Permisos.
- Dispositivos.
- Perfiles.

---

# 21. SUPERADMIN

Estado:

✅ Verificado

Objetivo:

Administración global del sistema.

Funciones:

- Contratos.
- Clientes.
- Facturación.
- Presupuestos.
- Licencias.
- Usuarios.

---

# ARQUITECTURA SaaS

```mermaid
flowchart TD

BC[Business Client]

RE[Restaurante]

LIC[Licencia]

US[Usuarios]

CHAT[Chat]

ONB[Onboarding]

BC --> RE

LIC --> RE

RE --> US

US --> CHAT

ONB --> RE
ONB --> US
```

---

# RESUMEN DE ESTADO

| Módulo | Estado |
|----------|----------|
| Productos | ✅ Verificado |
| Proveedores | ✅ Verificado |
| Albaranes | ✅ Verificado |
| Recetas Base | ✅ Verificado |
| Importador OCR | ✅ Verificado |
| Semielaborados | ✅ Verificado |
| Fichas Técnicas | ✅ Verificado |
| Cartas | ✅ Verificado |
| Menús | ✅ Verificado |
| APPCC | ✅ Verificado |
| Operativas | ✅ Verificado |
| Consultoría | ✅ Verificado |
| Dashboard y KPI | ✅ Verificado |
| Push Notifications | ✅ Verificado |
| Chat | ✅ Verificado |
| Onboarding | ✅ Verificado |
| Cuenta y RGPD | ✅ Verificado |
| Licencias | ✅ Verificado |
| Restaurantes y Clientes | ✅ Verificado |
| Usuarios | ✅ Verificado |
| Superadmin | ✅ Verificado |

---

# CONCLUSIÓN

SYMBIO no es una aplicación de recetas.

SYMBIO es un ERP gastronómico especializado que integra:

- Productos
- Proveedores
- Albaranes
- Recetas
- Semielaborados
- Fichas Técnicas
- Cartas
- Menús
- Compras
- Producción
- APPCC
- Dashboard
- Consultoría
- SaaS multiempresa

en una única plataforma conectada mediante una fuente común de datos.