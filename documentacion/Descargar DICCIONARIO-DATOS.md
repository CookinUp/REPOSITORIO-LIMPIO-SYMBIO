# DICCIONARIO DE DATOS DE SYMBIO

**Versión documental:** diciembre de 2026  
**Base analizada:** `g302224_symbio_dev`  
**Base de producción equivalente:** `g302224_symbio_db`  
**Fuente:** exportación CSV de desarrollo facilitada para documentar exclusivamente la estructura.

---

## 1. Alcance y limitaciones

Este documento recoge las estructuras de columnas detectadas en la exportación CSV. No reproduce datos de ejemplo.

> **Importante:** la exportación CSV concatena las tablas, pero no conserva el nombre físico de cada tabla, los tipos SQL, las claves primarias, las claves foráneas, los índices ni las restricciones. Por ello, cada bloque se identifica con un número de estructura y una entidad funcional inferida por sus columnas. La inferencia debe confirmarse contra `INFORMATION_SCHEMA` o `SHOW CREATE TABLE` antes de considerarla nombre físico definitivo.

**Resumen verificado:**

- Estructuras detectadas: **94**.
- Todas las estructuras detectadas comienzan por una columna `id`.
- Se documentan nombres de columnas, orden y ámbito funcional probable.
- No se documentan valores, personas, direcciones, IP ni otros datos de las filas.

---

## 2. Mapa lógico de dominios

```mermaid
flowchart TD
  SAAS[Clientes, restaurantes, licencias y usuarios]
  CAT[Proveedores, albaranes y productos]
  GASTRO[Recetas, semielaborados y fichas técnicas]
  OFERTA[Cartas y menús]
  OPS[Compras, producción y operativas]
  APPCC[APPCC y registros]
  BI[Dashboard, KPI e informes]
  ADMIN[Consultoría, contratos y facturación]
  SAAS --> CAT
  CAT --> GASTRO
  GASTRO --> OFERTA
  OFERTA --> OPS
  OPS --> APPCC
  APPCC --> BI
  SAAS --> ADMIN
  ADMIN --> BI
```

---

## 3. Convenciones de campos

- `id`: identificador interno de la entidad.
- `uuid`: identificador universal cuando está presente.
- `client_id`: ámbito de cliente o empresa.
- `restaurant_id`: ámbito de restaurante.
- `user_id` / `created_by`: usuario relacionado o creador.
- `created_at` / `updated_at`: trazabilidad temporal.
- `is_active` / `activo`: estado lógico.
- Los campos terminados en `_id` son candidatos a relación, pero la exportación no confirma claves foráneas.

---

## 4. Catálogo físico de estructuras

### Estructura 001: Encuestas de eliminación de cuenta

- **Área funcional probable:** RGPD
- **Línea inicial en la exportación:** 1
- **Número de columnas:** 11
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, deletion_month, reason, comment_redacted, plan_category, product_version, usage_days_bucket, restaurants_bucket, recipes_bucket, products_bucket, created_at
```

### Estructura 002: Registro de auditoría

- **Área funcional probable:** Auditoría
- **Línea inicial en la exportación:** 4
- **Número de columnas:** 9
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, user_id, client_id, action, entity_type, entity_id, details, ip_address, created_at
```

### Estructura 003: Entidad no identificada por nombre

- **Área funcional probable:** Pendiente de identificar
- **Línea inicial en la exportación:** 3267
- **Número de columnas:** 7
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, name, icon_file, is_official, notes, sort_order
```

### Estructura 004: Cierres mensuales APPCC

- **Área funcional probable:** APPCC
- **Línea inicial en la exportación:** 3283
- **Número de columnas:** 14
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, restaurant_id, client_id, mes_anio, total_registros, registros_correctos, registros_incidencias, registros_pendientes, porcentaje_cumplimiento, cerrado_por_id, cerrado_por_nombre, cerrado_at, pdf_url, notas
```

### Estructura 005: Equipos o puntos de control APPCC

- **Área funcional probable:** APPCC
- **Línea inicial en la exportación:** 3284
- **Número de columnas:** 16
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, restaurant_id, client_id, nombre, tipo, ubicacion, descripcion, temperatura_min, temperatura_max, periodicidad, hora_control, qr_code, activo, created_by, created_at, updated_at
```

### Estructura 006: Entidad no identificada por nombre

- **Área funcional probable:** Pendiente de identificar
- **Línea inicial en la exportación:** 3355
- **Número de columnas:** 7
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, codigo, nombre, descripcion, orden, activa_por_defecto, condicion_activacion
```

### Estructura 007: Entidad no identificada por nombre

- **Área funcional probable:** Pendiente de identificar
- **Línea inicial en la exportación:** 3370
- **Número de columnas:** 7
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, registro_id, nombre, dni, apto, sort_order, created_at
```

### Estructura 008: Entidad no identificada por nombre

- **Área funcional probable:** Pendiente de identificar
- **Línea inicial en la exportación:** 3383
- **Número de columnas:** 11
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, nombre, tipo, temperatura_min, temperatura_max, periodicidad, descripcion, referencia_legal, aviso_limites, schema_version, es_global
```

