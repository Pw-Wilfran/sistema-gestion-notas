<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = App\Models\User::whereHas('roles', function($q) {
    $q->where('name', 'ADMINISTRADOR');
})->first();

if ($user) {
    $middleware = new App\Http\Middleware\RoleMiddleware();
    
    $request = Illuminate\Http\Request::create('/api/recoveries', 'GET');
    $request->setUserResolver(function () use ($user) {
        return $user;
    });

    echo "User retrieved from request: " . get_class($request->user()) . "\n";
    $roles = ['ADMINISTRADOR', 'DOCENTE'];
    echo "hasRole direct test: " . ($request->user()->hasRole($roles) ? 'true' : 'false') . "\n";
    
    // Testing how PHP handles the ...$roles operator with an array vs unpacking
    try {
        echo "\nTesting handle() with arguments:\n";
        $middleware->handle($request, function() {}, 'ADMINISTRADOR', 'DOCENTE');
        echo "Passed\n";
    } catch (\Exception $e) {
        echo "Failed: " . $e->getMessage() . "\n";
    }
}
