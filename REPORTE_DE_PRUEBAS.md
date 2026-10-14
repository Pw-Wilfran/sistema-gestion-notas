
# 📋 Reporte Completo de Pruebas - Sistema de Gestión de Notas

## Orden de Pruebas (Flujo Lógico)

---

## **FASE 1: CONFIGURACIÓN BÁSICA DEL SISTEMA**

### 1.1. Roles del Sistema
**Rutas:**
- `GET /api/master/roles` - Listar roles
- `POST /api/master/roles` - Crear rol
  ```json
  {
    "name": "Admin",
    "description": "Administrador del sistema",
    "is_active": true
  }
  ```
- `GET /api/master/roles/{role}` - Ver rol específico
- `PUT /api/master/roles/{role}` - Actualizar rol
- `PATCH /api/master/roles/{role}/toggle` - Activar/desactivar rol
- `DELETE /api/master/roles/{role}` - Eliminar rol

---

### 1.2. Usuarios
**Rutas:**
- `GET /api/master/users` - Listar usuarios
- `POST /api/master/users` - Crear usuario
  ```json
  {
    "first_name": "Juansss",
    "last_name": "Pérezsss",
    "email": "juanse@ejemplo.com",
    "username": "juanperezss",
    "password": "contraseña123",
    "password_confirmation": "contraseña123",
    "role_ids": [1, 2]
  }
  ```
- `GET /api/master/users/{user}` - Ver usuario
- `PUT /api/master/users/{user}` - Actualizar usuario
- `PUT /api/master/users/{user}/roles` - Sincronizar roles de usuario
  ```json
  {
    "role_ids": [1, 2]
  }
  ```
- `DELETE /api/master/users/{user}` - Eliminar usuario

---

### 1.3. Sistema de Calificación
**Rutas:**
- `GET /api/master/grading-systems` - Listar sistemas de calificación
- `POST /api/master/grading-systems` - Crear sistema de calificación
  ```json
  {
    "name": "Sistema Numérico",
    "type": "QUANTITATIVE",
    "min_value": 0,
    "max_value": 10,
    "passing_score": 6,
    "decimal_places": 2,
    "is_active": true
  }
  ```
- `GET /api/master/grading-systems/{grading_system}` - Ver sistema
- `PUT /api/master/grading-systems/{grading_system}` - Actualizar sistema
- `PATCH /api/master/grading-systems/{grading_system}/toggle` - Activar/desactivar
- `DELETE /api/master/grading-systems/{grading_system}` - Eliminar sistema

---

### 1.4. Escalas de Calificación
**Rutas:**
- `GET /api/master/grading-scales` - Listar escalas
- `POST /api/master/grading-scales` - Crear escala
  ```json
  {
    "grading_system_id": 1,
    "name": "Excelente",
    "abbreviation": "EX",
    "min_score": 9,
    "max_score": 10,
    "numeric_equivalent": 9.00,
    "is_passing": true
  }
  ```
- `GET /api/master/grading-scales/{grading_scale}` - Ver escala
- `PUT /api/master/grading-scales/{grading_scale}` - Actualizar escala
- `DELETE /api/master/grading-scales/{grading_scale}` - Eliminar escala

---

### 1.5. Institución Educativa
**Rutas:**
- `GET /api/master/institutions` - Listar instituciones
- `POST /api/master/institutions` - Crear institución
  ```json
  {
    "name": "Colegio Ejemplo",
    "slogan": "Educación para el futuro",
    "resolution": "La educación es la base de nuestrofuturo",
    "dane_code": "123456789",
    "icfes_code": "123456789",
    "nit": "900123456-7",
    "department": "Antioquia",
    "city": "Medellín",
    "district": "El Poblado",
    "address": "Calle 10 # 20-30",
    "phone": "3001234567",
    "email": "colegio@ejemplo.com",
    "website": "https://colegioejemplo.edu.co",
    "logo": "file",
    "rector_name": "María Gómez",
    "report_header": "Reporte de Pruebas",
    "report_footer": "Fecha de Generación: 2024-05-25",
    "primary_color": "#1e40af",
    "secondary_color": "#3b82f6",
    "is_active": true
  }
  ```
- `GET /api/master/institutions/{institution}` - Ver institución
- `PUT /api/master/institutions/{institution}` - Actualizar institución
- `PATCH /api/master/institutions/{institution}/toggle` - Activar/desactivar
- `DELETE /api/master/institutions/{institution}` - Eliminar institución

---

