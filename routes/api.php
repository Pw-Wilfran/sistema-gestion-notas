<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\AreaController;
use App\Http\Controllers\Api\SubjectController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\GradingSystemController;
use App\Http\Controllers\Api\GradingScaleController;
use App\Http\Controllers\Api\InstitutionController;
use App\Http\Controllers\Api\SystemSettingController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\TeacherController;
use App\Http\Controllers\Api\GuardianController;
use App\Http\Controllers\Api\AcademicYearController;
use App\Http\Controllers\Api\SectionController;
use App\Http\Controllers\Api\GradeController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\ResultController;
use App\Http\Controllers\Api\PeriodResultController;
use App\Http\Controllers\Api\RecoveryController;
use App\Http\Controllers\Api\FinalSubjectResultController;
use App\Http\Controllers\Api\FinalResultController;
use App\Http\Controllers\Api\PeriodClosingController;
use App\Http\Controllers\Api\PeriodController;
use App\Http\Controllers\Api\EnrollmentController;
use App\Http\Controllers\Api\AcademicEventController;
use App\Http\Controllers\Api\RotationGroupController;
use App\Http\Controllers\Api\RotationGroupSubjectController;
use App\Http\Controllers\Api\CourseSubjectController;
use App\Http\Controllers\Api\EnrollmentSubjectController;
use App\Http\Controllers\Api\AcademicAssignmentController;
use App\Http\Controllers\Api\AssignmentCatalogController;
use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\ActivityGradebookController;
use App\Http\Controllers\Api\ReportObservationController;
use App\Http\Controllers\Api\ReportCardController;


// Auth routes
Route::post('/login', [App\Http\Controllers\Api\AuthController::class, 'login']);
Route::post('/forgot-password', [App\Http\Controllers\Api\AuthController::class, 'forgotPassword'])->name('password.email');
Route::post('/reset-password', [App\Http\Controllers\Api\AuthController::class, 'resetPassword'])->name('password.update');

