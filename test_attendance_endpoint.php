<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$request = Illuminate\Http\Request::create('/api/assignments/1/attendances/form', 'GET', [
    'period_id' => 1,
    'date' => '2026-08-31'
]);

// Bypass auth for test
$user = App\Models\User::first();
$request->setUserResolver(function () use ($user) {
    return $user;
});

$response = app()->handle($request);
echo $response->getContent();