### 1.6. Configuración del Sistema
**Rutas:**
- `GET /api/master/system-settings` - Listar configuraciones
- `POST /api/master/system-settings` - Crear configuración
  ```json
  {
    "key": "max_activities_per_assignment",
    "value": "10",
    "description": "Máximo de actividades por asignación",
    "is_active": true
  }
  ```
- `GET /api/master/system-settings/key/{key}` - Buscar por clave
- `GET /api/master/system-settings/{system_setting}` - Ver configuración
- `PUT /api/master/system-settings/{system_setting}` - Actualizar
- `DELETE /api/master/system-settings/{system_setting}` - Eliminar

---

## **FASE 2: ESTRUCTURA ACADÉMICA**

### 2.1. Grados (Courses)
**Rutas:**
- `GET /api/master/courses` - Listar grados
- `POST /api/master/courses` - Crear grado
  ```json
  {
    "name": "Primero",
    "level": 1,
    "description": "Grado de primaria",
    "is_active": true
  }
  ```
- `GET /api/master/courses/{course}` - Ver grado
- `PUT /api/master/courses/{course}` - Actualizar grado
- `PATCH /api/master/courses/{course}/toggle` - Activar/desactivar
- `DELETE /api/master/courses/{course}` - Eliminar grado

---

### 2.2. Áreas de Conocimiento
**Rutas:**
- `GET /api/master/areas` - Listar áreas
- `POST /api/master/areas` - Crear área
  ```json
  {
    "name": "Ciencias Naturales",
    "description": "Área de ciencias naturales",
    "is_active": true
  }
  ```
- `GET /api/master/areas/{area}` - Ver área
- `PUT /api/master/areas/{area}` - Actualizar área
- `PATCH /api/master/areas/{area}/toggle` - Activar/desactivar
- `DELETE /api/master/areas/{area}` - Eliminar área

---

### 2.3. Materias
**Rutas:**
- `GET /api/master/subjects` - Listar materias
- `POST /api/master/subjects` - Crear materia
  ```json
  {
    "area_id": 1,
    "name": "Etica",
    "code": "ETICA",
    "description": "Materia de etica",
    "course_type": "ETICA",
    "is_active": true
  }
  ```
- `GET /api/master/subjects/{subject}` - Ver materia
- `PUT /api/master/subjects/{subject}` - Actualizar materia
- `PATCH /api/master/subjects/{subject}/toggle` - Activar/desactivar
- `DELETE /api/master/subjects/{subject}` - Eliminar materia

---

### 2.4. Año Académico
**Rutas:**
- `GET /api/master/academic-years` - Listar años académicos
- `POST /api/master/academic-years` - Crear año académico
  ```json
  {
    "institution_id": 1,
    "grading_system_id": 1,
    "year": 2024,
    "status": "ACTIVE",
    "start_date": "2024-01-15",
    "end_date": "2024-11-30",
    "is_active": true
  }
  ```
- `GET /api/master/academic-years/{academic_year}` - Ver año académico
- `PUT /api/master/academic-years/{academic_year}` - Actualizar año académico
- `PATCH /api/academic-years/{academic_year}/activate` - Activar año académico
- `PATCH /api/academic-years/{academic_year}/close` - Cerrar año académico
- `DELETE /api/master/academic-years/{academic_year}` - Eliminar año académico

---

### 2.5. Secciones
**Rutas:**
- `GET /api/master/sections` - Listar secciones
- `POST /api/master/sections` - Crear sección
  ```json
  {
    "course_id": 1,
    "academic_year_id": 1,
    "director_teacher_id": 1,
    "name": "A",
    "classroom": "A",
    "capacity": 30,
    "academic_program": "Programa de Inglés",
    "shift": "MORNING",
    "is_active": true
  }
  ```
- `GET /api/master/sections/{section}` - Ver sección
- `PUT /api/master/sections/{section}` - Actualizar sección
- `PATCH /api/master/sections/{section}/toggle` - Activar/desactivar
- `DELETE /api/master/sections/{section}` - Eliminar sección

---

### 2.6. Periodos Académicos
**Rutas:**
- `GET /api/master/periods` - Listar periodos
- `POST /api/master/periods` - Crear periodo
  ```json
  {
    "academic_year_id": 1,
    "name": "Primer Periodo",
    "number": 1,
    "percentage": 33.33,
    "status": "ACTIVE",
    "start_date": "2024-01-15",
    "end_date": "2024-04-30",
    "is_active": true
  }
  ```