Route::middleware(['api', 'auth:sanctum'])->group(function () {
    Route::get('/me', [App\Http\Controllers\Api\AuthController::class, 'me']);
    Route::post('/logout', [App\Http\Controllers\Api\AuthController::class, 'logout']);
    Route::put('/change-password', [App\Http\Controllers\Api\AuthController::class, 'changePassword']);

    //users
    Route::apiResource('users', UserController::class);
    Route::put('users/{user}/roles', [UserController::class, 'syncRoles']);

    //students
    Route::apiResource('students', StudentController::class);
    Route::patch('students/{student}/toggle', [StudentController::class, 'toggle'])
        ->name('students.toggle');
    Route::put('students/{student}/guardians', [StudentController::class, 'syncGuardians'])
        ->name('students.guardians');

    //teacher
    Route::apiResource('teachers', TeacherController::class);
    Route::patch('teachers/{teacher}/toggle', [TeacherController::class, 'toggle'])
        ->name('teachers.toggle');

    //guardian
    Route::apiResource('guardians', GuardianController::class);


    Route::prefix('people')->group(function () {
        // Otros recursos que se quieran mantener bajo people si existen
    });

    // ── Roles ────────────────────────────────────────────────────────────
    Route::apiResource('roles', RoleController::class)
        ->parameters(['roles' => 'role']);
    Route::patch('roles/{role}/toggle', [RoleController::class, 'toggle'])
        ->name('roles.toggle');

    // ── Áreas ────────────────────────────────────────────────────────────
    Route::apiResource('areas', AreaController::class)
        ->parameters(['areas' => 'area']);
    Route::patch('areas/{area}/toggle', [AreaController::class, 'toggle'])
        ->name('areas.toggle');

    // ── Materias ─────────────────────────────────────────────────────────
    Route::apiResource('subjects', SubjectController::class)
        ->parameters(['subjects' => 'subject']);
    Route::patch('subjects/{subject}/toggle', [SubjectController::class, 'toggle'])
        ->name('subjects.toggle');

    // ── Grados ───────────────────────────────────────────────────────────
    Route::apiResource('courses', CourseController::class)
        ->parameters(['courses' => 'course']);
    Route::patch('courses/{course}/toggle', [CourseController::class, 'toggle'])
        ->name('courses.toggle');

    // ── Sistemas de calificación ──────────────────────────────────────────
    Route::apiResource('grading-systems', GradingSystemController::class)
        ->parameters(['grading-systems' => 'grading_system']);
    Route::patch('grading-systems/{grading_system}/toggle', [GradingSystemController::class, 'toggle'])
        ->name('grading-systems.toggle');

    // ── Escalas de calificación ───────────────────────────────────────────
    Route::apiResource('grading-scales', GradingScaleController::class)
        ->parameters(['grading-scales' => 'grading_scale']);

    // ── Institución ───────────────────────────────────────────────────────
    Route::apiResource('institutions', InstitutionController::class)
        ->parameters(['institutions' => 'institution']);
    Route::patch('institutions/{institution}/toggle', [InstitutionController::class, 'toggle'])
        ->name('institutions.toggle');

    // ── Configuración del sistema ─────────────────────────────────────────
    Route::apiResource('system-settings', SystemSettingController::class)
        ->parameters(['system-settings' => 'system_setting']);
    Route::get('system-settings/key/{key}', [SystemSettingController::class, 'findByKey'])
        ->name('system-settings.by-key');

    //sections
    Route::apiResource('sections', SectionController::class);
    Route::patch('sections/{section}/toggle', [SectionController::class, 'toggle'])
        ->name('sections.toggle');

    //academic years
    Route::apiResource('academic-years', AcademicYearController::class);
    Route::patch('academic-years/{academic_year}/toggle', [AcademicYearController::class, 'toggle'])
        ->name('academic-years.toggle');
    Route::patch('academic-years/{academic_year}/activate', [AcademicYearController::class, 'activate'])
        ->name('academic-years.activate');
    Route::patch('academic-years/{academic_year}/close', [AcademicYearController::class, 'close'])
        ->name('academic-years.close');

    // Asignaciones académicas (anidadas bajo año académico para index/store)
    Route::prefix('academic-years/{academic_year}')->group(function () {
        Route::get('assignments', [AcademicAssignmentController::class, 'index']);
        Route::post('assignments', [AcademicAssignmentController::class, 'store']);
        // Catálogos unificados: secciones, docentes, materias y grupos de rotación en 1 llamada
        Route::get('assignment-catalogs', [AssignmentCatalogController::class, 'index']);

        // Períodos anidados bajo año académico
        Route::get('periods',  [PeriodController::class, 'index']);
        Route::post('periods', [PeriodController::class, 'store']);

        // Eventos académicos anidados bajo año académico
        Route::get('events',  [AcademicEventController::class, 'index']);
        Route::post('events', [AcademicEventController::class, 'store']);

        // Matrículas anidadas bajo año académico
        Route::get('enrollments',  [EnrollmentController::class, 'index']);
        Route::post('enrollments', [EnrollmentController::class, 'store']);
    });

    // Matrículas — acciones individuales
    Route::get('enrollments/{enrollment}',              [EnrollmentController::class, 'show']);
    Route::put('enrollments/{enrollment}',              [EnrollmentController::class, 'update']);
    Route::delete('enrollments/{enrollment}',           [EnrollmentController::class, 'destroy']);
    Route::post('enrollments/{enrollment}/withdraw',    [EnrollmentController::class, 'withdraw']);

    // Eventos académicos — acciones individuales
    Route::get('events/{academicEvent}',    [AcademicEventController::class, 'show']);
    Route::put('events/{academicEvent}',    [AcademicEventController::class, 'update']);
    Route::delete('events/{academicEvent}', [AcademicEventController::class, 'destroy']);

    //rotation groups
    Route::apiResource('rotation-groups', RotationGroupController::class);
    Route::patch('rotation-groups/{rotation_group}/toggle', [RotationGroupController::class, 'toggle'])
        ->name('rotation-groups.toggle');
    Route::post('rotation-groups/{rotation_group}/rotate', [RotationGroupController::class, 'executeRotation'])
        ->name('rotation-groups.rotate');
    Route::get('rotation-groups/{rotation_group}/students', [RotationGroupController::class, 'getGroupStudents'])
        ->name('rotation-groups.students.index');
    Route::post('rotation-groups/{rotation_group}/students/sync', [RotationGroupController::class, 'syncGroupStudents'])
        ->name('rotation-groups.students.sync');

    //rotation group subjects
    Route::get('rotation-groups/{rotation_group}/subjects', [RotationGroupSubjectController::class, 'index']);
    Route::post('rotation-groups/{rotation_group}/subjects', [RotationGroupSubjectController::class, 'store']);
    Route::delete('rotation-groups/{rotation_group}/subjects/{course_subject}', [RotationGroupSubjectController::class, 'destroy']);
    Route::patch('rotation-groups/{rotation_group}/subjects/{course_subject}/toggle', [RotationGroupSubjectController::class, 'toggle']);

    //course subjects
    Route::apiResource('course-subjects', CourseSubjectController::class);
    Route::patch('course-subjects/{course_subject}/toggle', [CourseSubjectController::class, 'toggle'])
        ->name('course-subjects.toggle');

    //enrollment subjects
    // Ruta para listar materias de una matrícula (usa el método index que ya existe)
    Route::get('enrollments/{enrollment}/subjects', [EnrollmentSubjectController::class, 'index'])
        ->name('enrollments.subjects.index');
    // Ruta para mostrar un enrollment subject individual
    Route::get('enrollment-subjects/{enrollmentSubject}', [EnrollmentSubjectController::class, 'show'])
        ->name('enrollment-subjects.show');
    // Rutas de activate/deactivate
    Route::patch(
        'enrollment-subjects/{enrollmentSubject}/activate',
        [EnrollmentSubjectController::class, 'activate']
    );
    Route::patch(
        'enrollment-subjects/{enrollmentSubject}/deactivate',
        [EnrollmentSubjectController::class, 'deactivate']
    );


    // Acciones individuales sin prefijo de año
    Route::prefix('assignments')->group(function () {
        Route::get('{assignment}',      [AcademicAssignmentController::class, 'show']);
        Route::put('{assignment}',      [AcademicAssignmentController::class, 'update']);
        Route::delete('{assignment}',   [AcademicAssignmentController::class, 'destroy']);
    });

    // activities
    Route::apiResource('activities', ActivityController::class)->except(['index', 'store']);
    Route::get('assignments/{assignment}/activities', [ActivityController::class, 'index']);
    Route::post('assignments/{assignment}/activities', [ActivityController::class, 'store']);
    Route::get('assignments/{assignment}/activities/summary', [ActivityController::class, 'summary']);

    // gradebook (Reemplaza a los antiguos de notas por actividad)
    Route::get('activities/{activity}/gradebook', [ActivityGradebookController::class, 'show']);
    Route::put('activities/{activity}/gradebook', [ActivityGradebookController::class, 'update']);

    // grades individuales (actualizar, eliminar)
    Route::apiResource('grades', GradeController::class)->only(['update', 'destroy']);

    // attendance
    Route::get('assignments/{assignment}/attendances', [AttendanceController::class, 'index']);
    Route::get('assignments/{assignment}/attendances/form', [AttendanceController::class, 'form']);
    Route::post('attendances/bulk', [AttendanceController::class, 'storeBulk']);
    Route::put('attendances/bulk', [AttendanceController::class, 'storeBulk']);
    Route::get('enrollments/{enrollment}/attendances', [AttendanceController::class, 'studentHistory']);
    Route::get('enrollments/{enrollment}/attendance-stats', [AttendanceController::class, 'studentStats']);

    // ─── Resultados (Angular Consolidado) ─────────────────────────────────
    Route::prefix('results')->group(function () {
        // Resultados de un período por sección
        Route::get('periods/{period}', [ResultController::class, 'period']);

        // Resultados de una materia/asignación
        Route::get('assignments/{assignment}/period/{period}', [ResultController::class, 'subject']);

        // Resultados finales de una sección
        Route::get('final', [ResultController::class, 'final']);

        // Detalle final de un estudiante
        Route::get('final/{enrollment}', [ResultController::class, 'studentFinal']);
    });

    // period results - NO CRUD MANUAL, solo lectura y cálculo
    Route::post('periods/{period}/calculate-results', [PeriodResultController::class, 'calculate']);
    Route::post('assignments/{assignment}/calculate-results', [PeriodResultController::class, 'calculateAssignment']);
    Route::post('sections/{section}/calculate-results', [PeriodResultController::class, 'calculateSection']);

    // period closing — show individual
    Route::get('period-closings/{periodClosing}', [PeriodClosingController::class, 'show']);

    // ── Acciones sobre períodos individuales ──────────────────────────────────
    // GET    /periods/{period}            -> Detalle con statistics + permissions
    // PUT    /periods/{period}            -> Editar (validaciones por estado en PeriodService)
    // DELETE /periods/{period}            -> Eliminar (solo INACTIVE sin actividades)
    // POST   /periods/{period}/activate   -> Activar (valida orden y estado)
    // POST   /periods/{period}/close      -> Cerrar (lanza cierre completo)
    // POST   /periods/{period}/reopen     -> Reabrir (reversa del cierre)
    Route::get('periods/{period}',           [PeriodController::class, 'show']);
    Route::put('periods/{period}',           [PeriodController::class, 'update']);
    Route::delete('periods/{period}',        [PeriodController::class, 'destroy']);
    Route::post('periods/{period}/activate', [PeriodController::class, 'activate']);
    Route::post('periods/{period}/close',    [PeriodClosingController::class, 'close']);
    Route::post('periods/{period}/reopen',   [PeriodClosingController::class, 'reopen']);

    // report observations
    Route::apiResource('report-observations', ReportObservationController::class);

    // recoveries
    Route::get('recoveries', [RecoveryController::class, 'index']);
    Route::get('recoveries/{recovery}', [RecoveryController::class, 'show']);
    Route::get('assignments/{assignment}/recoveries/form', [RecoveryController::class, 'form']);
    Route::post('recoveries', [RecoveryController::class, 'store']);
    Route::put('recoveries/{recovery}', [RecoveryController::class, 'update']);
    Route::patch('recoveries/{recovery}', [RecoveryController::class, 'update']);
    Route::patch('recoveries/{recovery}/cancel', [RecoveryController::class, 'cancel']);
    Route::delete('recoveries/{recovery}', [RecoveryController::class, 'destroy']); // Bloqueado, pero está definido

    // final subject results
    Route::post('final-subject-results/calculate', [FinalSubjectResultController::class, 'calculate']);
    Route::post('sections/{section}/calculate-final-subject-results', [FinalSubjectResultController::class, 'calculate']);
    Route::post('academic-years/{academic_year}/calculate-final-subject-results', [FinalSubjectResultController::class, 'calculate']);

    // final results
    Route::post('final-results/calculate', [FinalResultController::class, 'calculate']);
    Route::post('sections/{section}/calculate-final-results', [FinalResultController::class, 'calculate']);
    Route::post('academic-years/{academic_year}/calculate-final-results', [FinalResultController::class, 'calculate']);

    // certificates
    Route::get('certificates/enrollment/{enrollment}', [App\Http\Controllers\Api\CertificateController::class, 'enrollment']);
    Route::get('certificates/grades/{enrollment}', [App\Http\Controllers\Api\CertificateController::class, 'grades']);

    // report cards
    Route::get('report-cards', [ReportCardController::class, 'index']);
    Route::get('report-cards/{reportCard}', [ReportCardController::class, 'show']);
    Route::get('report-cards/{reportCard}/download', [ReportCardController::class, 'download']);

    // 1. Boletín por período de un estudiante (POST = genera el PDF)
    Route::post('report-cards/student/{enrollment}/period/{period}', [ReportCardController::class, 'studentPeriod']);

    // 2. Boletín final de un estudiante (POST = genera el PDF)
    Route::post('report-cards/student/{enrollment}/final', [ReportCardController::class, 'studentFinal']);

    // 3. Todos los boletines de un período para una sección
    Route::post('report-cards/section/{section}/period/{period}', [ReportCardController::class, 'sectionPeriod']);

    // 4. Todos los boletines finales para una sección
    Route::post('report-cards/section/{section}/final', [ReportCardController::class, 'sectionFinal']);
});
