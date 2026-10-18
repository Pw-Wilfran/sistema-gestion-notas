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
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TenantRegistrationController;
use App\Http\Controllers\Api\CertificateController;
use App\Http\Controllers\Api\DisciplineController;

// Auth routes
Route::middleware('throttle:3,1')->post('/register-tenant', [TenantRegistrationController::class, 'register']);
Route::middleware('throttle:5,1')->post('/login', [AuthController::class, 'login']);
Route::middleware('throttle:3,1')->post('/forgot-password', [AuthController::class, 'forgotPassword'])->name('password.email');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

Route::middleware(['api', 'auth:sanctum', 'is_active'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::put('/change-password', [AuthController::class, 'changePassword']);

    // ==========================================
    // ADMINISTRADOR
    // ==========================================
    Route::middleware('role:ADMINISTRADOR')->group(function () {
        Route::apiResource('users', UserController::class);

        Route::apiResource('teachers', TeacherController::class);
        Route::patch('teachers/{teacher}/toggle', [TeacherController::class, 'toggle'])->name('teachers.toggle');

        Route::apiResource('students', StudentController::class)->except(['show', 'destroy']);
        Route::patch('students/{student}/toggle', [StudentController::class, 'toggle'])->name('students.toggle');
        Route::put('students/{student}/guardians', [StudentController::class, 'syncGuardians'])->name('students.guardians');

        Route::apiResource('guardians', GuardianController::class)->except(['show']);

        Route::put('enrollments/{enrollment}',           [EnrollmentController::class, 'update']);
        Route::delete('enrollments/{enrollment}',        [EnrollmentController::class, 'destroy']);
        Route::post('enrollments/{enrollment}/withdraw', [EnrollmentController::class, 'withdraw']);

        Route::apiResource('roles', RoleController::class)->only(['index'])->parameters(['roles' => 'role']);

        Route::apiResource('areas', AreaController::class)->except(['index', 'show'])->parameters(['areas' => 'area']);
        Route::patch('areas/{area}/toggle', [AreaController::class, 'toggle'])->name('areas.toggle');

        Route::apiResource('subjects', SubjectController::class)->except(['index', 'show'])->parameters(['subjects' => 'subject']);
        Route::patch('subjects/{subject}/toggle', [SubjectController::class, 'toggle'])->name('subjects.toggle');

        Route::apiResource('courses', CourseController::class)->except(['index', 'show'])->parameters(['courses' => 'course']);
        Route::patch('courses/{course}/toggle', [CourseController::class, 'toggle'])->name('courses.toggle');

        Route::apiResource('grading-systems', GradingSystemController::class)->except(['index', 'show'])->parameters(['grading-systems' => 'grading_system']);
        Route::patch('grading-systems/{grading_system}/toggle', [GradingSystemController::class, 'toggle'])->name('grading-systems.toggle');

        Route::apiResource('grading-scales', GradingScaleController::class)->except(['index', 'show'])->parameters(['grading-scales' => 'grading_scale']);

        Route::apiResource('institutions', InstitutionController::class)->parameters(['institutions' => 'institution']);
        Route::patch('institutions/{institution}/toggle', [InstitutionController::class, 'toggle'])->name('institutions.toggle');

        Route::apiResource('system-settings', SystemSettingController::class)->parameters(['system-settings' => 'system_setting']);

        Route::apiResource('sections', SectionController::class)->except(['index', 'show']);
        Route::patch('sections/{section}/toggle', [SectionController::class, 'toggle'])->name('sections.toggle');

        Route::post('academic-years', [AcademicYearController::class, 'store']);
        Route::put('academic-years/{academic_year}', [AcademicYearController::class, 'update']);
        Route::delete('academic-years/{academic_year}', [AcademicYearController::class, 'destroy']);
        Route::patch('academic-years/{academic_year}/activate', [AcademicYearController::class, 'activate'])->name('academic-years.activate');
        Route::patch('academic-years/{academic_year}/close', [AcademicYearController::class, 'close'])->name('academic-years.close');

        // Periodos (Acciones de admin)
        Route::post('academic-years/{academic_year}/periods', [PeriodController::class, 'store']);
        Route::put('periods/{period}',           [PeriodController::class, 'update']);
        Route::delete('periods/{period}',        [PeriodController::class, 'destroy']);
        Route::post('periods/{period}/activate', [PeriodController::class, 'activate']);
        Route::post('periods/{period}/close',    [PeriodClosingController::class, 'close']);
        Route::post('periods/{period}/reopen',   [PeriodClosingController::class, 'reopen']);

        // Eventos (Acciones de admin)
        Route::put('events/{academicEvent}',     [AcademicEventController::class, 'update']);
        Route::delete('events/{academicEvent}',  [AcademicEventController::class, 'destroy']);
        
        // Final Results Calculation
        Route::post('academic-years/{academic_year}/calculate-final-subject-results', [FinalSubjectResultController::class, 'calculate']);
        Route::post('academic-years/{academic_year}/calculate-final-results', [FinalResultController::class, 'calculate']);
        
        // Report Cards (Admin actions)
        
        // Rotations
        Route::apiResource('rotation-groups', RotationGroupController::class);
        Route::patch('rotation-groups/{rotation_group}/toggle', [RotationGroupController::class, 'toggle'])->name('rotation-groups.toggle');
        Route::post('rotation-groups/{rotation_group}/rotate', [RotationGroupController::class, 'executeRotation'])->name('rotation-groups.rotate');
        Route::post('rotation-groups/{rotation_group}/students/sync', [RotationGroupController::class, 'syncGroupStudents'])->name('rotation-groups.students.sync');
        Route::post('rotation-groups/{rotation_group}/subjects', [RotationGroupSubjectController::class, 'store']);
        Route::delete('rotation-groups/{rotation_group}/subjects/{course_subject}', [RotationGroupSubjectController::class, 'destroy']);
        Route::patch('rotation-groups/{rotation_group}/subjects/{course_subject}/toggle', [RotationGroupSubjectController::class, 'toggle']);
        Route::apiResource('course-subjects', CourseSubjectController::class);
        Route::patch('course-subjects/{course_subject}/toggle', [CourseSubjectController::class, 'toggle'])->name('course-subjects.toggle');

        Route::patch('enrollment-subjects/{enrollmentSubject}/activate', [EnrollmentSubjectController::class, 'activate']);
        Route::patch('enrollment-subjects/{enrollmentSubject}/deactivate', [EnrollmentSubjectController::class, 'deactivate']);

        // Academic Assignments (Mutaciones exclusivas de Administrador)
        Route::post('academic-years/{academic_year}/assignments', [AcademicAssignmentController::class, 'store']);
        Route::put('assignments/{assignment}',                    [AcademicAssignmentController::class, 'update']);
        Route::delete('assignments/{assignment}',                 [AcademicAssignmentController::class, 'destroy']);
    });

    // ==========================================
    // ADMINISTRADOR Y DOCENTE
    // ==========================================
    Route::middleware('role:ADMINISTRADOR,DOCENTE')->group(function () {
        Route::prefix('academic-years/{academic_year}')->group(function () {
            Route::get('assignments', [AcademicAssignmentController::class, 'index']);
            Route::get('assignment-catalogs', [AssignmentCatalogController::class, 'index']);
            Route::get('periods',  [PeriodController::class, 'index']);
            Route::get('events',  [AcademicEventController::class, 'index']);
            Route::post('events', [AcademicEventController::class, 'store']);
            Route::get('enrollments',  [EnrollmentController::class, 'index']);
            Route::post('enrollments', [EnrollmentController::class, 'store'])->middleware('role:ADMINISTRADOR');
        });

        Route::prefix('assignments')->group(function () {
            Route::get('{assignment}', [AcademicAssignmentController::class, 'show']);
        });

        // Rotations (Consulta autorizada para Docente y Admin)
        Route::get('rotation-groups/{rotation_group}/students', [RotationGroupController::class, 'getGroupStudents'])->name('rotation-groups.students.index');
        Route::get('rotation-groups/{rotation_group}/subjects', [RotationGroupSubjectController::class, 'index']);
        Route::get('rotation-groups/{rotation_group}/periods-status', [RotationGroupController::class, 'getPeriodsStatus'])->name('rotation-groups.periods-status');

        // Report Cards (Admin and Teacher actions)
        Route::post('report-cards/section/{section}/period/{period}', [ReportCardController::class, 'sectionPeriod']);
        Route::post('report-cards/section/{section}/final', [ReportCardController::class, 'sectionFinal']);
        Route::post('report-cards/student/{enrollment}/period/{period}', [ReportCardController::class, 'studentPeriod']);
        Route::post('report-cards/student/{enrollment}/final', [ReportCardController::class, 'studentFinal']);

        // Actividades y Notas
        Route::apiResource('activities', ActivityController::class)->except(['index', 'store']);
        Route::get('assignments/{assignment}/activities', [ActivityController::class, 'index']);
        Route::post('assignments/{assignment}/activities', [ActivityController::class, 'store']);
        Route::get('assignments/{assignment}/activities/summary', [ActivityController::class, 'summary']);
        
        Route::get('activities/{activity}/gradebook', [ActivityGradebookController::class, 'show']);
        Route::put('activities/{activity}/gradebook', [ActivityGradebookController::class, 'update']);
        Route::apiResource('grades', GradeController::class)->only(['update', 'destroy']);
        Route::post('activities/{activity}/grades/bulk', [GradeController::class, 'bulkStore']);
        
        // Asistencia
        Route::get('assignments/{assignment}/attendances', [AttendanceController::class, 'index']);
        Route::get('assignments/{assignment}/attendances/form', [AttendanceController::class, 'form']);
        Route::post('assignments/{assignment}/attendances/bulk', [AttendanceController::class, 'bulkStore']);

        // Observaciones y Recuperaciones
        Route::get('report-observations/student/{enrollment}/period/{period}', [ReportObservationController::class, 'getGeneralObservation']);
        Route::apiResource('report-observations', ReportObservationController::class);
        Route::get('assignments/{assignment}/observations/form', [\App\Http\Controllers\Api\ObservationController::class, 'form']);
        Route::post('assignments/{assignment}/observations/bulk', [\App\Http\Controllers\Api\ObservationController::class, 'bulkStore']);
        
        // Disciplina independiente por período y resumen (Director de Grupo)
        Route::get('enrollments/{enrollment}/discipline', [DisciplineController::class, 'show']);
        Route::match(['put', 'post'], 'enrollments/{enrollment}/discipline', [DisciplineController::class, 'storeOrUpdate']);
        Route::get('enrollments/{enrollment}/discipline/summary', [DisciplineController::class, 'showSummary']);
        Route::get('enrollments/{enrollment}/discipline/periods/{period}', [DisciplineController::class, 'showPeriod']);
        Route::match(['put', 'post'], 'enrollments/{enrollment}/discipline/periods/{period}', [DisciplineController::class, 'storeOrUpdatePeriod']);

        Route::get('recoveries', [RecoveryController::class, 'index']);
        Route::get('recoveries/{recovery}', [RecoveryController::class, 'show']);
        Route::get('assignments/{assignment}/recoveries/form', [RecoveryController::class, 'form']);
        Route::post('recoveries', [RecoveryController::class, 'store']);
        Route::put('recoveries/{recovery}', [RecoveryController::class, 'update']);
        Route::patch('recoveries/{recovery}', [RecoveryController::class, 'update']);
        Route::patch('recoveries/{recovery}/cancel', [RecoveryController::class, 'cancel']);
        Route::delete('recoveries/{recovery}', [RecoveryController::class, 'destroy']);

        // Calcular resultados de período y finales por sección
        Route::post('periods/{period}/calculate-results', [PeriodResultController::class, 'calculate']);
        Route::post('assignments/{assignment}/calculate-results', [PeriodResultController::class, 'calculateAssignment']);
        Route::post('sections/{section}/calculate-results', [PeriodResultController::class, 'calculateSection']);
        Route::post('sections/{section}/calculate-final-subject-results', [FinalSubjectResultController::class, 'calculate']);
        Route::post('final-subject-results/calculate', [FinalSubjectResultController::class, 'calculate']);
        Route::post('final-results/calculate', [FinalResultController::class, 'calculate']);
        Route::post('sections/{section}/calculate-final-results', [FinalResultController::class, 'calculate']);
    });

    // ==========================================
    // ADMINISTRADOR, DOCENTE, ESTUDIANTE, ACUDIENTE
    // ==========================================
    Route::middleware('role:ADMINISTRADOR,DOCENTE,ESTUDIANTE,ACUDIENTE')->group(function () {
        // Rutas de lectura de Años Académicos y Catálogos Base (Solo Lectura)
        Route::get('academic-years', [AcademicYearController::class, 'index']);
        Route::get('academic-years/{academic_year}', [AcademicYearController::class, 'show']);
        
        Route::get('areas', [AreaController::class, 'index']);
        Route::get('areas/{area}', [AreaController::class, 'show']);

        Route::get('subjects', [SubjectController::class, 'index']);
        Route::get('subjects/{subject}', [SubjectController::class, 'show']);

        Route::get('courses', [CourseController::class, 'index']);
        Route::get('courses/{course}', [CourseController::class, 'show']);

        Route::get('grading-systems', [GradingSystemController::class, 'index']);
        Route::get('grading-systems/{grading_system}', [GradingSystemController::class, 'show']);

        Route::get('grading-scales', [GradingScaleController::class, 'index']);
        Route::get('grading-scales/{grading_scale}', [GradingScaleController::class, 'show']);

        Route::get('sections', [SectionController::class, 'index']);
        Route::get('sections/{section}', [SectionController::class, 'show']);

        Route::get('system-settings/key/{key}', [SystemSettingController::class, 'findByKey'])->name('system-settings.by-key');

        Route::get('students/{student}', [StudentController::class, 'show'])->middleware('role:ADMINISTRADOR,ESTUDIANTE,ACUDIENTE');
        Route::get('guardians/{guardian}', [GuardianController::class, 'show'])->middleware('role:ADMINISTRADOR,ACUDIENTE');
        Route::get('enrollments/{enrollment}', [EnrollmentController::class, 'show']);

        Route::get('enrollments/{enrollment}/subjects', [EnrollmentSubjectController::class, 'index'])->name('enrollments.subjects.index');
        Route::get('enrollment-subjects/{enrollmentSubject}', [EnrollmentSubjectController::class, 'show'])->name('enrollment-subjects.show');

        Route::get('events/{academicEvent}',    [AcademicEventController::class, 'show']);
        Route::get('periods/{period}',           [PeriodController::class, 'show']);
        
        Route::get('period-closings/{periodClosing}', [PeriodClosingController::class, 'show']);
        Route::get('periods/{period}/closing', [PeriodClosingController::class, 'getByPeriod']);
        
        Route::get('enrollments/{enrollment}/attendances', [AttendanceController::class, 'studentHistory']);
        Route::get('enrollments/{enrollment}/attendance-stats', [AttendanceController::class, 'studentStats']);

        Route::prefix('results')->group(function () {
            Route::get('periods/{period}', [ResultController::class, 'period']);
            Route::get('assignments/{assignment}/period/{period}', [ResultController::class, 'subject']);
            Route::get('final', [ResultController::class, 'final']);
            Route::get('final/{enrollment}', [ResultController::class, 'studentFinal']);
        });

        Route::get('certificates/enrollment/{enrollment}', [CertificateController::class, 'enrollment']);
        Route::get('certificates/grades/{enrollment}', [CertificateController::class, 'grades']);

        Route::get('report-cards', [ReportCardController::class, 'index']);
        Route::get('report-cards/{reportCard}', [ReportCardController::class, 'show']);
        Route::get('report-cards/{reportCard}/download', [ReportCardController::class, 'download']);
    });
});