- `GET /api/master/periods/{period}` - Ver periodo
- `PUT /api/master/periods/{period}` - Actualizar periodo
- `PATCH /api/master/periods/{period}/toggle` - Activar/desactivar
- `DELETE /api/master/periods/{period}` - Eliminar periodo

---

### 2.7. Materias por Grado (Course Subjects)
**Rutas:**
- `GET /api/master/course-subjects` - Listar materias por grado
- `POST /api/master/course-subjects` - Asignar materia a grado
  ```json
  {
    "course_id": 1,
    "subject_id": 1,
    "weekly_hours": 4,
    "annual_hours": 200,
    "passing_score": 6,
    "is_required": true,
    "is_active": true
  }
  ```
- `GET /api/master/course-subjects/{course_subject}` - Ver asignación
- `PUT /api/master/course-subjects/{course_subject}` - Actualizar
- `PATCH /api/master/course-subjects/{course_subject}/toggle` - Activar/desactivar
- `DELETE /api/master/course-subjects/{course_subject}` - Eliminar asignación

---

## **FASE 3: PERSONAS (Estudiantes, Profesores, Acudientes)**

### 3.1. Profesores
**Rutas:**
- `GET /api/master/teachers` - Listar profesores
- `POST /api/master/teachers` - Crear profesor
  ```json
  {
    "first_name": "Carlos",
    "last_name": "Rodríguez",
    "email": "carlos@ejemplo.com",
    "username": "carlosrodriguez",
    "password": "contraseña123",
    "password_confirmation": "contraseña123",
    "document": "1234567890",
    "phone": "3101234567",
    "is_active": true
  }
  ```
- `GET /api/master/teachers/{teacher}` - Ver profesor
- `PUT /api/master/teachers/{teacher}` - Actualizar profesor
- `PATCH /api/master/teachers/{teacher}/toggle` - Activar/desactivar
- `DELETE /api/master/teachers/{teacher}` - Eliminar profesor

---

### 3.2. Acudientes
**Rutas:**
- `GET /api/master/guardians` - Listar acudientes
- `POST /api/master/guardians` - Crear acudiente
  ```json
  {
    "first_name": "Ana",
    "last_name": "López",
    "email": "ana@ejemplo.com",
    "username": "analopez",
    "password": "contraseña123",
    "password_confirmation": "contraseña123",
    "phone": "3101234567",
    "document": "9876543210",
    "relationship": "Madre",
    "address": "Calle 10 # 20-30",
    "is_active": true
  }
  ```
- `GET /api/master/guardians/{guardian}` - Ver acudiente
- `PUT /api/master/guardians/{guardian}` - Actualizar acudiente
- `DELETE /api/master/guardians/{guardian}` - Eliminar acudiente

---

### 3.3. Estudiantes
**Rutas:**
- `GET /api/master/students` - Listar estudiantes
- `POST /api/master/students` - Crear estudiante
  ```json
  {
    "first_name": "Sofía",
    "last_name": "García",
    "email": "sofia@ejemplo.com",
    "username": "sofiagarcia",
    "password": "contraseña123",
    "password_confirmation": "contraseña123",
    "document": "1122334455",
    "birth_date": "2010-05-15",
    "phone": "3201234567",
    "is_active": true
  }
  ```
- `GET /api/master/students/{student}` - Ver estudiante
- `PUT /api/master/students/{student}` - Actualizar estudiante
- `PATCH /api/master/students/{student}/toggle` - Activar/desactivar
- `PUT /api/master/students/{student}/guardians` - Sincronizar acudientes
    ```json
    {
        "guardians": [
            {
                "id": 1,
                "is_primary": true
            },
            {
                "id": 2,
                "is_primary": false
            }
        ]
    }
    ```
- `DELETE /api/master/students/{student}` - Eliminar estudiante

---

## **FASE 4: ASIGNACIONES Y MATRÍCULAS**

### 4.1. Matrículas (Enrollments)
**Rutas:**
- `GET /api/master/enrollments` - Listar matrículas
- `POST /api/master/enrollments` - Crear matrícula
  ```json
  {
    "student_id": 1,
    "section_id": 1,
    "academic_year_id": 1,
    "status": "ACTIVE",
    "enrollment_date": "2024-01-10",
    "list_number": 1,
    "is_active": true
  }
  ```
