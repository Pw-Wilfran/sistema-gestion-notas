# 📋 Guía Completa de Asistencia

## ✅ Funcionalidades Implementadas

- ✅ Registro de asistencia en masa
- ✅ Validación de matrícula activa
- ✅ Validación de periodo activo
- ✅ Validación de fecha dentro del periodo
- ✅ Validación de asignación activa
- ✅ Validación que el estudiante pertenezca a la sección
- ✅ Evitar duplicados en la misma fecha
- ✅ Campos de auditoría (quién registró y quién actualizó)
- ✅ Estadísticas de asistencia por estudiante

---

## 📊 Modelo de Datos

```
Attendance
  - id
  - enrollment_id       (FK a Enrollment)
  - assignment_id       (FK a AcademicAssignment)
  - period_id           (FK a Period)
  - date                (Fecha de la asistencia)
  - status              (PRESENT | ABSENT | LATE | JUSTIFIED)
  - observation         (Observación opcional)
  - recorded_by         (FK a User - quien registró)
  - updated_by          (FK a User - quien actualizó)
  - created_at
  - updated_at
```

---

## 🚀 Rutas y JSON de Prueba

### 1. Registrar asistencia en masa
**Método:** `POST`
**URL:** `/api/master/attendances/bulk`
**JSON Body:**
```json
{
  "assignment_id": 1,
  "period_id": 1,
  "date": "2026-06-10",
  "attendances": [
    {
      "enrollment_id": 1,
      "status": "PRESENT",
      "observation": null
    },
    {
      "enrollment_id": 2,
      "status": "ABSENT",
      "observation": "Enfermo"
    },
    {
      "enrollment_id": 3,
      "status": "LATE",
      "observation": "15 minutos tarde"
    }
  ]
}
```

### 2. Listar asistencia de una asignación
**Método:** `GET`
**URL:** `/api/master/assignments/{assignment_id}/attendances?period_id=1`

### 3. Ver una asistencia individual
**Método:** `GET`
**URL:** `/api/master/attendances/{attendance_id}`

### 4. Actualizar una asistencia
**Método:** `PUT`
**URL:** `/api/master/attendances/{attendance_id}`
**JSON Body:**
```json
{
  "status": "JUSTIFIED",
  "observation": "Justificada con certificado médico"
}
```

### 5. Eliminar una asistencia
**Método:** `DELETE`
**URL:** `/api/master/attendances/{attendance_id}`

### 6. Estadísticas de asistencia por estudiante
**Método:** `GET`
**URL:** `/api/master/enrollments/{enrollment_id}/attendance-stats?period_id=1`
**Respuesta:**
```json
{
  "total": 10,
  "present": 8,
  "absent": 1,
  "late": 1,
  "justified": 0,
  "percentage": 80.00
}
```

---

## 🔒 Validaciones

| Validación | Descripción |
|------------|-------------|
| Periodo cerrado | No permite cambios si el periodo está cerrado |
| Fecha fuera del periodo | Valida que la fecha esté entre el inicio y fin del periodo |
| Matrícula inactiva | No registra asistencia a estudiantes retirados |
| Asignación inactiva | No registra asistencia en asignaciones desactivadas |
| Estudiante no pertenece a la sección | Valida que el estudiante esté en la sección de la asignación |
| Duplicado | No permite dos registros para el mismo estudiante en la misma fecha |

---

## 📝 Pasos para Crear Migración (Opcional)

Si quieres agregar la restricción UNIQUE en la base de datos, puedes crear una migración:

```bash
php artisan make:migration add_unique_constraint_to_attendances_table --table=attendances
```

Luego editar la migración:
```php
public function up()
{
    Schema::table('attendances', function (Blueprint $table) {
        $table->unique(['enrollment_id', 'assignment_id', 'date']);
        $table->foreignId('recorded_by')->nullable()->constrained('users');
        $table->foreignId('updated_by')->nullable()->constrained('users');
    });
}

public function down()
{
    Schema::table('attendances', function (Blueprint $table) {
        $table->dropUnique(['enrollment_id', 'assignment_id', 'date']);
        $table->dropForeign(['recorded_by']);
        $table->dropForeign(['updated_by']);
        $table->dropColumn(['recorded_by', 'updated_by']);
    });
}
```

Y ejecutar:
```bash
php artisan migrate
```

> **Nota:** La restricción UNIQUE ya está implementada en la lógica de la aplicación con `updateOrCreate`, incluso sin la migración.
