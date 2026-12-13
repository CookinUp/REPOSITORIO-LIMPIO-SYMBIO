# MODULOS FUNCIONALES DE SYMBIO

Versión: Diciembre 2026

---

# 1. PRODUCTOS

Objetivo:

Gestionar todos los ingredientes y artículos utilizados por la empresa.

Funciones:

- Ingredientes
- Proveedores
- Costes
- Formatos de compra
- Mermas
- Coste real
- Auditoría de productos

Entradas:

- Datos de compra
- Proveedores

Salidas:

- Recetas Base
- Fichas Técnicas
- Compras

---

# 2. RECETAS BASE

Objetivo:

Crear elaboraciones reutilizables con coste controlado.

Funciones:

- Escandallos
- Subrecetas
- Producciones
- Costes

Entradas:

- Productos

Salidas:

- Fichas Técnicas

---

# 3. IMPORTADOR OCR

Objetivo:

Reducir el tiempo de creación documental.

Funciones:

- Importación PDF
- Importación DOCX
- Importación XLSX
- OCR Imagen
- OCR PDF
- Conversión automática a recetas

Resultado:

- Recetas Base
- Fichas Técnicas

---

# 4. FICHAS TECNICAS

Objetivo:

Centralizar toda la información operativa y económica del plato.

Funciones:

- Coste teórico
- Coste real
- Historial de costes
- Food Cost real
- PVP objetivo
- APPCC
- Complejidad operativa

---

# 5. CARTAS

Objetivo:

Gestionar la oferta comercial.

Funciones:

- Cartas
- Cartas por secciones
- KPI
- Rentabilidad
- PVP
- PDF
- Guía de sala
- Etiquetas QR

---

# 6. MENUS

Objetivo:

Gestionar eventos y menús completos.

Funciones:

- Menús
- Eventos
- Producción
- Compras
- Costes agregados
- Producción de menú

---

# 7. APPCC

Objetivo:

Garantizar la seguridad alimentaria.

Funciones:

- Plan APPCC
- Registros APPCC
- KPI APPCC
- Trazabilidad
- Alertas

---

# 8. OPERATIVAS

Objetivo:

Control y seguimiento operativo.

Funciones:

- Producción
- Tareas
- Checklists
- Seguimiento

---

# 9. DASHBOARD

Objetivo:

Visualizar el estado global de la empresa.

Funciones:

- KPI APPCC
- KPI Operativos
- KPI Cartas
- KPI Económicos
- KPI Producción

---

# 10. CONSULTORIA

Objetivo:

Dar soporte a servicios de consultoría gastronómica.

Funciones:

- Auditorías
- Informes
- Seguimiento

---

# 11. LICENCIAS Y SaaS

Objetivo:

Gestionar el modelo comercial.

Funciones:

- Licencias
- Usuarios
- Multiempresa
- Restaurantes
- Contratos

---

# 12. SUPERADMIN

Objetivo:

Administración global de la plataforma.

Funciones:

- Clientes
- Licencias
- Contratos
- Usuarios
- Supervisión

---

# RELACIONES ENTRE MODULOS

```mermaid
flowchart LR

P[Productos]
R[Recetas Base]
F[Fichas Técnicas]
C[Cartas]
M[Menús]
AP[APPCC]
KP[KPI]

P --> R
R --> F
F --> C
F --> M
M --> AP

C --> KP
M --> KP
AP --> KP
```