### Estructura 009: Entidad vinculada a restaurante

- **Área funcional probable:** Multiempresa
- **Línea inicial en la exportación:** 3407
- **Número de columnas:** 33
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, equipo_id, restaurant_id, client_id, fecha, hora, temperatura, valor_numerico, estado, observaciones, producto_limpieza, metodo_limpieza, superficie_zona, punto_medicion, verificado_por, codigo_equipo, nombre_item, foto_url, accion_correctora, accion_fecha, firmado_por_id, firmado_por_nombre, firmado_at, validado, validado_por_id, validado_por_nombre, validado_at, mes_cerrado, mes_anio, created_at, formador_empresa, formador_cif, formador_direccion
```

### Estructura 010: Registros APPCC v2

- **Área funcional probable:** APPCC
- **Línea inicial en la exportación:** 3408
- **Número de columnas:** 26
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, uuid, client_id, restaurant_id, equipo_id, tipo_registro, schema_version, fecha, hora, estado, observaciones, accion_correctora, accion_fecha, firmado_por_id, firmado_por_nombre, firmado_at, validado, validado_por_id, validado_por_nombre, validado_at, mes_anio, mes_cerrado, legacy_registro_id, legacy_unparsed, created_at, updated_at
```

### Estructura 011: Entidad no identificada por nombre

- **Área funcional probable:** Pendiente de identificar
- **Línea inicial en la exportación:** 3414
- **Número de columnas:** 7
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, registro_id, nombre, dni, apto, firma_url, sort_order
```

### Estructura 012: Entidad no identificada por nombre

- **Área funcional probable:** Pendiente de identificar
- **Línea inicial en la exportación:** 3419
- **Número de columnas:** 8
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, registro_id, materia, proveedor, lote, cantidad, unidad, sort_order
```

### Estructura 013: Controles críticos APPCC

- **Área funcional probable:** APPCC
- **Línea inicial en la exportación:** 3420
- **Número de columnas:** 9
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, registro_id, hora, etapa, parametro, limite_critico, valor_obtenido, conforme, sort_order
```

### Estructura 014: Recetas base

- **Área funcional probable:** Recetas
- **Línea inicial en la exportación:** 3445
- **Número de columnas:** 36
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, client_id, family_id, partida_id, station_id, name, elaboration, description, notes, ingredients_text, prep_time, net_quantity, net_unit, portions, fecha_creacion, portioned_grams, conservation_code, conservation_notes, no_official_allergens, is_vegan, is_vegetarian, non_food_cost, total_cost, cost_per_portion, cost_per_unit, weighted_waste, waste_percent, net_cost_per_unit, is_product, is_converted_to_product, product_id, created_by, is_active, created_at, updated_at
```

### Estructura 015: Entidad de recetas

- **Área funcional probable:** Recetas
- **Línea inicial en la exportación:** 4282
- **Número de columnas:** 12
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, base_recipe_id, ingredient_name, step, temperature, table_color, is_critical, time_spec, corrective_measures, sort_order, created_at
```

### Estructura 016: Entidad de recetas

- **Área funcional probable:** Recetas
- **Línea inicial en la exportación:** 6650
- **Número de columnas:** 30
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, base_recipe_id, fase_codigo, fase_nombre, descripcion_control, orden, peligro_biologico, peligro_quimico, peligro_fisico, frecuencia_medidas, responsable_medidas, medidas_preventivas, es_pcc, justificacion_pcc, limite_critico, metodo_control, frecuencia_control, responsable_control, acciones_correctoras, responsable_correctoras, registros_control, responsable_verificacion, metodo_verificacion, frecuencia_verificacion, registros_verificacion, procedimientos_verificacion, observaciones, generado_automaticamente, created_at, updated_at
```

### Estructura 017: Entidad no identificada por nombre

- **Área funcional probable:** Pendiente de identificar
- **Línea inicial en la exportación:** 6778
- **Número de columnas:** 3
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, name, is_active
```

### Estructura 018: Entidad de recetas

- **Área funcional probable:** Recetas
- **Línea inicial en la exportación:** 6782
- **Número de columnas:** 13
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, base_recipe_id, product_id, sub_recipe_id, quantity, unit, unit_price, cost, waste_percent, sort_order, created_at, updated_at
```

### Estructura 019: Entidad vinculada a restaurante

- **Área funcional probable:** Multiempresa
- **Línea inicial en la exportación:** 12150
- **Número de columnas:** 18
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, uuid, client_id, business_client_id, restaurant_id, title, service_type, description, applies_vat, vat_rate, subtotal, vat_amount, total, status, notes, valid_until, created_at, updated_at
```

### Estructura 020: Entidad no identificada por nombre

- **Área funcional probable:** Pendiente de identificar
- **Línea inicial en la exportación:** 12151
- **Número de columnas:** 8
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, budget_id, service_id, description, quantity, unit_price, subtotal, sort_order
```

