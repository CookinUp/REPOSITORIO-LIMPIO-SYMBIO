# COMUNICACIÓN Y COLABORACIÓN EN SYMBIO

Versión: Diciembre 2026

Autor: Rafa da Silva / Cookin'Up

Estado:

✅ Verificado contra repositorio y base de datos.

---

# OBJETIVO

El subsistema de comunicación de SYMBIO tiene como finalidad permitir la comunicación interna entre usuarios de un restaurante y facilitar la coordinación operativa dentro de la plataforma.

Está diseñado para integrarse con:

- Operativas.
- APPCC.
- Tareas.
- Producción.
- Fichas.
- Recetas.

---

# ARQUITECTURA GENERAL

```mermaid
flowchart TD

U[Usuario]

C[Canales]

M[Mensajes]

L[Lecturas]

N[Notificaciones]

P[Push Notifications]

U --> C

C --> M

M --> L

M --> N

N --> P
```

---

# MÓDULOS IMPLICADOS

## Chat

Backend:

```text
api/chat/
```

Frontend:

```text
ChatPage.jsx
```

Funciones:

- Conversación interna.
- Organización por canales.
- Referencias a elementos del sistema.
- Mensajes de texto.
- Mensajes del sistema.
- Imágenes.

Estado:

✅ Verificado.

---

## Notificaciones

Backend:

```text
notifications
```

Funciones:

- Avisos del sistema.
- Seguimiento de eventos.
- Confirmaciones.

Estado:

✅ Verificado.

---

## Push Notifications

Backend:

```text
api/push/
```

Funciones:

- Alertas push.
- Suscripción de dispositivos.
- Entrega en tiempo real.

Estado:

✅ Verificado.

---

# MODELO DE DATOS

## chat_canales

Descripción:

Canales de conversación.

Campos principales:

```text
id
restaurant_id
client_id
tipo
nombre
descripcion
icono
solo_admin_escribe
activo
```

Tipos de canal:

```text
general
cocina
operativa
avisos
```

Estado:

✅ Verificado. 【1-d6f6ca】

---

## chat_mensajes

Descripción:

Mensajes enviados dentro de canales.

Campos principales:

```text
id
canal_id
restaurant_id
client_id
user_id
contenido
tipo
imagen_url
```

Permite asociar mensajes a:

```text
ficha
receta_base
operativa
appcc
tarea
```

Estado:

✅ Verificado. 【1-d6f6ca】

---

## chat_lecturas

Descripción:

Control de mensajes leídos.

Campos principales:

```text
canal_id
user_id
ultimo_mensaje_id
```

Estado:

✅ Verificado. 【1-d6f6ca】

---

## chat_typing

Descripción:

Indicador de escritura.

Campos principales:

```text
canal_id
user_id
user_nombre
```

Estado:

✅ Verificado. 【1-d6f6ca】

---

## notifications

Descripción:

Centro de notificaciones interno.

Campos principales:

```text
user_id
client_id
type
title
message
action_url
```

Estado:

✅ Verificado. 【1-d6f6ca】

---

## push_subscriptions

Descripción:

Dispositivos suscritos a notificaciones push.

Campos principales:

```text
user_id
client_id
restaurant_id
endpoint
p256dh
auth
```

Estado:

✅ Verificado. 【1-d6f6ca】

---

# RELACIONES

```mermaid
erDiagram

CHAT_CANALES ||--o{ CHAT_MENSAJES : contains

USERS ||--o{ CHAT_MENSAJES : writes

CHAT_CANALES ||--o{ CHAT_LECTURAS : tracks

USERS ||--o{ CHAT_LECTURAS : reads

USERS ||--o{ NOTIFICATIONS : receives

USERS ||--o{ PUSH_SUBSCRIPTIONS : subscribes
```

---

# FLUJO DE MENSAJERÍA

```mermaid
sequenceDiagram

actor Usuario

participant Canal

participant Mensajes

participant Notificaciones

participant Push

Usuario->>Canal: Envía mensaje

Canal->>Mensajes: Guarda mensaje

Mensajes->>Notificaciones: Genera aviso

Notificaciones->>Push: Envía alerta

Push-->>Usuario: Notificación recibida
```

---

# INTEGRACIÓN CON OTROS MÓDULOS

El sistema de comunicación puede asociar mensajes a:

```text
Fichas Técnicas
Recetas Base
Operativas
APPCC
Tareas
```

Esto permite contextualizar conversaciones y mantener trazabilidad operativa.

Estado:

✅ Verificado. 【1-d6f6ca】

---

# USO OPERATIVO

Ejemplos:

## Comunicación de cocina

```text
Canal: cocina

Mensaje:
Falta elaborar fondo oscuro para el servicio de mañana.
```

---

## Comunicación operativa

```text
Canal: operativa

Mensaje:
La limpieza de cámara 2 queda pendiente para turno de tarde.
```

---

## Comunicación APPCC

```text
Canal: avisos

Mensaje:
Temperatura fuera de rango en cámara de congelación.
```

---

# VENTAJAS DEL SISTEMA

- Comunicación contextual.
- Comunicación integrada en la plataforma.
- Menor dependencia de herramientas externas.
- Registro histórico.
- Vinculación con tareas y operaciones.
- Escalabilidad multi-restaurante.

---

# ESTADO ACTUAL

Estado funcional:

✅ Verificado.

Estado estructural:

✅ Verificado.

Estado documental:

✅ Verificado.

---

# VISIÓN FUTURA

Líneas de evolución posibles:

- Menciones avanzadas.
- Canales por equipo.
- Chats asociados a menús.
- Chats asociados a producciones.
- Chat integrado con operativas APPCC.
- Push segmentadas por rol.
- Centro de actividad unificado.

---

# RESUMEN

El subsistema de comunicación de SYMBIO proporciona:

- Chat interno.
- Notificaciones.
- Push Notifications.
- Trazabilidad de mensajes.
- Integración operativa.

y constituye la capa de coordinación entre personas dentro de la plataforma.