- `GET /api/master/enrollments/{enrollment}` - Ver matrícula
- `PUT /api/master/enrollments/{enrollment}` - Actualizar matrícula
- `PATCH /api/master/enrollments/{enrollment}/toggle` - Activar/desactivar
- `DELETE /api/master/enrollments/{enrollment}` - Eliminar matrícula

---

### 4.2. Materias por Matrícula (Enrollment Subjects)
**Rutas:**
- `GET /enrollments/{enrollment}/subjects` Lista las materias de una matrícula

- `GET   /enrollment-subjects/{enrollmentSubject}` - Muestra un enrollment subject individual
- `PATCH /api/master/enrollment-subjects/{enrollmentSubject}/activate` - Activar
- `PATCH /api/master/enrollment-subjects/{enrollmentSubject}/deactivate` - Desactivar
- `DELETE /api/master/enrollment-subjects/{enrollmentSubject}` - Eliminar

---

### 4.3. Asignaciones Académicas
**Rutas:**
- `GET /api/master/academic-years/{academic_year}/assignments` - Listar asignaciones por año
- `POST /api/master/academic-years/{academic_year}/assignments` - Crear asignación
  ```json
  {
    "teacher_id": 1,
    "course_subject_id": 1,
    "section_id": 1,
    "is_active": true
  }
  ```
- `GET /api/master/assignments/{assignment}` - Ver asignación
- `PUT /api/master/assignments/{assignment}` - Actualizar asignación
{
  "teacher_id": 2,
  "rotation_group_id": null,
  "is_active": true
} solo estas se pueden actualizar
- `DELETE /api/master/assignments/{assignment}` - Eliminar asignación

---

## **FASE 5: ACTIVIDADES Y CALIFICACIONES**

### 5.1. Eventos Académicos
**Rutas:**
- `GET /api/master/academic-events` - Listar eventos
- `POST /api/master/academic-events` - Crear evento
  ```json
  {
    "academic_year_id": 1,
    "created_by": 1,
    "title": "Examen Final",
    "description": "Primer examen final del año",
    "start_date": "2024-01-15",
    "end_date": "2024-01-15",
    "type": "EXAM",
    "is_active": true
  }
  ```
- `GET /api/master/academic-events/{academic_event}` - Ver evento
- `PUT /api/master/academic-events/{academic_event}` - Actualizar evento
- `PATCH /api/master/academic-events/{academic_event}/toggle` - Activar/desactivar
- `DELETE /api/master/academic-events/{academic_event}` - Eliminar evento

---

### 5.2. Grupos de Rotación
**Rutas:**
- `GET /api/master/rotation-groups` - Listar grupos
- `POST /api/master/rotation-groups` - Crear grupo
  ```json
  {
    "section_id": 1,
    "academic_year_id": 1,
    "name": "Grupo 1",
    "description": "Grupo de rotación 1",
    "is_active": true
  }
  ```
- `GET /api/master/rotation-groups/{rotation_group}` - Ver grupo
- `PUT /api/master/rotation-groups/{rotation_group}` - Actualizar grupo
- `PATCH /api/master/rotation-groups/{rotation_group}/toggle` - Activar/desactivar
- `DELETE /api/master/rotation-groups/{rotation_group}` - Eliminar grupo

---

### 5.3. Actividades
**Rutas:**
- `GET /api/master/assignments/{assignment}/activities` - Listar actividades por asignación
- `POST /api/master/assignments/{assignment}/activities` - Crear actividad
  ```json
  {
    "assignment_id": 1,
    "period_id": 1,
    "name": "Tarea 1",
    "type": "EXAM",
    "percentage": 20,
    "max_score": 10,
    "due_date": "2024-02-15",
    "calculation_type": "PERCENTAGE",
    "is_active": true
  }
  ```
- `GET /api/master/assignments/{assignment}/activities/summary` - Resumen de actividades
- `GET /api/master/activities/{activity}` - Ver actividad
- `PUT /api/master/activities/{activity}` - Actualizar actividad
- `DELETE /api/master/activities/{activity}` - Eliminar actividad

---

### 5.4. Calificaciones
**Rutas:**
- `GET /api/master/activities/{activity}/grades` - Listar calificaciones por actividad
- `POST /api/master/activities/{activity}/grades` - Crear calificación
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
- `GET /api/master/grades/{grade}` - Ver calificación
- `PUT /api/master/grades/{grade}` - Actualizar calificación
- `DELETE /api/master/grades/{grade}` - Eliminar calificación

---

