<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use UnexpectedValueException;

class IndonesiaRegionService
{
    /** @return list<array{id: string, name: string, postal_code: ?string}> */
    public function provinces(): array
    {
        return $this->fetchList('provinces.json', 'provinces');
    }

    /** @return list<array{id: string, name: string, postal_code: ?string}> */
    public function regencies(string $provinceId): array
    {
        return $this->fetchList('regencies/'.$this->validatedId($provinceId).'.json', 'regencies:'.$provinceId);
    }

    /** @return list<array{id: string, name: string, postal_code: ?string}> */
    public function districts(string $regencyId): array
    {
        return $this->fetchList('districts/'.$this->validatedId($regencyId).'.json', 'districts:'.$regencyId);
    }

    /** @return list<array{id: string, name: string, postal_code: ?string}> */
    public function villages(string $districtId): array
    {
        return $this->fetchList('villages/'.$this->validatedId($districtId).'.json', 'villages:'.$districtId);
    }

    private function fetchList(string $path, string $cacheKey): array
    {
        $minutes = max(1, (int) config('services.indonesia_regions.cache_minutes', 1440));

        return Cache::remember('indonesia-regions.'.$cacheKey, now()->addMinutes($minutes), function () use ($path): array {
            $baseUrl = rtrim((string) config('services.indonesia_regions.base_url'), '/');
            $response = Http::acceptJson()
                ->connectTimeout(max(1, (int) config('services.indonesia_regions.connect_timeout', 3)))
                ->timeout(max(1, (int) config('services.indonesia_regions.timeout', 8)))
                ->get($baseUrl.'/'.$path)
                ->throw();

            $payload = $response->json();
            $items = is_array($payload) && array_key_exists('data', $payload) ? $payload['data'] : $payload;

            if (! is_array($items) || ! array_is_list($items)) {
                throw new UnexpectedValueException('The region provider returned an invalid list.');
            }

            $normalized = [];
            foreach ($items as $item) {
                if (! is_array($item) || ! isset($item['id'], $item['name']) || ! is_scalar($item['id']) || ! is_string($item['name'])) {
                    throw new UnexpectedValueException('The region provider returned an invalid item.');
                }

                $normalized[] = [
                    'id' => (string) $item['id'],
                    'name' => trim($item['name']),
                    'postal_code' => isset($item['postal_code']) && is_scalar($item['postal_code'])
                        ? (string) $item['postal_code']
                        : null,
                ];
            }

            return $normalized;
        });
    }

    private function validatedId(string $id): string
    {
        if (! preg_match('/\A\d{2,10}(?:\.\d{2,10}){0,3}\z/', $id)) {
            throw new InvalidArgumentException('Region identifiers must contain 2 to 10 digits per level.');
        }

        return $id;
    }
}
