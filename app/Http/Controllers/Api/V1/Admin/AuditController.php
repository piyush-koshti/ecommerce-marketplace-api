<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate(['actor' => ['nullable', 'integer', 'min:1'], 'action' => ['nullable', 'string', 'max:160'], 'page' => ['sometimes', 'integer', 'min:1']]);
        $query = DB::table('marketplace_audits')->latest('id');
        if (! empty($data['actor'])) {
            $query->where('actor_id', $data['actor']);
        }
        if (! empty($data['action'])) {
            $query->where('action', $data['action']);
        }

        return ApiResponse::success($query->paginate(30))->header('Cache-Control', 'private, no-store');
    }
}
