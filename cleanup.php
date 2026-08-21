<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

Schema::table('enrollment_subjects', function(Blueprint $table) {
    if (Schema::hasColumn('enrollment_subjects', 'period_id')) {
        $table->dropForeign(['period_id']);
        $table->dropColumn('period_id');
    }
});
echo "Done\n";
