<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = App\Models\User::whereHas('roles', function($q) {
    $q->where('name', 'ADMINISTRADOR');
})->first();

if ($user) {
    echo "User roles: " . $user->roles->pluck('name')->join(', ') . "\n";
    $roles = ['ADMINISTRADOR', 'DOCENTE'];
    $hasRole = $user->hasRole($roles);
    echo "HasRole (ADMINISTRADOR, DOCENTE): " . ($hasRole ? 'true' : 'false') . "\n";
} else {
    echo "No admin user found\n";
}
