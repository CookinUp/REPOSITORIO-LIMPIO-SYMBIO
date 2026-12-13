# MODULOS FUNCIONALES DE SYMBIO

Versión: Diciembre 2026

Autor: Rafa da Silva / Cookin'Up

---

# VISIÓN GLOBAL DE SYMBIO

```mermaid
flowchart TD

    P[Productos]
    R[Recetas Base]
    S[Semielaborados]
    F[Fichas Técnicas]
    C[Cartas]
    M[Menús]
    AP[APPCC]
    O[Operativas]
    KPI[Dashboard y KPI]

    P --> R
    R --> S
    S --> F

    F --> C
    F --> M

    P --> AP
    F --> AP
    M --> AP

    C --> KPI
    M --> KPI
    AP --> KPI
    O --> KPI
```

SYMBIO está diseñado para conectar todas las áreas operativas de una empresa gastronómica en una única fuente de datos.

---

# FLUJO GASTRONÓMICO PRINCIPAL

```mermaid
flowchart LR

    P[Producto]
    R[Receta]
    S[Semielaborado]
    F[Ficha Técnica]
    C[Carta]
    M[Menú]
    CO[Compras]
    PR[Producción]

    P --> R
    R --> S
    S --> F

    F --> C
    F --> M

    M --> CO
    M --> PR
```

---

# 1. PRODUCTOS

Estado:

✅ Verificado

Objetivo:

Gestionar ingredientes, artículos y materias primas.

Funciones:

- Catálogo de productos
- Costes
- Coste real
- Mermas
- Auditoría
- Importación
- Exportación

---

# 2. PROVEEDORES

Estado:

✅ Verificado

Objetivo:

Gestionar proveedores asociados al catálogo.

Funciones:

- Alta de proveedores
- Asociación producto-proveedor
- Importación
- Exportación

---

# 3. ALBARANES

Estado:

✅ Verificado

Objetivo:

Gestionar entradas de mercancía.

Funciones:

- Escaneo
- Recepción
- Procesado
- Integración con productos

---

# 4. RECETAS BASE

Estado:

✅ Verificado

Objetivo:

Gestionar elaboraciones reutilizables.

Funciones:

- Escandallos
- Costes
- Producciones base
- Subrecetas
- Conversión de producto

---

# 5. IMPORTADOR OCR

Estado:

✅ Verificado

Objetivo:

Automatizar la creación documental.

Funciones:

- OCR PDF
- OCR Imagen
- DOCX
- XLSX
- Importación múltiple
- Creación automática de recetas

---

# 6. SEMIELABORADOS

Estado:

✅ Verificado

Objetivo:

Gestionar producciones intermedias.

Funciones:

- Agenda
- Producción
- Consumos
- Mise en place
- Producciones para cartas

---

# 7. FICHAS TÉCNICAS

Estado:

✅ Verificado

Objetivo:

Gestionar platos finales.

Funciones:

- Coste teórico
- Coste real
- Food Cost real
- Historial de costes
- PVP objetivo
- APPCC integrado

---

# 8. CARTAS

Estado:

✅ Verificado

Objetivo:

Gestionar la oferta comercial.

Funciones:

- Cartas
- Cartas por secciones
- Rentabilidad
- KPI Cartas
- Guía de sala
- Etiquetas QR

---

# 9. MENÚS

Estado:

✅ Verificado

Objetivo:

Gestionar menús y eventos.

Funciones:

- Eventos
- Compras automáticas
- Producción
- Coste agregado
- Listas de producción

---

# 10. APPCC

Estado:

✅ Verificado

Objetivo:

Seguridad alimentaria y trazabilidad.

Funciones:

- APPCC documental
- Registros
- KPI APPCC
- Dashboard APPCC
- Reporting APPCC
- Trazabilidad

---

# 11. OPERATIVAS

Estado:

✅ Verificado

Objetivo:

Gestión operativa de cocina.

Funciones:

- Producción
- Tareas
- Limpiezas
- Procedimientos
- Etiquetas

---

# 12. CONSULTORÍA

Estado:

✅ Verificado

Objetivo:

Herramientas para consultoría gastronómica.

Funciones:

- Auditorías
- Informes
- Presupuestos
- Facturación
- Seguimiento

---

# 13. DASHBOARD Y KPI

Estado:

✅ Verificado

Objetivo:

Centralizar indicadores de gestión.

Funciones:

- Dashboard principal
- Dashboard APPCC
- Dashboard Cartas
- Dashboard Operativas
- KPI Económicos
- KPI Productivos

---

# 14. PUSH NOTIFICATIONS

Estado:

✅ Verificado

Objetivo:

Sistema de alertas y notificaciones.

Funciones:

- Alertas
- Suscripciones
- Notificaciones push

---

# 15. CHAT

Estado:

✅ Verificado

Objetivo:

Comunicación interna.

Funciones:

- Mensajería
- Seguimiento

---

# 16. ONBOARDING

Estado:

✅ Verificado

Objetivo:

Implantación inicial.

Funciones:

- Configuración inicial
- Alta de restaurante
- Asistente de implantación

---

# 17. CUENTA Y RGPD

Estado:

✅ Verificado

Objetivo:

Cumplimiento RGPD.

Funciones:

- Exportación de datos
- Eliminación de cuenta
- Gestión de privacidad

---

# 18. LICENCIAS

Estado:

✅ Verificado

Objetivo:

Control comercial SaaS.

Funciones:

- Activación
- Suspensión
- Planes
- Validación

---

# 19. RESTAURANTES Y CLIENTES

Estado:

✅ Verificado

Objetivo:

Gestión multiempresa.

Funciones:

- Restaurantes
- Empresas
- Configuración empresarial

---

# 20. USUARIOS

Estado:

✅ Verificado

Objetivo:

Gestión de accesos.

Funciones:

- Roles
- Permisos
- Dispositivos
- Perfiles

---

# 21. SUPERADMIN

Estado:

✅ Verificado

Objetivo:

Administración global.

Funciones:

- Contratos
- Clientes
- Licencias
- Facturación
- Presupuestos
- Usuarios

---

# ARQUITECTURA SaaS

```mermaid
flowchart TD

    BC[Business Client]
    RE[Restaurante]
    LIC[Licencia]
    US[Usuarios]
    SA[Superadmin]

    SA --> LIC
    LIC --> RE
    BC --> RE
    RE --> US
```

---

# RESUMEN

SYMBIO es un ERP gastronómico especializado que integra:

- Productos
- Proveedores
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
- SaaS Multiempresa

en una única plataforma.