### Estructura 021: Entidad de clientes

- **Área funcional probable:** Clientes
- **Línea inicial en la exportación:** 12152
- **Número de columnas:** 26
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, client_id, nif, name, address, postal_code, city, province, country, phone, email, website, contact_name, contact_role, contact_phone, contact_email, payment_method, applies_vat, vat_rate, logo_url, notes, is_active, created_by, created_at, updated_at
```

### Estructura 022: Entidad vinculada a restaurante

- **Área funcional probable:** Multiempresa
- **Línea inicial en la exportación:** 12158
- **Número de columnas:** 36
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, client_id, restaurant_id, business_client_id, chef_ejecutivo_id, chef_id, name, season, year, objetivo_food_cost, precio_medio_comida, coste_medio_comida, precio_medio_plato, objetivo_coste_staff, objetivo_coste_personal_dia, precio_medio_bebida, precio_pan_cubierto, ticket_medio_pax, cubiertos_previstos_dia, ratio_staff_objetivo, coste_previsto_staff_dia, food_cost_previsto_dia, ratio_coste_fabricacion, coste_fabricacion_previsto, facturacion_comida_prevista_dia, coste_fabricacion_dia, beneficio_bruto_previsto_dia, nivel_complejidad, consumo_medio_comensal, notes, created_by, is_active, en_vigor, created_at, updated_at
```

### Estructura 023: Entidad de cartas

- **Área funcional probable:** Cartas
- **Línea inicial en la exportación:** 12161
- **Número de columnas:** 8
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, carta_id, seccion_id, ficha_id, sort_order, pvp_carta, is_active
```

### Estructura 024: Entidad de cartas

- **Área funcional probable:** Cartas
- **Línea inicial en la exportación:** 12224
- **Número de columnas:** 14
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, carta_id, fecha_revision, fecha_inicio, fecha_fin, fecha_revision_anterior, dias_periodo, cubiertos_periodo, cubiertos_dia_real, facturacion_dia_real, facturacion_total, notas, created_at
```

### Estructura 025: Entidad de cartas

- **Área funcional probable:** Cartas
- **Línea inicial en la exportación:** 12227
- **Número de columnas:** 15
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, revision_id, carta_id, ficha_id, seccion_id, nombre_plato, uds_vendidas, food_cost, pvp_sin_iva, margen_bruto, margen_contribucion, clasificacion, clasificacion_global, facturacion
```

### Estructura 026: Entidad de cartas

- **Área funcional probable:** Cartas
- **Línea inicial en la exportación:** 12292
- **Número de columnas:** 7
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, carta_id, client_id, nombre, sort_order, created_at, updated_at
```

### Estructura 027: Entidad de cartas

- **Área funcional probable:** Cartas
- **Línea inicial en la exportación:** 12299
- **Número de columnas:** 13
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, carta_id, revision_id, posicion_id, posicion_nombre, cantidad, salario_bruto_mes, costes_laborales, horas_contrato, turnos_partidos, tipo_contrato, fecha_revision
```

### Estructura 028: Entidad de cartas

- **Área funcional probable:** Cartas
- **Línea inicial en la exportación:** 12300
- **Número de columnas:** 14
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, estructura_id, carta_id, posicion_id, posicion_nombre, cantidad, salario_bruto_mes, porcentaje_costes_laborales, costes_laborales_mes, coste_total_mes, horas_contrato, n_turnos_partidos, tipo_contrato, created_at
```

### Estructura 029: Entidad de cartas

- **Área funcional probable:** Cartas
- **Línea inicial en la exportación:** 12301
- **Número de columnas:** 24
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, carta_id, n_partidas, staff_por_turno, turnos_partidos, kitchen_porter, dias_apertura_semana, n_servicios_dia, cubiertos_previstos_dia, facturacion_prevista_dia, facturacion_real_dia, dias_vacaciones, dias_festivos, dias_libres_semana, absentismo, cierre_vacaciones, dias_cierre_vacaciones, nivel_complejidad, ratio_staff_cubiertos, ratio_costes_laborales, notas, created_at, updated_at, vacaciones_pagadas
```

### Estructura 030: Entidad de cartas

- **Área funcional probable:** Cartas
- **Línea inicial en la exportación:** 12302
- **Número de columnas:** 28
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, carta_id, estructura_id, client_id, mes_anio, fecha_inicio, fecha_fin, cubiertos_reales_dia, facturacion_real_dia, staff_cocina_real, kp_real, productividad_real, coste_laboral_dia, coste_laboral_cubierto, ratio_costes_lab, staff_sugerido_cocina, staff_sugerido_kp, recomendacion, notas, detalle_json, dias_apertura_semana, n_servicios_dia, cubiertos_previstos_dia_config, nivel_complejidad, facturacion_prevista_dia_config, created_by, created_at, updated_at
```

### Estructura 031: Canales de chat

