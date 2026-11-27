<?php

namespace App\Http\Controllers;

use App\Services\IndonesiaRegionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class RegionApiController extends Controller
{
    public function provinces(IndonesiaRegionService $regions): JsonResponse
    {
        return $this->respond(fn () => $regions->provinces(), 'province');
    }

    public function regencies(string $provinceId, IndonesiaRegionService $regions): JsonResponse
    {
        return $this->respond(fn () => $regions->regencies($provinceId), 'regency');
    }

    public function districts(string $regencyId, IndonesiaRegionService $regions): JsonResponse
    {
        return $this->respond(fn () => $regions->districts($regencyId), 'district');
    }

    public function villages(string $districtId, IndonesiaRegionService $regions): JsonResponse
    {
        return $this->respond(fn () => $regions->villages($districtId), 'village');
    }

    private function respond(callable $load, string $level): JsonResponse
    {
        try {
            return response()->json([
                'data' => $load(),
                'meta' => [
                    'source' => 'EMSIFA API Wilayah Indonesia v2',
                    'level' => $level,
                ],
            ]);
        } catch (Throwable $exception) {
            Log::warning('Indonesia region API request failed.', [
                'level' => $level,
                'exception' => $exception::class,
            ]);

            return response()->json([
                'message' => 'Data wilayah sementara tidak tersedia. Silakan isi alamat secara manual.',
            ], 503);
        }
    }
}
