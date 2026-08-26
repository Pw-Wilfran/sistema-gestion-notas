<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$tables = [
    'users', 'courses', 'areas', 'academic_years', 
    'students', 'sections', 'enrollments', 'academic_assignments', 
    'activities', 'grades', 'attendances'
];

foreach($tables as $t) {
    try {
        $indexes = \Illuminate\Support\Facades\DB::select("SHOW INDEX FROM {$t}");
        echo strtoupper($t) . "\n";
        foreach($indexes as $i) { 
            echo " - " . $i->Key_name . " (" . $i->Column_name . ")\n"; 
        }
    } catch (\Exception $e) {
        echo "Error on {$t}: " . $e->getMessage() . "\n";
    }
}