- **Área funcional probable:** Chat
- **Línea inicial en la exportación:** 12303
- **Número de columnas:** 10
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, restaurant_id, client_id, tipo, nombre, descripcion, icono, solo_admin_escribe, activo, created_at
```

### Estructura 032: Entidad de usuarios

- **Área funcional probable:** Usuarios
- **Línea inicial en la exportación:** 12340
- **Número de columnas:** 5
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, canal_id, user_id, ultimo_mensaje_id, updated_at
```

### Estructura 033: Mensajes de chat

- **Área funcional probable:** Chat
- **Línea inicial en la exportación:** 12364
- **Número de columnas:** 18
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, canal_id, restaurant_id, client_id, user_id, user_nombre, user_avatar, contenido, tipo, imagen_url, ref_tipo, ref_id, ref_nombre, menciones, editado, eliminado, created_at, updated_at
```

### Estructura 034: Datos de empresa

- **Área funcional probable:** Empresa
- **Línea inicial en la exportación:** 12398
- **Número de columnas:** 23
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, uuid, company_name, nombre_comercial, tax_id, address, city, province, postal_code, country, phone, email, website, payment_method, iban, banco, titular_cuenta, notas_pago, notes, logo_url, is_active, created_at, updated_at
```

### Estructura 035: Entidad no identificada por nombre

- **Área funcional probable:** Pendiente de identificar
- **Línea inicial en la exportación:** 12401
- **Número de columnas:** 8
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, code, name, description, temp_min, temp_max, icon, sort_order
```

### Estructura 036: Entidad vinculada a restaurante

- **Área funcional probable:** Multiempresa
- **Línea inicial en la exportación:** 12412
- **Número de columnas:** 18
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, client_id, business_client_id, restaurant_id, numero, fecha, descripcion, subtotal, iva_porcentaje, iva_importe, total, facturado, factura_id, notas, created_by, is_active, created_at, updated_at
```

### Estructura 037: Entidad no identificada por nombre

- **Área funcional probable:** Pendiente de identificar
- **Línea inicial en la exportación:** 12415
- **Número de columnas:** 8
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, albaran_id, trabajo_id, descripcion, cantidad, precio_unitario, subtotal, sort_order
```

### Estructura 038: Facturas / documentos económicos

- **Área funcional probable:** Facturación
- **Línea inicial en la exportación:** 12418
- **Número de columnas:** 19
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, client_id, business_client_id, restaurant_id, numero, fecha, fecha_vencimiento, descripcion, subtotal, iva_porcentaje, iva_importe, total, estado, fecha_pago, notas, created_by, is_active, created_at, updated_at
```

### Estructura 039: Entidad de clientes

- **Área funcional probable:** Clientes
- **Línea inicial en la exportación:** 12419
- **Número de columnas:** 13
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, client_id, business_client_id, concepto, fecha, cantidad, precio_unitario, total, ticket_url, notas, created_by, is_active, created_at
```

### Estructura 040: Entidad vinculada a restaurante

- **Área funcional probable:** Multiempresa
- **Línea inicial en la exportación:** 12421
- **Número de columnas:** 32
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, client_id, business_client_id, restaurant_id, numero, titulo, descripcion_breve, memoria_operaciones, condiciones, condiciones_pago, condiciones_calendario, condiciones_modificaciones, condiciones_validez, condiciones_garantia, resumen_ejecutivo, alcance_servicio, contenido_propuesta, fecha, dias_trabajo, validez_hasta, subtotal, iva_porcentaje, iva_importe, total, estado, entregado, aceptado, notas, created_by, is_active, created_at, updated_at
```

### Estructura 041: Líneas de presupuesto

- **Área funcional probable:** Facturación
- **Línea inicial en la exportación:** 12424
- **Número de columnas:** 11
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, presupuesto_id, servicio_id, descripcion, categoria, cantidad, precio_unitario, subtotal, iva_porcentaje, total, sort_order
```

### Estructura 042: Entidad de clientes

- **Área funcional probable:** Clientes
- **Línea inicial en la exportación:** 12426
- **Número de columnas:** 9
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, client_id, nombre, descripcion, precio_defecto, unidad, is_active, created_at
```

### Estructura 043: Líneas de presupuesto

- **Área funcional probable:** Facturación
- **Línea inicial en la exportación:** 12436
- **Número de columnas:** 21
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, client_id, business_client_id, restaurant_id, presupuesto_id, servicio_id, descripcion, fecha, cantidad, precio_unitario, subtotal, iva_porcentaje, iva_importe, total, cobrado, fecha_cobro, notas, created_by, is_active, created_at, updated_at
```

### Estructura 044: Entidad vinculada a restaurante

- **Área funcional probable:** Multiempresa
- **Línea inicial en la exportación:** 12438
- **Número de columnas:** 19
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, client_id, business_client_id, restaurant_id, numero, fecha_visita, hora_inicio, hora_fin, tipo_visita, personas_presentes, objetivos, observaciones, conclusiones, proximos_pasos, valoracion, created_by, is_active, created_at, updated_at
```

