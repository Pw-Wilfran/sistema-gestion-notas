# 📊 Guía Completa de PeriodResults (Resultados del Periodo)

## 📋 Descripción General
PeriodResult es la tabla central del sistema académico. Representa el **resultado final oficial** de un estudiante en una materia para un periodo académico.

**Principios clave**:
- ❌ No se crean manualmente
- ✅ Siempre se calculan desde las notas de las actividades
- ✅ Se actualizan automáticamente cuando hay recuperaciones
- ✅ Datos congelados: se guardan el promedio, estado y escala de desempeño

---

## 🔗 Flujo Completo
```
Actividades (Activity)
  ↓
Notas (Grade)
  ↓
Validaciones:
  • Actividades suman 100%
  • Todas las actividades tienen notas
  • Periodo está ACTIVO o CLOSING
  ↓
Cálculo de promedio ponderado
  ↓
Aplicar recuperación (si existe y es mejor)
  ↓
Buscar escala de desempeño
  ↓
Determinar estado (APROBADO/REPROBADO)
  ↓
Guardar PeriodResult
```

---

## 🚀 Endpoints Disponibles
**No hay CRUD tradicional** — solo lectura y cálculo.

| Método | Endpoint | Descripción |
|--------|----------|-------------|
| GET | /api/master/period-results | Lista de resultados (con filtros) |
| GET | /api/master/period-results/{id} | Detalle de un resultado |
| POST | /api/master/periods/{period}/calculate-results | Calcular todo un periodo |
| POST | /api/master/assignments/{assignment}/calculate-results | Calcular una asignación (requiere period_id) |
| POST | /api/master/sections/{section}/calculate-results | Calcular una sección (requiere period_id) |

---

## 🔍 Filtros para Listado
Agrega estos parámetros en la URL:
- `enrollment_id`: Filtra por estudiante
- `period_id`: Filtra por periodo
- `course_subject_id`: Filtra por materia
- `approval_status`: Filtra por estado (APPROVED o FAILED)
- `per_page`: Cantidad de resultados por página

**Ejemplo**: `/api/master/period-results?period_id=1&approval_status=FAILED`

---

## ⚠️ Validaciones Importantes
El sistema valida automáticamente:

1. **Periodo abierto**: Solo se calculan resultados si el periodo está ACTIVO o CLOSING
2. **Actividades 100%**: Los porcentajes de las actividades deben sumar exactamente 100%
3. **Notas completas**: No se calculan resultados si hay actividades sin notas
4. **Matrícula activa**: Solo se incluyen estudiantes con matrícula activa
5. **Asignación activa**: Solo se calculan resultados para asignaciones activas

---

## 📝 Ejemplo: Calcular Resultados
Sigue este flujo para probar:

1. **Primero, crea actividades con porcentajes que sumen 100%**:
   ```
   Parcial 1: 30%
   Parcial 2: 30%
   Examen Final: 40%
   Total: 100% ✓
   ```

2. **Agrega notas para todos los estudiantes en todas las actividades**

3. **Calcula los resultados**:
   - Para toda la sección: `POST /api/master/sections/{sectionId}/calculate-results`
   - Para una materia: `POST /api/master/assignments/{assignmentId}/calculate-results`
   - Para todo el periodo: `POST /api/master/periods/{periodId}/calculate-results`
   - Envía el `period_id` en el cuerpo cuando sea necesario

4. **Ve los resultados**:
   - `GET /api/master/period-results`

---

## 📊 Campos de PeriodResult
| Campo | Descripción |
|-------|-------------|
| id | ID único |
| enrollment_id | Estudiante matriculado |
| period_id | Periodo académico |
| course_subject_id | Materia-grado |
| grading_scale_id | Escala de desempeño (ALTO, BÁSICO, BAJO, etc.) |
| subject_average | Promedio final calculado |
| approval_status | Estado (APPROVED o FAILED) |
| created_at | Fecha de cálculo |
| updated_at | Fecha de actualización |

---

## 🔑 Restricción de Base de Datos
Hay un índice único que previene duplicados:
```sql
UNIQUE (enrollment_id, period_id, course_subject_id)
```
Crea la migración si quieres aplicarla:
```bash
php artisan migrate
```

---

## 📚 Integración con Recuperaciones
Si un estudiante tiene una recuperación:
1. Se calcula el promedio normal de actividades
2. Si la recuperación tiene una nota mayor, se usa la nota de recuperación
3. Se actualiza el PeriodResult automáticamente

---

## 🚨 Estados de Periodo
| Estado | ¿Se puede calcular? |
|--------|---------------------|
| ACTIVE | ✅ Sí |
| CLOSING | ✅ Sí |
| CLOSED | ❌ No (datos congelados) |

---

## 💡 Tips Importantes
1. **Siempre valida los porcentajes antes de calcular**
2. **Asegúrate de que todas las notas estén ingresadas**
3. **Usa calculateForSection para calcular toda una sección**
4. **Los resultados se actualizan automáticamente con updateOrCreate**
5. **No hay forma de editar manualmente (seguridad y auditoría)**

---

## 📋 Resumen de Mejoras
- ✅ Eliminado controlador duplicado
- ✅ Mejoradas todas las validaciones
- ✅ Validación de porcentajes 100%
- ✅ Validación de notas completas
- ✅ Mejora en la determinación de nota de aprobación
- ✅ Endpoints organizados y claros
- ✅ Sin CRUD manual (seguridad)
- ✅ Guía completa de uso
