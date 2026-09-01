<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$assignment = \App\Models\AcademicAssignment::find(1);
$period = \App\Models\Period::find(1);
$enrollments = $assignment->getEnrollments();

$res = new \App\Http\Resources\AttendanceDayResource([
    'assignment' => $assignment,
    'period' => $period,
    'date' => '2026-08-31',
    'students' => $enrollments
]);

echo json_encode($res->toArray(request()));