### Estructura 045: Entidad de usuarios

- **Área funcional probable:** Usuarios
- **Línea inicial en la exportación:** 12440
- **Número de columnas:** 11
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, uuid, user_id, device_name, device_type, fingerprint, user_agent, ip_address, is_trusted, last_seen_at, created_at
```

### Estructura 046: Entidad vinculada a restaurante

- **Área funcional probable:** Multiempresa
- **Línea inicial en la exportación:** 12449
- **Número de columnas:** 20
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, lote, public_token, public_active, public_expires_at, client_id, restaurant_id, tarea_id, nombre, elaborado, caduca, conservacion, zona_conservacion, temperatura_objetivo, chef_turno, restaurant_name, restaurant_logo, alergenos_json, cantidad, created_at
```

### Estructura 047: Alérgenos

- **Área funcional probable:** Productos
- **Línea inicial en la exportación:** 12455
- **Número de columnas:** 35
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, client_id, restaurant_id, partida_id, name, name_en, season, year, fecha_creacion, portions, composition, elaboration, presentation, photo_url, vajilla, temp_service, ratio_cost_income, non_food_cost, complexity_points, is_vegan, is_vegetarian, no_official_allergens, notes, total_cost, cost_per_portion, pvp, pvp_with_vat, pvp_deseado, vat_rate, gross_margin, created_by, is_active, created_at, updated_at
```

### Estructura 048: Entidad no identificada por nombre

- **Área funcional probable:** Pendiente de identificar
- **Línea inicial en la exportación:** 12838
- **Número de columnas:** 12
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, ficha_id, mise_en_place_id, elaboration_name, step, temperature, table_color, is_critical, time_spec, corrective_measures, sort_order
```

### Estructura 049: Entidad no identificada por nombre

- **Área funcional probable:** Pendiente de identificar
- **Línea inicial en la exportación:** 13880
- **Número de columnas:** 30
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, ficha_id, fase_codigo, fase_nombre, descripcion_control, orden, peligro_biologico, peligro_quimico, peligro_fisico, frecuencia_medidas, responsable_medidas, medidas_preventivas, es_pcc, justificacion_pcc, limite_critico, metodo_control, frecuencia_control, responsable_control, acciones_correctoras, responsable_correctoras, registros_control, responsable_verificacion, metodo_verificacion, frecuencia_verificacion, registros_verificacion, procedimientos_verificacion, observaciones, generado_automaticamente, created_at, updated_at
```

### Estructura 050: Entidad de recetas

- **Área funcional probable:** Recetas
- **Línea inicial en la exportación:** 13886
- **Número de columnas:** 5
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, ficha_id, base_recipe_id, sort_order
```

### Estructura 051: Entidad de clientes

- **Área funcional probable:** Clientes
- **Línea inicial en la exportación:** 14880
- **Número de columnas:** 15
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, ficha_id, client_id, fecha, coste_anterior, coste_nuevo, pvp_anterior, pvp_nuevo, pvp_deseado_anterior, pvp_deseado_nuevo, fc_anterior, fc_nuevo, usuario, notas, created_at
```

### Estructura 052: Entidad de recetas

- **Área funcional probable:** Recetas
- **Línea inicial en la exportación:** 14928
- **Número de columnas:** 13
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, ficha_id, product_id, sub_recipe_id, quantity, unit, unit_cost, line_cost, waste_percent, sort_order, created_at, updated_at
```

### Estructura 053: Entidad no identificada por nombre

- **Área funcional probable:** Pendiente de identificar
- **Línea inicial en la exportación:** 15802
- **Número de columnas:** 8
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, ficha_id, elaboration, tipo, conservation, observations, sort_order
```

### Estructura 054: Entidad no identificada por nombre

- **Área funcional probable:** Pendiente de identificar
- **Línea inicial en la exportación:** 18383
- **Número de columnas:** 5
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, name, is_active, created_at
```

### Estructura 055: Entidad vinculada a restaurante

- **Área funcional probable:** Multiempresa
- **Línea inicial en la exportación:** 18413
- **Número de columnas:** 27
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, uuid, client_id, plan_id, billing_cycle, status, verified_at, activated_at, demo_ends_at, grace_ends_at, current_period_start, current_period_end, cancelled_at, price_agreed, restaurant_count, notes, stripe_customer_id, stripe_subscription_id, created_at, updated_at, max_restaurants, mod_consultoria, precio_consultoria, price_monthly, price_yearly, mod_appcc_registros, precio_appcc_registros
```

### Estructura 056: Entidad vinculada a restaurante

- **Área funcional probable:** Multiempresa
- **Línea inicial en la exportación:** 18416
- **Número de columnas:** 34
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, client_id, restaurant_id, business_client_id, created_by, nombre_evento, fecha_evento, n_personas, lugar_evento, es_catering, coste_ingreso_comida, coste_ingreso_bebida, asignacion_bebidas, iva_alimentacion, iva_bebidas, descuento, pvp_recomendado, estado, estado_presupuesto, estado_evento, fecha_confirmacion, notas_confirmacion, historial_costes, datos_adicionales, alergias_restricciones, cliente_nombre, cliente_cif, cliente_telefono, cliente_email, cliente_direccion, is_active, created_at, updated_at
```

