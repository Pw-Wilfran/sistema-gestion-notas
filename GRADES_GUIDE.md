# 📝 Guía Completa de Grades (Notas) - Pruebas en Postman

## 📋 Descripción General

Las **Grades** (notas) se registran **en masa** para una actividad. Cada nota está asociada a:
- Una **Actividad** (`activity_id` - viene en la URL)
- Una **Matrícula** (`enrollment_id` - estudiante)
- Un **Usuario que califica** (`graded_by` - opcional)
- Un **Valor de la nota** (`value`)

---

## 🔑 Requisitos Previo (IMPORTANTE)

Antes de crear notas, DEBES tener:
1. ✅ Un **Sistema de Calificación** (`GradingSystem`) creado
2. ✅ Un **Año Académico** (`AcademicYear`) con el sistema de calificación asignado
3. ✅ Una **Asignación Académica** (`AcademicAssignment`)
4. ✅ Una **Actividad** (`Activity`) para esa asignación
5. ✅ Estudiantes **matriculados** (`Enrollment`)

---

## 🚀 Rutas y JSONs de Prueba

### 1. Listar las notas de una actividad
**Método**: `GET`
**URL**: `{{baseUrl}}/api/master/activities/{{activityId}}/grades

**Ejemplo**:
```
GET {{baseUrl}}/api/master/activities/1/grades
```

---

### 2. Crear/Actualizar notas en masa
**Método**: `POST`
**URL**: `{{baseUrl}}/api/master/activities/{{activityId}}/grades

**JSON Body**:
```json
{
  "graded_by": 1,
  "grades": [
    {
      "enrollment_id": 1,
      "value": 8.5
    },
    {
      "enrollment_id": 2,
      "value": 7.0
    },
    {
      "enrollment_id": 3,
      "value": 9.2
    }
  ]
}
```

---

### 3. Actualizar una nota individual
**Método**: `PUT`
**URL**: `{{baseUrl}}/api/master/grades/{{gradeId}}

**JSON Body**:
```json
{
  "value": 9.0
}
```

---

### 4. Eliminar una nota
**Método**: `DELETE`
**URL**: `{{baseUrl}}/api/master/grades/{{gradeId}}

---

## ⚠️ Validaciones y Restricciones Importantes

1. **Periodo Cerrado**: No se pueden crear notas si el periodo de la actividad está cerrado
2. **Sistema de Calificación**: Debe haber un sistema de calificación configurado para el año académico
3. **Rango de Notas**: Las notas deben estar dentro del rango definido por el sistema de calificación (`min_value` - `max_value`)
4. **Usuario Autenticado**: Si no envías `graded_by`, se usa el ID del usuario autenticado

---

## 💡 Ejemplo Completo Paso a Paso

### Paso 1: Verifica que tengas un sistema de calificación
Asegúrate de tener un `GradingSystem` con:
- `min_value`: 0
- `max_value`: 10
- Y que esté asociado a tu `AcademicYear`

### Paso 2: Crea una actividad
Crea una actividad para tu `AcademicAssignment`

### Paso 3: Registra las notas
```
POST {{baseUrl}}/api/master/activities/1/grades
Body:
{
  "graded_by": 1,
  "grades": [
    {
      "enrollment_id": 1,
      "value": 8.5
    },
    {
      "enrollment_id": 2,
      "value": 7.0
    }
  ]
}
```

### Paso 4: Lista las notas para verificar
```
GET {{baseUrl}}/api/master/activities/1/grades
```

---

## 🐛 Solución de Problemas

### Error: "No hay un sistema de calificación configurado"
- Asegúrate de que tu `AcademicYear` tenga un `grading_system_id` válido
- Asegúrate de que el `GradingSystem` exista

### Error: "La nota está fuera del rango permitido"
- Verifica los valores `min_value` y `max_value` de tu `GradingSystem`
- Asegúrate de que la nota que envíes esté dentro de ese rango

### Error: "No se ha podido identificar al usuario que califica"
- Envía `graded_by` en tu solicitud, o asegúrate de estar autenticado

### Error: "No se pueden registrar notas porque el periodo académico está cerrado"
- Abre el periodo primero, o elige una actividad de un periodo abierto