### 5.5. Asistencias
**Rutas:**
- `GET /api/master/assignments/{assignment}/attendances` - Listar asistencias
- `POST /api/master/attendances/bulk` - Registrar asistencias en lote
  ```json
  {
    "assignment_id": 1,
    "date": "2024-02-10",
    "attendances": [
      {
        "enrollment_subject_id": 1,
        "status": "PRESENT"
      }
    ]
  }
  ```
- `GET /api/master/attendances/{attendance}` - Ver asistencia
- `PUT /api/master/attendances/{attendance}` - Actualizar asistencia
- `DELETE /api/master/attendances/{attendance}` - Eliminar asistencia

---

## **FASE 6: CÁLCULOS Y CIERRES**

### 6.1. Calcular Resultados por Asignación
**Ruta:**
- `POST /api/master/assignments/{assignment}/calculate-results`
  ```json
  {}
  ```

---

### 6.2. Cerrar Periodo
**Rutas:**
- `POST /api/master/period-closings/close` - Cerrar periodo
  ```json
  {
    "period_id": 1
  }
  ```
- `GET /api/master/period-closings/{periodClosing}` - Ver cierre de periodo
- `POST /api/master/periods/{period}/reopen` - Reabrir periodo

---

### 6.3. Calcular Resultados de Periodo
**Rutas:**
- `GET /api/master/period-results` - Listar resultados de periodo
- `GET /api/master/period-results/{period_result}` - Ver resultado
- `POST /api/master/period-results/calculate` - Calcular resultados
  ```json
  {
    "period_id": 1
  }
  ```

---

### 6.4. Recuperaciones
**Rutas:**
- `GET /api/master/recoveries` - Listar recuperaciones
- `POST /api/master/recoveries` - Crear recuperación
  ```json
  {
    "period_result_id": 1,
    "score": 7.0,
    "comments": "Recuperación aprobada"
  }
  ```
- `GET /api/master/recoveries/{recovery}` - Ver recuperación
- `PUT /api/master/recoveries/{recovery}` - Actualizar recuperación

---

### 6.5. Calcular Resultados Finales por Materia
**Rutas:**
- `GET /api/master/final-subject-results` - Listar resultados
- `GET /api/master/final-subject-results/{final_subject_result}` - Ver resultado
- `POST /api/master/final-subject-results/calculate` - Calcular resultados
  ```json
  {
    "academic_year_id": 1
  }
  ```

---

### 6.6. Calcular Resultados Finales
**Rutas:**
- `GET /api/master/final-results` - Listar resultados finales
- `GET /api/master/final-results/{final_result}` - Ver resultado final
- `POST /api/master/final-results/calculate` - Calcular resultados finales
  ```json
  {
    "academic_year_id": 1
  }
  ```

---

## **FASE 7: REPORTES Y OBSERVACIONES**

### 7.1. Observaciones de Reporte
**Rutas:**
- `GET /api/master/report-observations` - Listar observaciones
- `POST /api/master/report-observations` - Crear observación
  ```json
  {
    "enrollment_id": 1,
    "period_id": 1,
    "observation": "Excelente desempeño académico",
    "type": "POSITIVE"
  }
  ```
- `GET /api/master/report-observations/{report_observation}` - Ver observación
- `PUT /api/master/report-observations/{report_observation}` - Actualizar
- `DELETE /api/master/report-observations/{report_observation}` - Eliminar

---

### 7.2. Boletines de Calificaciones
**Rutas:**
- `GET /api/master/report-cards` - Listar boletines
- `POST /api/master/report-cards/generate` - Generar boletín
  ```json
  {
    "enrollment_id": 1,
    "period_id": 1,
    "report_type": "PERIOD"
  }
  ```
- `GET /api/master/report-cards/{reportCard}` - Ver boletín
- `GET /api/master/report-cards/{reportCard}/download` - Descargar boletín
- `POST /api/master/report-cards/{reportCard}/regenerate` - Regenerar boletín

---

## 📊 Resumen del Flujo de Pruebas

1. **Configurar sistema** → Roles → Usuarios → Sistema de calificación → Institución
2. **Crear estructura académica** → Grados → Áreas → Materias → Año académico → Secciones → Periodos
3. **Registrar personas** → Profesores → Acudientes → Estudiantes
4. **Matricular y asignar** → Matrículas → Materias por matrícula → Asignaciones académicas
5. **Crear actividades** → Eventos → Actividades → Calificaciones → Asistencias
6. **Calcular y cerrar** → Resultados por asignación → Cerrar periodo → Resultados de periodo → Recuperaciones → Resultados finales
7. **Generar reportes** → Observaciones → Boletines