### Estructura 057: Entidad de menús

- **Área funcional probable:** Menús
- **Línea inicial en la exportación:** 18418
- **Número de columnas:** 12
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, menu_id, ficha_id, pase, es_compartir, n_platos, n_pax, coste, coste_pax, sort_order, created_at
```

### Estructura 058: Entidad de menús

- **Área funcional probable:** Menús
- **Línea inicial en la exportación:** 18422
- **Número de columnas:** 9
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, menu_id, bebida, coste_bebida, aperitivo_ficha_id, aperitivo_nombre, coste_aperitivo, created_at
```

### Estructura 059: Entidad de menús

- **Área funcional probable:** Menús
- **Línea inicial en la exportación:** 18423
- **Número de columnas:** 8
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, menu_id, task_key, completada, completed_by, completed_at, created_at, updated_at
```

### Estructura 060: Entidad de usuarios

- **Área funcional probable:** Usuarios
- **Línea inicial en la exportación:** 18433
- **Número de columnas:** 11
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, user_id, client_id, type, title, message, data, read, is_read, action_url, created_at
```

### Estructura 061: Entidad vinculada a restaurante

- **Área funcional probable:** Multiempresa
- **Línea inicial en la exportación:** 18454
- **Número de columnas:** 10
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, client_id, completed, step_empresa, step_restaurante, step_productos, step_usuario, skipped, created_at, updated_at
```

### Estructura 062: Entidad vinculada a restaurante

- **Área funcional probable:** Multiempresa
- **Línea inicial en la exportación:** 18467
- **Número de columnas:** 17
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, client_id, restaurant_id, carta_id, fecha, turno, chef_turno_id, chef_turno_nombre, estado, is_active, notas_apertura, notas_cierre, hora_apertura, hora_cierre, created_by, created_at, updated_at
```

### Estructura 063: Entidad vinculada a restaurante

- **Área funcional probable:** Multiempresa
- **Línea inicial en la exportación:** 18475
- **Número de columnas:** 11
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, client_id, restaurant_id, nombre, zona, descripcion, frecuencia, turno, sort_order, is_active, created_at
```

### Estructura 064: Entidad de recetas

- **Área funcional probable:** Recetas
- **Línea inicial en la exportación:** 18479
- **Número de columnas:** 34
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, operativa_id, tipo, nombre, descripcion, conservacion, cantidad, unidad, turno, responsable_id, responsable_nombre, estado, hora_inicio, hora_fin, caducidad, envasado_vacio, abatido, congelado, temperatura_objetivo, temperatura_real, es_critico, medida_correctora, ficha_id, base_recipe_id, limpieza_cat_id, notas, lote, etiqueta_impresa, etiqueta_cantidad, etiqueta_fecha_impresion, caducidad_manual, sort_order, created_at, updated_at
```

### Estructura 065: Entidad no identificada por nombre

- **Área funcional probable:** Pendiente de identificar
- **Línea inicial en la exportación:** 18565
- **Número de columnas:** 3
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, name, is_active
```

### Estructura 066: Entidad de clientes

- **Área funcional probable:** Clientes
- **Línea inicial en la exportación:** 18595
- **Número de columnas:** 16
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, client_id, business_client_id, budget_id, service_name, quantity, unit_price, subtotal, vat_rate, vat_amount, total, is_paid, paid_at, notes, created_at
```

### Estructura 067: Entidad de clientes

- **Área funcional probable:** Clientes
- **Línea inicial en la exportación:** 18626
- **Número de columnas:** 9
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, client_id, business_client_id, service_name, amount, advance_date, notes, created_at
```

### Estructura 068: Entidad vinculada a restaurante

- **Área funcional probable:** Multiempresa
- **Línea inicial en la exportación:** 18636
- **Número de columnas:** 23
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, code, name, description, price_monthly, price_yearly, max_restaurants, max_users, max_devices, demo_days, is_active, mod_products, mod_suppliers, mod_recipes, mod_menus_carta, mod_events, mod_operations, mod_inventory, mod_clients, mod_budgets, created_at, updated_at, mod_consultoria
```

### Estructura 069: Entidad de proveedores

- **Área funcional probable:** Proveedores
- **Línea inicial en la exportación:** 18641
- **Número de columnas:** 24
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, client_id, family_id, supplier_id, name, conservation_code, unit, format_quantity, format_unit, purchase_cost, waste_percent, unit_cost, net_weight, real_unit_cost, vat_rate, price_with_vat, is_vegan, is_semi_processed, notes, is_active, created_by, created_at, updated_at
```

### Estructura 070: Alérgenos

- **Área funcional probable:** Productos
- **Línea inicial en la exportación:** 30601
- **Número de columnas:** 8
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, product_id, allergen_id, contains, traces, may_contain, created_at
```

