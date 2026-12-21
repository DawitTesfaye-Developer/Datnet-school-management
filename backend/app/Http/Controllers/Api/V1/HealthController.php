<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class HealthController extends Controller
{
    public function show()
    {
        return response()->json([
            'status' => 'ok',
            'service' => 'datnet-api',
            'database' => DB::connection()->getPdo() ? 'connected' : 'error',
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}