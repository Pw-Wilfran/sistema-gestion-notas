# 📚 Guía Completa de Academic Assignments - Pruebas en Postman

## 📋 Descripción General

Las **Academic Assignments** (asignaciones académicas) relacionan:
- Un **Profesor** (`teacher_id`)
- Una **Materia-Grado** (`course_subject_id`)
- Un **Año Académico** (`academic_year_id`)
- Una **Sección** (`section_id`)
- (Opcional) Un **Grupo de Rotación** (`rotation_group_id`)

---

## 🚀 Rutas y JSONs de Prueba

### 1. Listar todas las asignaciones de un año académico
**Método**: `GET`
**URL**: `{{baseUrl}}/api/master/academic-years/{{academicYearId}/assignments

**Parámetros de filtro (Query Params)**:
- `teacher_id` (opcional)
- `section_id` (opcional)
- `course_subject_id` (opcional)

**Ejemplo**:
```
GET {{baseUrl}}/api/master/academic-years/1/assignments
```

---

### 2. Crear una nueva asignación académica
**Método**: `POST`
**URL**: `{{baseUrl}}/api/master/academic-years/{{academicYearId}}/assignments

**JSON Body**:
```json
{
  "teacher_id": 1,
  "course_subject_id": 1,
  "section_id": 1,
  "rotation_group_id": null
}
```

**✅ **Validaciones importantes**:
1. El profesor debe estar activo
2. La materia-grado debe estar activa
3. La sección debe estar activa
4. La sección debe pertenecer al mismo curso que la materia-grado
5. No puede haber una asignación duplicada con los mismos parámetros

**Nota**: El `academic_year_id` NO se envía en el cuerpo de la solicitud, ya que viene en la URL.

---

### 3. Obtener una asignación por ID
**Método**: `GET`
**URL**: `{{baseUrl}}/api/master/assignments/{{assignmentId}}

**Ejemplo**:
```
GET {{baseUrl}}/api/master/assignments/1
```

---

### 4. Actualizar una asignación académica
**Método**: `PUT`
**URL**: `{{baseUrl}}/api/master/assignments/{{assignmentId}}

**JSON Body** (solo se pueden actualizar estos campos):
```json
{
  "teacher_id": 2,
  "rotation_group_id": null,
  "is_active": true
}
```

---

### 5. Desactivar una asignación
**Método**: `DELETE`
**URL**: `{{baseUrl}}/api/master/assignments/{{assignmentId}}`

**Nota**: No se desactiva la asignación y todas sus actividades relacionadas.

---

## 📊 Relaciones Requeridas

Antes de crear una asignación, asegúrate de tener estos registros existentes en tu base de datos:

1. **Año Académico Activo
2. **Sección Activa
3. **Grado (Course)
4. **Materia (Subject)
5. **CourseSubject** (relación Grado ↔ Materia)
6. **Profesor (Teacher) Activo

---

## 💡 Ejemplo Completo de Prueba Paso a Paso

### Paso 1: Datos iniciales que necesitas
- `academic_year_id`: 1
- `teacher_id`: 1
- `course_subject_id`: 1
- `section_id`: 1

### Paso 2: Crear la asignación
```
POST {{baseUrl}}/api/master/academic-years/1/assignments
Body:
{
  "teacher_id": 1,
  "course_subject_id": 1,
  "section_id": 1,
  "rotation_group_id": null
}
```

### Paso 3: Listar todas las asignaciones del año
```
GET {{baseUrl}}/api/master/academic-years/1/assignments
```

### Paso 4: Obtener la asignación recién creada
```
GET {{baseUrl}}/api/master/assignments/1
```

---

## 🔧 Variables Postman

### Variables de entorno recomendadas
Configura estas variables en Postman para que sea más fácil:

| Variable | Valor de ejemplo |
|----------|-------------------|
| baseUrl | http://localhost |
| academicYearId | 1 |
| assignmentId | 1 |
| teacherId | 1 |