### Estructura 071: Entidad no identificada por nombre

- **Área funcional probable:** Pendiente de identificar
- **Línea inicial en la exportación:** 38950
- **Número de columnas:** 5
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, name, is_active, created_at
```

### Estructura 072: Entidad vinculada a restaurante

- **Área funcional probable:** Multiempresa
- **Línea inicial en la exportación:** 38992
- **Número de columnas:** 10
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, user_id, client_id, restaurant_id, endpoint, p256dh, auth, user_agent, created_at, updated_at
```

### Estructura 073: Entidad no identificada por nombre

- **Área funcional probable:** Pendiente de identificar
- **Línea inicial en la exportación:** 38993
- **Número de columnas:** 3
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, identifier, created_at
```

### Estructura 074: Entidad no identificada por nombre

- **Área funcional probable:** Pendiente de identificar
- **Línea inicial en la exportación:** 38994
- **Número de columnas:** 5
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, name, is_active, created_at
```

### Estructura 075: Entidad de licencias

- **Área funcional probable:** Licencias
- **Línea inicial en la exportación:** 38998
- **Número de columnas:** 49
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, uuid, client_id, business_client_id, chef_ejecutivo_id, chef_id, license_id, name, company_name, legal_name, tax_id, address, city, province, postal_code, country, phone, email, website, logo_url, description, sala_m2, cocina_m2, terraza_m2, otros_m2, capacity_diners, contact_name, contact_role, contact_phone, is_active, es_temporada, fecha_apertura_temporada, fecha_cierre_temporada, created_at, updated_at, m2_sala, m2_cocina, m2_terraza, m2_otros, m2_total, m2_per_diner, m2_per_chef, capacity_chefs, created_by, image_url, floor_plan_sala, floor_plan_cocina, floor_plan_otros
```

### Estructura 076: Entidad vinculada a restaurante

- **Área funcional probable:** Multiempresa
- **Línea inicial en la exportación:** 39015
- **Número de columnas:** 7
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, restaurant_id, space_type_id, name, m2, assignable
```

### Estructura 077: Entidad vinculada a restaurante

- **Área funcional probable:** Multiempresa
- **Línea inicial en la exportación:** 39067
- **Número de columnas:** 13
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, client_id, restaurant_id, tipo, fecha_cierre, fecha_inicio_periodo, items_json, total_valor, total_entradas_periodo, total_salidas_periodo, notas, created_by, created_at
```

### Estructura 078: Entidad no identificada por nombre

- **Área funcional probable:** Pendiente de identificar
- **Línea inicial en la exportación:** 39068
- **Número de columnas:** 12
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, stock_id, operativa_id, tarea_id, tipo, cantidad, cantidad_anterior, cantidad_posterior, motivo, fecha, created_by, created_at
```

### Estructura 079: Entidad vinculada a restaurante

- **Área funcional probable:** Multiempresa
- **Línea inicial en la exportación:** 39069
- **Número de columnas:** 17
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, client_id, restaurant_id, base_recipe_id, nombre, unidad, cantidad_disponible, cantidad_minima, ubicacion, fecha_produccion, fecha_caducidad, lote, notas, is_active, created_by, created_at, updated_at
```

### Estructura 080: Entidad de clientes

- **Área funcional probable:** Clientes
- **Línea inicial en la exportación:** 39070
- **Número de columnas:** 9
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, client_id, name, description, default_price, default_vat_rate, is_active, created_at
```

### Estructura 081: Entidad de usuarios

- **Área funcional probable:** Usuarios
- **Línea inicial en la exportación:** 39221
- **Número de columnas:** 9
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, uuid, user_id, device_id, refresh_token, expires_at, ip_address, is_revoked, created_at
```

### Estructura 082: Entidad no identificada por nombre

- **Área funcional probable:** Pendiente de identificar
- **Línea inicial en la exportación:** 39609
- **Número de columnas:** 4
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, name, sort_order
```

### Estructura 083: Entidad no identificada por nombre

- **Área funcional probable:** Pendiente de identificar
- **Línea inicial en la exportación:** 39720
- **Número de columnas:** 4
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, name, sort_order
```

### Estructura 084: Entidad vinculada a restaurante

- **Área funcional probable:** Multiempresa
- **Línea inicial en la exportación:** 39730
- **Número de columnas:** 8
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, client_id, restaurant_id, stock_id, tipo, mensaje, leida, created_at
```

### Estructura 085: Datos de empresa

- **Área funcional probable:** Empresa
- **Línea inicial en la exportación:** 39731
- **Número de columnas:** 17
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, company_name, nombre_comercial, tax_id, address, city, province, postal_code, country, phone, email, website, logo_url, iban, banco, notas_factura, updated_at
```

### Estructura 086: Entidad no identificada por nombre

- **Área funcional probable:** Pendiente de identificar
- **Línea inicial en la exportación:** 39733
- **Número de columnas:** 18
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, tipo, fecha, categoria, concepto, proveedor, referencia, base_imponible, iva_porcentaje, iva_importe, total, metodo_pago, deducible, notas, created_by, is_active, created_at, updated_at
```

