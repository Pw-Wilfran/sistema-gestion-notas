# Guía de Recuperaciones (Recovery)

Esta guía describe cómo funciona el sistema de recuperaciones y cómo usar los endpoints.

## 📋 Conceptos Básicos

Las **recuperaciones** permiten a un estudiante mejorar una nota reprobada en un periodo académico.

### Reglas Importantes:
1. ✅ Solo se puede recuperar materias **perdidas** (FAILED)
2. ✅ Solo una recuperación por **estudiante, materia y periodo**
3. ✅ El **periodo debe estar cerrado**
4. ✅ El **docente debe estar asignado** a la materia y grupo
5. ✅ No se puede editar una recuperación ya **aprobada o fallida**
6. ✅ Se puede cancelar una recuperación para volver al estado original

---

## 🔄 Flujo Completo

```
1. Cerrar Periodo
   ↓
2. Calcular Resultados del Periodo
   ↓
3. Verificar Elegibilidad
   ↓
4. Registrar Recuperación
   ↓
5. Actualizar Resultado del Periodo (automático)
   ↓
6. (Opcional) Cancelar Recuperación
```

---

## 🚀 Endpoints

### 1. Verificar Elegibilidad

Antes de registrar una recuperación, verifica si el estudiante es elegible.

**Endpoint**: `POST /api/recoveries/check-eligibility`

**Body**:
```json
{
    "enrollment_id": 1,
    "course_subject_id": 1,
    "period_id": 1
}
```

**Respuesta Exitosa**:
```json
{
    "eligible": true,
    "previous_score": 2.5,
    "passing_score": 3.0
}
```

**Respuesta No Elegible**:
```json
{
    "eligible": false,
    "reason": "La materia ya está aprobada."
}
```

---

### 2. Registrar una Recuperación

**Endpoint**: `POST /api/recoveries`

**Body**:
```json
{
    "enrollment_id": 1,
    "course_subject_id": 1,
    "period_id": 1,
    "teacher_id": 1,
    "recovery_score": 3.8,
    "recovery_date": "2026-06-15",
    "activities_done": "Taller 1, Taller 2, Evaluación escrita",
    "achievements": "Resuelve ecuaciones lineales y cuadráticas",
    "observations": "Presentó la recuperación en la fecha establecida",
    "attempt_number": 1
}
```

**Respuesta**:
```json
{
    "message": "Recuperación registrada exitosamente.",
    "data": {
        "id": 1,
        "enrollment_id": 1,
        "course_subject_id": 1,
        "period_id": 1,
        "teacher_id": 1,
        "previous_score": 2.5,
        "recovery_score": 3.8,
        "final_score": 3.0,
        "status": "APPROVED",
        // ... más campos
    }
}
```

#### Nota sobre el cálculo de final_score:
- El sistema usa el **Modelo 2 (MINIMUM)** por defecto
- Si la nota de recuperación es >= nota de aprobación: final_score = nota mínima de aprobación
- Si la nota de recuperación es < nota de aprobación: final_score = nota de recuperación
- Esto es la práctica común en Latinoamérica

---

### 3. Listar Recuperaciones

**Endpoint**: `GET /api/recoveries`

**Filtros**:
- `enrollment_id`: Filtrar por estudiante
- `period_id`: Filtrar por periodo
- `section_id`: Filtrar por sección
- `status`: Filtrar por estado (PENDING, APPROVED, FAILED, CANCELLED)

**Ejemplo**:
```
GET /api/recoveries?period_id=1&section_id=1&status=APPROVED
```

---

### 4. Ver Detalle de una Recuperación

**Endpoint**: `GET /api/recoveries/{recovery_id}`

---

### 5. Actualizar una Recuperación

Solo se puede actualizar si el estado es **PENDING o CANCELLED**.

**Endpoint**: `PUT /api/recoveries/{recovery_id}` o `PATCH /api/recoveries/{recovery_id}`

**Body**:
```json
{
    "recovery_score": 4.0,
    "observations": "Nota ajustada después de revisión"
}
```

---

### 6. Cancelar una Recuperación

Cancela la recuperación y **restaura el PeriodResult a su estado original**.

**Endpoint**: `PATCH /api/recoveries/{recovery_id}/cancel`

**Respuesta**:
```json
{
    "message": "Recuperación cancelada exitosamente. El resultado del periodo ha sido restaurado.",
    "data": { ... }
}
```

---

## 📊 Estados de una Recuperación

| Estado | Descripción |
|--------|-------------|
| `PENDING` | Creada pero no procesada |
| `APPROVED` | El estudiante aprobó la recuperación |
| `FAILED` | El estudiante no aprobó la recuperación |
| `CANCELLED` | La recuperación fue cancelada |

---

## 🔍 Validaciones Automáticas

El sistema realiza las siguientes validaciones automáticas:

1. **Periodo Cerrado**: No se puede crear una recuperación para un periodo abierto
2. **Resultado Existente**: Debe haber un PeriodResult para esa materia y periodo
3. **Materia Perdida**: El resultado debe estar FAILED
4. **Sin Recuperación Anterior**: No puede haber una recuperación previa no cancelada
5. **Docente Asignado**: El docente debe estar asignado a la materia y grupo
6. **Nota en Rango**: La nota de recuperación debe estar dentro del rango del sistema de calificación

---

## 💡 Ejemplo de Uso Completo

### Paso 1: Cerrar el Periodo
```json
POST /api/period-closings/close
{
    "period_id": 1
}
```

### Paso 2: Calcular Resultados
```json
POST /api/periods/1/calculate-results
```

### Paso 3: Verificar Elegibilidad
```json
POST /api/recoveries/check-eligibility
{
    "enrollment_id": 1,
    "course_subject_id": 1,
    "period_id": 1
}
```

### Paso 4: Registrar la Recuperación
```json
POST /api/recoveries
{
    "enrollment_id": 1,
    "course_subject_id": 1,
    "period_id": 1,
    "teacher_id": 1,
    "recovery_score": 3.8,
    "activities_done": "Taller de repaso, Evaluación final",
    "observations": "Excelente desempeño en la recuperación"
}
```

### Paso 5: Ver los Resultados
Ahora el `PeriodResult` del estudiante tendrá la nota actualizada y el estado APPROVED.

---

## ⚠️ Errores Comunes

| Error | Causa | Solución |
|-------|-------|----------|
| "No se puede registrar una recuperación para un periodo que no está cerrado" | El periodo aún está abierto | Primero cierra el periodo |
| "No se encontró un resultado de periodo previo" | No hay PeriodResult | Primero calcula los resultados del periodo |
| "La materia ya está aprobada, no requiere recuperación" | El resultado es APPROVED | No hay necesidad de recuperación |
| "Ya existe una recuperación para este estudiante" | Hay una recuperación no cancelada | Cancela la recuperación anterior primero |
| "El docente no está asignado a esta materia" | El docente no está en el AcademicAssignment | Asigna el docente primero |
| "No se puede modificar una recuperación que ya ha sido aprobada o fallida" | El estado es APPROVED o FAILED | Solo se editan recuperaciones PENDING o CANCELLED |
