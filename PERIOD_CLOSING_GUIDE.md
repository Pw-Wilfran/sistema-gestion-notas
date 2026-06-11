# Guía Completa de Cierre de Periodo (PERIOD_CLOSING)

## 📋 Descripción

El cierre de periodo es el proceso que convierte la información temporal (actividades y notas) en resultados académicos oficiales. Es un proceso crítico que debe cumplir con todas las reglas de negocio para garantizar la integridad de los datos.

## 🔢 Reglas de Negocio (15 Reglas)

### Regla 1: Validar Periodo Activo
- **Solo se pueden cerrar periodos con estado ACTIVE**
- No se puede cerrar periodos INACTIVE o CLOSED

### Regla 2: Validar Actividades
- Debe existir al menos una actividad por periodo
- No se puede cerrar el periodo si no hay actividades

### Regla 3: Validar Porcentajes
- Las actividades de una asignación deben sumar **exactamente 100%**
- Si suman más o menos, el cierre no se realiza

### Regla 4: Validar Notas Faltantes
- Cada estudiante debe tener nota en **todas** las actividades
- No se puede cerrar el periodo si hay notas faltantes

### Regla 5: Calcular PERIOD_RESULT
- Genera automáticamente los resultados del periodo para todos los estudiantes
- Calcula el promedio ponderado basado en las notas y pesos

### Regla 6: Validar Resultados Completos
- Asegura que se genere PERIOD_RESULT para todos los estudiantes
- Valida que no haya resultados vacíos

### Regla 7: Crear Registro de Cierre
- Guarda el registro de cierre en PERIOD_CLOSING
- Registra: fecha, usuario, observaciones, estadísticas

### Regla 8: Cambiar Estado del Periodo
- El periodo pasa de ACTIVE a CLOSED

### Regla 9: Bloquear Actividades
- Después del cierre, **no se puede crear/editar/eliminar actividades**

### Regla 10: Bloquear Notas
- Después del cierre, **no se puede crear/editar/eliminar notas**

### Regla 11: Habilitar Recuperaciones
- Cuando el periodo está cerrado, se pueden crear recuperaciones
- Solo para PERIOD_RESULT con estado FAILED

### Regla 12: Auditoría
- Registra todo en la tabla AUDIT
- Incluye: usuario, acción, datos antiguos y nuevos, IP

### Regla 13: Idempotencia
- **No se puede cerrar el mismo periodo dos veces**
- El sistema valida que no haya un cierre previo

### Regla 14: Transacción
- Todo el proceso es una transacción
- Si algo falla, se hace ROLLBACK completo

### Regla 15: Generar Elegibles para Recuperación
- Al finalizar el cierre, muestra la lista de estudiantes FAILED
- Lista: estudiante, materia, nota original

## 🌐 Endpoints

### 1. Cerrar Periodo
- **Método**: POST
- **Ruta**: `/api/periods/close`
- **Body**:
```json
{
  "period_id": 1,
  "observations": "Cierre de periodo ordinario"
}
```

- **Respuesta Exitosa (200)**:
```json
{
  "message": "Periodo cerrado exitosamente.",
  "data": {
    "period_closing": {...},
    "total_students": 30,
    "period_results_generated": 150,
    "failed_students": 5,
    "failed_students_list": [
      {
        "enrollment_id": 1,
        "student_name": "Juan Pérez",
        "course_subject_id": 1,
        "subject_name": "Matemáticas",
        "previous_score": 2.5
      }
    ]
  }
}
```

### 2. Ver Cierre de Periodo
- **Método**: GET
- **Ruta**: `/api/period-closings/{periodClosingId}`

### 3. Reabrir Periodo
- **Método**: POST
- **Ruta**: `/api/periods/{periodId}/reopen`

## 📊 Flujo Completo

### Paso 1: Preparar el Periodo
1. Crear actividades (suman 100%)
2. Registrar todas las notas de los estudiantes
3. Verificar que no haya faltantes

### Paso 2: Cerrar el Periodo
1. Llamar al endpoint `/api/periods/close`
2. Revisar la lista de estudiantes FAILED

### Paso 3: Proceso de Recuperaciones
1. Crear recuperaciones para estudiantes FAILED
2. Procesar recuperaciones
3. Los PERIOD_RESULT se actualizan automáticamente

### Paso 4: Generar Boletines
1. Generar REPORT_CARD
2. Incluye PERIOD_RESULT actualizado

## ⚠️ Errores Comunes y Soluciones

| Error | Causa | Solución |
|-------|-------|----------|
| "El periodo no está activo. Estado actual: CLOSED" | Periodo ya cerrado | No hay acción necesaria |
| "No hay actividades registradas para este periodo" | No hay actividades | Crear actividades antes de cerrar |
| "Las actividades de la asignación X suman Y% pero deben sumar 100%" | Porcentajes incorrectos | Ajustar porcentajes de actividades |
| "El estudiante X no tiene nota para la actividad Y" | Nota faltante | Registrar la nota antes de cerrar |
| "No se puede crear una actividad porque el periodo está cerrado" | Periodo cerrado | Reabrir el periodo o esperar el siguiente |
| "No se pueden registrar notas porque el periodo está cerrado" | Periodo cerrado | Reabrir el periodo o usar recuperaciones |

## 🔄 Reabrir un Periodo

Si necesitas corregir algo después del cierre:
1. Usa `/api/periods/{periodId}/reopen`
2. Corrige los datos (actividades, notas)
3. Vuelve a cerrar el periodo

## 📁 Estructura de Datos

### PERIOD_CLOSING
- id
- period_id (FK a PERIOD)
- closed_by (FK a USER)
- closed_at (datetime)
- observations (string)
- total_students (integer)
- total_results_generated (integer)
- created_at, updated_at

### AUDIT (Registro de Auditoría)
- id
- user_id (FK a USER)
- affected_table (string)
- action (string: "PERIOD CLOSED", "PERIOD REOPENED")
- old_data (json)
- new_data (json)
- created_at (datetime)
- ip_address (string)

## 💡 Mejoras del Sistema

1. **Validaciones Mejoradas**: Todas las reglas de negocio se implementan
2. **Transacción**: Todo o nada, garantiza integridad
3. **Estadísticas**: Muestra resultados del cierre
4. **Lista de Recuperables**: Identifica estudiantes elegibles
5. **Bloqueo**: Prevents cambios accidental después del cierre
6. **Auditoría**: Registro completo de todas las acciones

## 🎯 Orden Correcto de Operaciones

1. GRADE (Registrar notas)
2. PERIOD_RESULT (Calcular resultados) → ¡Ahora automático!
3. PERIOD_CLOSING (Cerrar periodo)
4. RECOVERY (Recuperaciones)
5. FINAL_SUBJECT_RESULT (Resultados finales por materia)
6. FINAL_RESULT (Resultados finales generales)
7. REPORT_CARD (Generar boletines)
