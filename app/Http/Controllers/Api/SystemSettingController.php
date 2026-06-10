<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SystemSetting;
use App\Http\Resources\SystemSettingResource;
use App\Http\Requests\StoreSystemSettingRequest;
use App\Http\Requests\UpdateSystemSettingRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SystemSettingController extends Controller
{
    /**
     * GET /api/master/system-settings
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $settings = SystemSetting::query()
            ->when($request->filled('search'), fn ($q) =>
                $q->where('key', 'like', "%{$request->search}%")
                    ->orWhere('description', 'like', "%{$request->search}%"))
            ->orderBy('key')
            ->paginate($request->integer('per_page', 50));
 
        return SystemSettingResource::collection($settings);
    }
 
    /**
     * GET /api/master/system-settings/key/{key}
     * Acceso directo por clave (útil para el frontend).
     */
    public function findByKey(string $key): SystemSettingResource
    {
        $setting = SystemSetting::where('key', $key)->firstOrFail();
 
        return new SystemSettingResource($setting);
    }
 
    /**
     * POST /api/master/system-settings
     */
    public function store(StoreSystemSettingRequest $request): JsonResponse
    {
        $setting = SystemSetting::create($request->validated());
 
        return response()->json(new SystemSettingResource($setting), 201);
    }
 
    /**
     * GET /api/master/system-settings/{system_setting}
     */
    public function show(SystemSetting $systemSetting): SystemSettingResource
    {
        return new SystemSettingResource($systemSetting);
    }
 
    /**
     * PUT /api/master/system-settings/{system_setting}
     */
    public function update(UpdateSystemSettingRequest $request, SystemSetting $systemSetting): SystemSettingResource
    {
        $systemSetting->update($request->validated());
 
        return new SystemSettingResource($systemSetting->fresh());
    }
 
    /**
     * DELETE /api/master/system-settings/{system_setting}
     */
    public function destroy(SystemSetting $systemSetting): JsonResponse
    {
        $systemSetting->delete();
 
        return response()->json(['message' => 'Configuración eliminada correctamente.'], 200);
    }
}