---

## ⚠️ Notas Importantes

- Todas las rutas están prefijadas con `/api/master`
- Algunas rutas requieren autenticación (middleware `auth:sanctum`)
- Los IDs deben existir en la base de datos antes de ser referenciados
- Los valores booleanos deben ser `true` o `false`
- Las fechas deben tener formato `YYYY-MM-DD`
- Los status comunes son: `ACTIVE`, `INACTIVE`, `CLOSED`
- Las asistencias usan: `PRESENT`, `ABSENT`, `LATE`, `JUSTIFIED`

Nuevos Endpoints

- GET /api/report-cards/student/{enrollment}/period/{period}?preview=true (Previsualización)
- GET /api/report-cards/student/{enrollment}/final (Generación final)
- POST /api/report-cards/section/{section}/period/{period} (Generación masiva)

### . Boletín Individual por Período
Endpoint: GET /api/report-cards/student/{enrollment}/period/{period}

- ¿Qué hace? : Genera el boletín de un estudiante específico para un periodo determinado.
- Lógica : Solo consulta las notas del periodo solicitado, las inasistencias de ese periodo y las observaciones correspondientes. No muestra promedios finales ni columnas de otros periodos.
- Parámetro Especial : Si agregas ?preview=true a la URL, el sistema te devolverá el PDF directamente en el navegador para verlo sin guardarlo en el servidor ni crear un registro en la base de datos.
### 2. Boletín Individual Final (Anual)
Endpoint: GET /api/report-cards/student/{enrollment}/final

- ¿Qué hace? : Genera el boletín de resumen anual de un estudiante.
- Lógica : Recopila las notas de todos los periodos del año académico, calcula la definitiva anual (usando los pesos de cada periodo), muestra el puesto en el grupo, el promedio final y el estado de promoción (si aprobó o reprobó el año).
- Parámetro Especial : También soporta ?preview=true para ver el resumen anual antes de oficializarlo.
### 3. Generación Masiva por Período (Curso Completo)
Endpoint: POST /api/report-cards/section/{section}/period/{period}

- ¿Qué hace? : Genera y guarda los boletines de todos los estudiantes activos de un curso (sección) para un periodo específico.
- Lógica : Itera sobre la lista de estudiantes y dispara el proceso de generación para cada uno. Los archivos se guardan organizados por año y periodo en el almacenamiento (Storage).
- Uso ideal : Cuando el director de grupo o la secretaría necesita imprimir todos los boletines de 6-1 al finalizar el primer periodo.
### 4. Generación Masiva Final (Curso Completo)
Endpoint: POST /api/report-cards/section/{section}/final

- ¿Qué hace? : Genera y guarda los boletines finales de todos los estudiantes de un curso.
- Lógica : Procesa el resumen anual de todo el grupo. Es el cierre definitivo del año para esa sección.
- Uso ideal : Al finalizar el año escolar para entregar los certificados finales de notas.
### 5. Descarga de Boletines Existentes
Endpoint: GET /api/report-cards/{reportCard}/download

- ¿Qué hace? : Descarga un archivo PDF que ya fue generado previamente.
- Lógica : Busca el registro en la tabla REPORT_CARD y, si el archivo existe en el disco, inicia la descarga. Evita tener que regenerar el PDF cada vez que alguien quiera consultarlo.
### 6. Listado y Detalles
- GET /api/report-cards : Lista todos los boletines generados con paginación, mostrando quién lo generó, para qué estudiante y en qué fecha.
- GET /api/report-cards/{reportCard} : Muestra la información técnica de un boletín específico (ruta del archivo, tipo, estado, tamaño, etc.).
### Resumen de Características Pro
1. Modo Preview : Al usar ?preview=true en los endpoints de estudiante, puedes probar cómo queda el diseño sin llenar el disco de archivos innecesarios.
2. Organización de Archivos : Los PDFs se guardan en rutas estructuradas: report-cards/{año}/{periodo_o_final}/{nombre_archivo}.pdf .
3. Métricas de Desempeño : La tabla de base de datos ahora guarda cuánto tiempo tardó en generarse cada PDF ( generated_seconds ) y su tamaño, lo que ayuda a monitorear la salud del servidor.
4. Dinamismo Total : Si el colegio cambia de 3 a 4 periodos, los endpoints y el Blade se adaptan automáticamente sin tocar una sola línea de código, gracias al uso de ReportType.php y el DTO ReportCardData.php .