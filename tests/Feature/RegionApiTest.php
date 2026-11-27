<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RegionApiTest extends TestCase
{
    private const BASE_URL = 'https://www.emsifa.com/api-wilayah-indonesia/v2';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.indonesia_regions.base_url' => self::BASE_URL]);
        Cache::flush();
    }

    public function test_province_api_returns_normalized_json_and_caches_the_external_response(): void
    {
        $requestCount = 0;
        Http::fake(function (Request $request) use (&$requestCount) {
            $requestCount++;

            return Http::response([
                'data' => [
                    ['id' => '35', 'name' => 'Jawa Timur'],
                ],
                'meta' => ['level' => 1],
            ]);
        });

        $this->getJson('/api/v1/regions/provinces')
            ->assertOk()
            ->assertJsonPath('data.0.id', '35')
            ->assertJsonPath('data.0.name', 'Jawa Timur')
            ->assertJsonPath('meta.source', 'EMSIFA API Wilayah Indonesia v2');

        $this->getJson('/api/v1/regions/provinces')->assertOk();

        $this->assertSame(1, $requestCount, 'A cached response should prevent a second external request.');
        Http::assertSent(fn (Request $request): bool => $request->url() === self::BASE_URL.'/provinces.json');
    }

    public function test_invalid_region_identifier_is_rejected_without_calling_the_external_api(): void
    {
        Http::fake();

        $this->getJson('/api/v1/regions/provinces/not-a-code/regencies')->assertNotFound();

        Http::assertNothingSent();
    }

    public function test_dotted_regency_identifier_loads_districts(): void
    {
        Http::fake([
            self::BASE_URL.'/districts/35.14.json' => Http::response([
                ['id' => '35.14.01', 'name' => 'Purwodadi'],
            ]),
        ]);

        $this->getJson('/api/v1/regions/regencies/35.14/districts')
            ->assertOk()
            ->assertJsonPath('data.0.id', '35.14.01')
            ->assertJsonPath('data.0.name', 'Purwodadi');

        Http::assertSent(fn (Request $request): bool => $request->url() === self::BASE_URL.'/districts/35.14.json');
    }

    public function test_upstream_failure_returns_a_safe_503_response_for_manual_entry_fallback(): void
    {
        Http::fake([
            self::BASE_URL.'/provinces.json' => Http::response(['message' => 'upstream internal details'], 502),
        ]);

        $this->getJson('/api/v1/regions/provinces')
            ->assertStatus(503)
            ->assertJsonPath('message', 'Data wilayah sementara tidak tersedia. Silakan isi alamat secara manual.')
            ->assertJsonMissingPath('exception');
    }
}
