# API INTERNA DE SYMBIO

Versión: Diciembre 2026

Autor: Rafa da Silva / Cookin'Up

---

# OBJETIVO

Este documento describe la arquitectura de la API interna de SYMBIO.

Su objetivo es:

- Facilitar mantenimiento.
- Entender relaciones entre módulos.
- Ayudar a nuevos desarrolladores.
- Servir de referencia para futuras integraciones.

---

# ARQUITECTURA GENERAL

```mermaid
flowchart LR

Frontend[React + Vite]

Backend[PHP API]

DB[(MySQL)]

Frontend --> Backend
Backend --> DB
```

El frontend React consume APIs PHP agrupadas por dominio funcional.

Cada módulo mantiene su propia colección de endpoints.

---

# ESTRUCTURA GENERAL

```mermaid
flowchart TD

    API[api]

    API --> AUTH[auth]
    API --> ACCOUNT[account]
    API --> PRODUCTS[products]
    API --> SUPPLIERS[suppliers]
    API --> ALBARAN[albaran]

    API --> RECIPES[base-recipes]
    API --> IMPORT[import]
    API --> FICHAS[fichas]

    API --> CARTAS[cartas]
    API --> MENUS[menus]
    API --> SEMI[semielaborados]

    API --> APPCC[appcc]
    API --> APPCCREG[appcc-registros]

    API --> OPERATIVAS[operativas]

    API --> DASHBOARD[dashboard]

    API --> CONSULTORIA[consultoria]

    API --> USERS[users]
    API --> RESTAURANTS[restaurants]
    API --> CLIENTS[business-clients]
    API --> LICENSES[licenses]

    API --> CHAT[chat]
    API --> ONBOARDING[onboarding]
    API --> PUSH[push]

    API --> SUPERADMIN[superadmin]
```

---

# AUTENTICACIÓN

Ruta:

```text
api/auth/
```

Endpoints identificados:

```text
login.php
logout.php
register.php
verify-email.php
refresh-token.php
forgot-password.php
reset-password.php
```

Responsabilidades:

- Login
- Registro
- Verificación email
- Recuperación contraseña
- Renovación de sesión

---

# CUENTA Y RGPD

Ruta:

```text
api/account/
```

Endpoints identificados:

```text
account-data-map.php
delete.php
export.php
preflight.php
```

Responsabilidades:

- Exportación de datos
- Eliminación de cuenta
- Cumplimiento RGPD
- Auditoría previa a eliminación

---

# PRODUCTOS

Ruta:

```text
api/products/
```

Endpoints identificados:

```text
index.php
manage.php
import.php
export.php
allergens.php
families.php
clone.php
clone-batch.php
template.php
```

Responsabilidades:

- CRUD de productos
- Gestión de costes
- Gestión de familias
- Importaciones
- Exportaciones

Frontend relacionado:

```text
ProductsPage.jsx
```

---

# PROVEEDORES

Ruta:

```text
api/suppliers/
```

Endpoints identificados:

```text
index.php
manage.php
import.php
export.php
clone.php
clone-batch.php
template.php
upload-logo.php
```

Responsabilidades:

- CRUD de proveedores
- Integración con productos

Frontend relacionado:

```text
SuppliersPage.jsx
```

---

# ALBARANES

Ruta:

```text
api/albaran/
```

Endpoints identificados:

```text
process.php
scan.php
```

Responsabilidades:

- Escaneo
- Procesado
- Recepción de mercancías

---

# RECETAS BASE

Ruta:

```text
api/base-recipes/
```

Endpoints identificados:

```text
index.php
manage.php
calculate.php
allergens.php
pdf.php
meta.php
recalculate-all.php
to-product.php
```

Responsabilidades:

- Escandallos
- Producción
- Costes
- Exportaciones

Frontend relacionado:

```text
BaseRecipesPage.jsx
```

---

# IMPORTADOR OCR

Ruta:

```text
api/import/
```

Endpoints identificados:

```text
recipe-parser.php
recipe-template.php
recipes.php
recipes-v2.php
```

Responsabilidades:

- OCR PDF
- OCR Imagen
- OCR DOCX
- OCR XLSX
- Conversión automática de recetas

---

# FICHAS TÉCNICAS

Ruta:

```text
api/fichas/
```

Endpoints identificados:

```text
index.php
manage.php
calculate.php
historial-costes.php
pdf.php
meta.php
duplicate.php
upload-photo.php
recalculate-all.php
```

Responsabilidades:

- Costes
- Food Cost
- Historiales
- APPCC

Frontend relacionado:

```text
FichasTecnicasPage.jsx
```

---

# CARTAS

Ruta:

```text
api/cartas/
```

Endpoints identificados:

```text
index.php
manage.php
pdf.php
fichas.php
revisiones.php
staff.php
secciones.php
sala-pdf.php
appcc-pdf.php
```

Responsabilidades:

- Cartas
- KPI
- Guía de sala
- APPCC

Frontend relacionado:

```text
CartasPage.jsx
```

---

# MENÚS

Ruta:

```text
api/menus/
```

Endpoints identificados:

```text
index.php
manage.php
composicion.php
produccion.php
shopping-list-service.php
ingredientes.php
pdf.php
copa.php
```

Responsabilidades:

- Menús
- Producción
- Compras
- Eventos

Frontend relacionado:

```text
MenusPage.jsx
```

---

# SEMIELABORADOS

Ruta:

```text
api/semielaborados/
```

Endpoints identificados:

```text
agenda.php
consumo.php
manage.php
mise-en-place.php
producciones-carta.php
export-pdf.php
export-excel.php
```

Responsabilidades:

- Producción
- Consumos
- Mise en place

---

# APPCC

Rutas:

```text
api/appcc/
api/appcc-registros/
```

APPCC clásico:

```text
generate.php
generator.php
pdf.php
```

APPCC registros:

```text
registros.php
cierres.php
equipos.php
plantillas.php
```

APPCC V2:

```text
combined.php
registry.php
kpi.php
report-data.php
kpi-data.php
```

Responsabilidades:

- APPCC
- Trazabilidad
- Registros
- KPI APPCC

---

# OPERATIVAS

Ruta:

```text
api/operativas/
```

Endpoints identificados:

```text
index.php
manage.php
limpiezas.php
tareas.php
meta.php
etiqueta.php
pdf.php
```

Responsabilidades:

- Procedimientos
- Producción
- Tareas

---

# CONSULTORÍA

Ruta:

```text
api/consultoria/
```

Endpoints identificados:

```text
visitas.php
trabajos.php
presupuestos.php
facturas.php
gastos.php
historial.php
servicios.php
```

Responsabilidades:

- Consultoría
- Facturación
- Seguimiento

---

# DASHBOARD

Ruta:

```text
api/dashboard/
```

Endpoints identificados:

```text
analytics.php
```

Responsabilidades:

- KPIs
- Analítica global

---

# CHAT

Ruta:

```text
api/chat/
```

Endpoints identificados:

```text
index.php
```

Responsabilidades:

- Comunicación interna

---

# ONBOARDING

Ruta:

```text
api/onboarding/
```

Endpoints identificados:

```text
save.php
status.php
```

Responsabilidades:

- Implantación inicial

---

# PUSH NOTIFICATIONS

Ruta:

```text
api/push/
```

Endpoints identificados:

```text
subscribe.php
send.php
alertas.php
vapid-public.php
```

Responsabilidades:

- Alertas
- Notificaciones Push

---

# LICENCIAS

Ruta:

```text
api/licenses/
```

Endpoints identificados:

```text
activate.php
delete.php
manage.php
plans.php
suspend.php
my-license.php
```

Responsabilidades:

- SaaS
- Planes
- Licenciamiento

---

# SUPERADMIN

Ruta:

```text
api/superadmin/
```

Responsabilidades:

- Contratos
- Facturación
- Presupuestos
- Clientes
- Licencias

Endpoints destacados:

```text
contratos.php
contrato-pdf.php
empresa.php
symbio-facturas.php
symbio-presupuestos.php
```

---

# MIDDLEWARE

Ruta:

```text
api/middleware/
```

Componentes:

```text
auth.php
cors.php
rateLimit.php
```

Responsabilidades:

- Seguridad
- Control de acceso
- Rate limiting

---

# MIGRACIONES

Ruta:

```text
api/migrations/
```

Objetivo:

Versionado estructural de base de datos.

Permite:

- Actualizaciones controladas.
- Evolución del esquema.
- Nuevos módulos.

---

# FLUJO PRINCIPAL DEL SISTEMA

```mermaid
flowchart LR

P[Productos]
R[Recetas]
S[Semielaborados]
F[Fichas]
C[Cartas]
M[Menus]

P --> R
R --> S
S --> F

F --> C
F --> M

M --> APPCC
M --> Produccion
M --> Compras
```

---

# ESTADO

Estado documental:

✅ Verificado contra árbol actual del repositorio.

Fuente:

```text
REPOSITORIO-LIMPIO-SYMBIO
```

Última revisión:

Diciembre 2026.