### Estructura 087: Proveedores

- **Área funcional probable:** Proveedores
- **Línea inicial en la exportación:** 39735
- **Número de columnas:** 24
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, legacy_id, client_id, cif, name, products_desc, phone, address, postal_code, city, province, country, fax, email, website, contact_name, contact_phone, contact_email, logo_url, notes, is_active, created_by, created_at, updated_at
```

### Estructura 088: Contratos SaaS

- **Área funcional probable:** Superadmin
- **Línea inicial en la exportación:** 39952
- **Número de columnas:** 30
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, numero, client_id, license_id, fecha_contrato, fecha_inicio, fecha_fin, plan_nombre, precio_mensual_base, precio_mensual, precio_anual, iva_porcentaje, max_restaurantes, incluye_appcc, incluye_consultoria, precio_appcc, precio_consultoria_mod, permanencia_meses, forma_pago, firmado, fecha_firma, firmado_por, firmado_cargo, firmado_dni, lugar_firma, notas, clausulas_adicionales, created_by, created_at, updated_at
```

### Estructura 089: Entidad de licencias

- **Área funcional probable:** Licencias
- **Línea inicial en la exportación:** 39954
- **Número de columnas:** 25
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, client_id, license_id, numero, fecha, fecha_vencimiento, periodo_inicio, periodo_fin, descripcion, subtotal, iva_porcentaje, iva_importe, total, estado, fecha_pago, metodo_pago, notas, created_by, is_active, created_at, updated_at, cliente_nombre, cliente_nif, cliente_direccion, cliente_email
```

### Estructura 090: Líneas de factura

- **Área funcional probable:** Facturación
- **Línea inicial en la exportación:** 39959
- **Número de columnas:** 7
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, factura_id, descripcion, cantidad, precio_unitario, subtotal, sort_order
```

### Estructura 091: Entidad de licencias

- **Área funcional probable:** Licencias
- **Línea inicial en la exportación:** 39966
- **Número de columnas:** 18
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, client_id, license_id, numero, titulo, descripcion, fecha, validez_hasta, subtotal, iva_porcentaje, iva_importe, total, estado, notas, created_by, is_active, created_at, updated_at
```

### Estructura 092: Líneas de presupuesto

- **Área funcional probable:** Facturación
- **Línea inicial en la exportación:** 39970
- **Número de columnas:** 9
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, presupuesto_id, descripcion, cantidad, precio_unitario, subtotal, iva_porcentaje, total, sort_order
```

### Estructura 093: Usuarios

- **Área funcional probable:** Usuarios
- **Línea inicial en la exportación:** 39978
- **Número de columnas:** 25
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, uuid, client_id, restaurant_id, role, mod_consultoria, first_name, last_name, email, phone, password_hash, avatar_url, is_active, email_verified, email_verify_token, email_verify_expires_at, reset_token, reset_token_expires_at, last_login_at, failed_attempts, locked_until, created_at, updated_at, internal_notes, coste_cero
```

### Estructura 094: Permisos de usuario

- **Área funcional probable:** Usuarios
- **Línea inicial en la exportación:** 39983
- **Número de columnas:** 10
- **Estado del nombre:** 🟡 Inferido; pendiente de confirmar con metadatos SQL.

**Columnas, en orden:**

```text
id, user_id, module, can_view, can_create, can_edit, can_delete, can_export, created_at, updated_at
```

---

## 5. Estado de verificación

| Elemento | Estado |
|---|---|
| Nombres de columnas | ✅ Verificado desde CSV |
| Orden de columnas | ✅ Verificado desde CSV |
| Número de estructuras | ✅ Verificado desde CSV |
| Nombre físico de cada tabla | 🟡 Pendiente |
| Tipos SQL | 🟡 Pendiente |
| Claves primarias | 🟡 Pendiente |
| Claves foráneas | 🟡 Pendiente |
| Índices y restricciones | 🟡 Pendiente |
| Igualdad estructural DEV/PROD | ✅ Declarada por el propietario; pendiente de contraste automatizado |

---

## 6. Consulta recomendada para completar el diccionario físico

Para convertir este documento en un diccionario físico completo, debe exportarse únicamente metadatos desde `INFORMATION_SCHEMA.COLUMNS`, `INFORMATION_SCHEMA.KEY_COLUMN_USAGE`, `INFORMATION_SCHEMA.STATISTICS` e `INFORMATION_SCHEMA.TABLE_CONSTRAINTS`. No es necesario exportar datos de producción.

Cuando esos metadatos estén disponibles, este documento podrá incorporar:

- Nombre físico de tabla.
- Tipo y longitud de cada columna.
- Nulabilidad y valores predeterminados.
- Claves primarias y foráneas.
- Índices.
- Restricciones únicas.
- Relaciones exactas entre tablas.
