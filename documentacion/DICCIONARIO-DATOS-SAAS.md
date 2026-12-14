# DICCIONARIO DE DATOS SaaS DE SYMBIO

Versión: Diciembre 2026

Autor: Rafa da Silva / Cookin'Up

Base documentada:

```text
g302224_symbio_db
```

Estado:

✅ Verificado contra esquema SQL real.

---

# OBJETIVO

Documentar el núcleo SaaS de SYMBIO.

Este dominio gestiona:

- Clientes
- Licencias
- Planes
- Restaurantes
- Usuarios
- Dispositivos
- Sesiones
- Permisos
- Onboarding
- RGPD
- Auditoría

Toda la información de este documento está respaldada por tablas, índices y claves foráneas presentes en el esquema SQL.

---

# MODELO SaaS VERIFICADO

```mermaid
erDiagram

    CLIENTS ||--o{ LICENSES : owns

    PLANS ||--o{ LICENSES : defines

    CLIENTS ||--o{ RESTAURANTS : owns

    LICENSES ||--o{ RESTAURANTS : enables

    CLIENTS ||--o{ USERS : owns

    RESTAURANTS ||--o{ USERS : contains

    USERS ||--o{ DEVICES : owns

    USERS ||--o{ SESSIONS : opens

    USERS ||--o{ USER_PERMISSIONS : permissions

    CLIENTS ||--o{ ONBOARDING_PROGRESS : onboarding

    USERS ||--o{ ACTIVITY_LOG : generates

    CLIENTS ||--o{ ACTIVITY_LOG : context

    USERS ||--o{ NOTIFICATIONS : receives
```

---

# CAPA SaaS

```mermaid
flowchart TD

CLIENT[Cliente]

PLAN[Plan]

LICENSE[Licencia]

RESTAURANT[Restaurante]

USER[Usuario]

DEVICE[Dispositivo]

SESSION[Sesion]

CLIENT --> LICENSE

PLAN --> LICENSE

LICENSE --> RESTAURANT

CLIENT --> RESTAURANT

RESTAURANT --> USER

CLIENT --> USER

USER --> DEVICE

USER --> SESSION
```

---

# TABLAS PRINCIPALES

## clients

Descripción:

Entidad principal del sistema SaaS.

Representa una empresa con acceso a SYMBIO.

Clave primaria:

```text
id
```

Claves únicas:

```text
uuid
email
```

Campos destacados:

```text
company_name
nombre_comercial
tax_id
email
phone
payment_method
iban
```

Relaciones verificadas:

```text
clients
├── licenses
├── restaurants
├── users
├── activity_log
├── notifications
└── onboarding_progress
```

Estado:

✅ Verificado

---

## plans

Descripción:

Catálogo de planes disponibles.

Clave primaria:

```text
id
```

Clave única:

```text
code
```

Funciones:

- Definición de funcionalidades.
- Límites.
- Precios.

Módulos controlados:

```text
products
suppliers
recipes
menus
events
operations
inventory
clients
budgets
consultoria
```

Estado:

✅ Verificado

---

## licenses

Descripción:

Licencias activas de clientes.

Clave primaria:

```text
id
```

Claves únicas:

```text
uuid
```

Claves foráneas:

```text
client_id → clients.id
plan_id → plans.id
```

Estados posibles:

```text
pending_verification
demo
active
grace_period
suspended
cancelled
expired
```

Campos destacados:

```text
billing_cycle
demo_ends_at
grace_ends_at
restaurant_count
max_restaurants
mod_consultoria
mod_appcc_registros
```

Estado:

✅ Verificado

---

## restaurants

Descripción:

Restaurantes gestionados en SYMBIO.

Clave primaria:

```text
id
```

Claves únicas:

```text
uuid
```

Claves foráneas:

```text
client_id → clients.id
license_id → licenses.id
```

Campos destacados:

```text
name
tax_id
email
capacity_diners
es_temporada
```

Estado:

✅ Verificado

---

## users

Descripción:

Usuarios del sistema.

Clave primaria:

```text
id
```

Claves únicas:

```text
uuid
email
```

Claves foráneas:

```text
client_id → clients.id
restaurant_id → restaurants.id
```

Roles:

```text
superadmin
admin
chef_ejecutivo
management
chef
staff
```

Estado:

✅ Verificado

---

# SEGURIDAD

## devices

Descripción:

Dispositivos autorizados.

Clave primaria:

```text
id
```

Clave única:

```text
user_id + fingerprint
```

Clave foránea:

```text
user_id → users.id
```

Campos destacados:

```text
device_name
device_type
fingerprint
user_agent
is_trusted
```

Estado:

✅ Verificado

---

## sessions

Descripción:

Sesiones activas.

Clave primaria:

```text
id
```

Claves únicas:

```text
uuid
refresh_token
```

Claves foráneas:

```text
user_id → users.id
device_id → devices.id
```

Estado:

✅ Verificado

---

## rate_limits

Descripción:

Control anti abuso.

Campos:

```text
identifier
created_at
```

Estado:

✅ Verificado

---

# PERMISOS

## user_permissions

Descripción:

Permisos granulares por módulo.

Clave primaria:

```text
id
```

Clave única:

```text
user_id + module
```

Clave foránea:

```text
user_id → users.id
```

Permisos:

```text
can_view
can_create
can_edit
can_delete
can_export
```

Estado:

✅ Verificado

---

# ONBOARDING

## onboarding_progress

Descripción:

Progreso de implantación de clientes.

Clave primaria:

```text
id
```

Clave única:

```text
client_id
```

Campos:

```text
completed

step_empresa
step_restaurante
step_productos
step_usuario
```

Estado:

✅ Verificado

---

# RGPD

## account_deletion_surveys

Descripción:

Encuestas posteriores a eliminación de cuenta.

Clave primaria:

```text
id
```

Campos:

```text
reason
plan_category
usage_days_bucket
restaurants_bucket
recipes_bucket
products_bucket
```

Importante:

No existen claves foráneas declaradas.

Estado:

✅ Verificado
🟡 Sin relaciones físicas definidas

---

# AUDITORÍA

## activity_log

Descripción:

Registro de actividad del sistema.

Clave primaria:

```text
id
```

Claves foráneas:

```text
user_id → users.id
client_id → clients.id
```

Campos:

```text
action
entity_type
entity_id
details
ip_address
```

Estado:

✅ Verificado

---

## notifications

Descripción:

Sistema interno de notificaciones.

Clave primaria:

```text
id
```

Claves foráneas:

```text
user_id → users.id
client_id → clients.id
```

Campos:

```text
type
title
message
action_url
```

Estado:

✅ Verificado

---

# RESUMEN DE TABLAS SaaS

| Tabla | Estado |
|---------|---------|
| clients | ✅ |
| plans | ✅ |
| licenses | ✅ |
| restaurants | ✅ |
| users | ✅ |
| user_permissions | ✅ |
| devices | ✅ |
| sessions | ✅ |
| onboarding_progress | ✅ |
| account_deletion_surveys | ✅ |
| activity_log | ✅ |
| notifications | ✅ |
| rate_limits | ✅ |

---

# CONCLUSIÓN

El núcleo SaaS de SYMBIO está claramente estructurado alrededor de:

```text
Cliente
↓
Plan
↓
Licencia
↓
Restaurante
↓
Usuario
↓
Permisos
↓
Sesiones
↓
Auditoría
```

La arquitectura demuestra un modelo multiempresa real, con licenciamiento independiente, gestión de usuarios por restaurante y mecanismos de seguridad, trazabilidad y cumplimiento normativo integrados.