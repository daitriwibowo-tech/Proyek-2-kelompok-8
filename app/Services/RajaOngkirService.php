<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class RajaOngkirService
{
    protected $apiKey;
    protected $baseUrl;
    protected $verifySsl;

    public function __construct()
    {
        $this->apiKey  = config('rajaongkir.api_key') ?: 'vGaBsAM0bb4008fc219843bbNtwXIODh';
        $this->baseUrl = config('rajaongkir.base_url') ?: 'https://rajaongkir.komerce.id/api/v1';
        $this->verifySsl = config('app.env') === 'production';
    }

    /**
     * Cari alamat domestik (seluruh Indonesia).
     * Endpoint: GET /destination/domestic-destination
     */
    public function searchDestinations(string $search, int $limit = 20)
    {
        $searchClean = trim(strtolower($search));
        if (strlen($searchClean) < 3) {
            return [];
        }

        $cacheKey = "rajaongkir_search_" . md5($searchClean . '_' . $limit);
        if (Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && !empty($cached)) {
                return $cached;
            }
        }

        try {
            $res = Http::timeout(10)
                        ->withoutVerifying()
                        ->withHeaders(['key' => $this->apiKey])
                        ->get($this->baseUrl . '/destination/domestic-destination', [
                            'search' => $search,
                            'limit'  => $limit,
                        ]);

            if (!$res->successful()) {
                Log::warning('RajaOngkir search failed', [
                    'status' => $res->status(),
                    'body'   => $res->body(),
                ]);
                return [];
            }

            $data = $res['data'] ?? [];
            if (empty($data)) {
                return [];
            }

            $formatted = array_map(function ($item) {
                $subdistrictName = $item['subdistrict_name'] ?? $item['name'] ?? '';
                $districtName    = $item['district_name'] ?? '';
                if (empty($subdistrictName)) {
                    $subdistrictName = $districtName;
                }

                return [
                    'id'               => (string) ($item['id'] ?? ''),
                    'label'            => $item['label'] ?? ($subdistrictName ? $subdistrictName . ', ' . $districtName : $districtName),
                    'province_name'    => $item['province_name'] ?? '',
                    'province_id'      => $item['province_id'] ?? '',
                    'city_name'        => $item['city_name'] ?? '',
                    'city_id'          => $item['city_id'] ?? '',
                    'district_name'    => $districtName,
                    'district_id'      => $item['district_id'] ?? '',
                    'subdistrict_name' => $subdistrictName,
                    'subdistrict_id'   => (string) ($item['id'] ?? ''),
                    'zip_code'         => $item['zip_code'] ?? '',
                ];
            }, $data);

            if (!empty($formatted)) {
                Cache::put($cacheKey, $formatted, 86400);
            }

            return $formatted;
        } catch (\Exception $e) {
            Log::error('RajaOngkir search exception: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Cari lokasi berdasarkan ID dengan melakukan pencarian menggunakan ID sebagai string.
     */
    public function findLocationById(int $id): ?array
    {
        $cacheKey = "rajaongkir_location_{$id}";
        return Cache::remember($cacheKey, 86400, function () use ($id) {
            try {
                $results = $this->searchDestinations((string) $id, 1);
                if (!empty($results)) {
                    $item = $results[0];
                    if ((int) $item['id'] === $id) {
                        return [
                            'subdistrict_name' => $item['subdistrict_name'] ?? '',
                            'city_name'        => $item['city_name'] ?? '',
                            'province_name'    => $item['province_name'] ?? '',
                        ];
                    }
                }
                return null;
            } catch (\Exception $e) {
                Log::error('RajaOngkir findLocationById exception: ' . $e->getMessage());
                return null;
            }
        });
    }

    /**
     * Hitung ongkir domestik untuk satu kurir.
     */
    public function getDomesticCost(int $origin, int $destination, int $weight = 1000, string $courier = 'jne', string $price = 'lowest')
    {
        $cacheKey = "rajaongkir_cost_{$origin}_{$destination}_{$weight}_{$courier}_{$price}";
        if (Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && !empty($cached)) {
                return $cached;
            }
        }

        try {
            $res = Http::timeout(15)
                ->withoutVerifying()
                ->withHeaders([
                    'key' => $this->apiKey,
                    'Content-Type' => 'application/x-www-form-urlencoded',
                ])
                ->asForm()
                ->post($this->baseUrl . '/calculate/domestic-cost', [
                    'origin'      => $origin,
                    'destination' => $destination,
                    'weight'      => $weight,
                    'courier'     => $courier,
                    'price'       => $price,
                ]);

            if (!$res->successful()) {
                Log::warning('RajaOngkir domestic-cost failed', [
                    'courier'  => $courier,
                    'status'   => $res->status(),
                    'body'     => $res->body(),
                ]);
                return [];
            }

            $body = $res->json();
            $data = $body['data'] ?? [];

            if (!empty($data)) {
                Cache::put($cacheKey, $data, 3600);
            }

            return $data;
        } catch (\Exception $e) {
            Log::error('RajaOngkir domestic-cost exception: ' . $e->getMessage(), [
                'courier' => $courier,
                'origin' => $origin,
                'destination' => $destination,
            ]);
            return [];
        }
    }

    /**
     * Get courier cost with consistent format
     */
    public function getCourierCost(int $origin, int $destination, int $weight, string $courier): array
    {
        $result = $this->getDomesticCost($origin, $destination, $weight, $courier, 'lowest');
        
        if (empty($result)) {
            Log::warning('No cost data found for courier', [
                'courier' => $courier,
                'origin' => $origin,
                'destination' => $destination,
                'weight' => $weight,
            ]);
            return [];
        }

        // Format ulang agar kompatibel
        $formatted = [];
        foreach ($result as $item) {
            // Pastikan cost ada dan valid
            $cost = isset($item['cost']) ? (int) $item['cost'] : 0;
            
            if ($cost > 0) {
                $formatted[] = [
                    'code'        => $courier,
                    'name'        => $this->getCourierName($courier),
                    'cost'        => $cost,
                    'service'     => $item['service'] ?? '',
                    'etd'         => $item['etd'] ?? '',
                    'description' => $item['description'] ?? '',
                ];
            }
        }

        return $formatted;
    }

    /**
     * Get multiple courier costs
     */
    public function getMultipleCourierCost(int $origin, int $destination, int $weight, array $couriers, string $price = 'lowest'): array
    {
        // Pastikan origin dan destination valid
        if ($origin <= 0 || $destination <= 0 || $weight < 1000) {
            Log::warning('Invalid parameters for getMultipleCourierCost', [
                'origin' => $origin,
                'destination' => $destination,
                'weight' => $weight,
            ]);
            return [];
        }

        $cacheKey = "rajaongkir_multi_" . md5("{$origin}_{$destination}_{$weight}_" . implode('_', $couriers) . "_{$price}");
        
        return Cache::remember($cacheKey, 3600, function () use ($origin, $destination, $weight, $couriers, $price) {
            $results = [];

            // Process each courier
            foreach ($couriers as $courier) {
                try {
                    $costData = $this->getDomesticCost($origin, $destination, $weight, $courier, $price);
                    
                    if (!empty($costData)) {
                        // Filter hanya yang memiliki cost valid
                        $validCosts = array_filter($costData, function ($item) {
                            return isset($item['cost']) && (int) $item['cost'] > 0;
                        });
                        
                        if (!empty($validCosts)) {
                            $results[$courier] = $validCosts;
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('Error getting cost for courier ' . $courier . ': ' . $e->getMessage());
                }
            }

            return $results;
        });
    }

    /**
     * Get courier name
     */
    private function getCourierName(string $code): string
    {
        $names = [
            'jne'     => 'JNE',
            'jnt'     => 'J&T Express',
            'sicepat' => 'SiCepat',
            'pos'     => 'POS Indonesia',
            'lion'    => 'Lion Parcel',
            'ninja'   => 'Ninja Express',
            'ide'     => 'IDE Express',
            'tiki'    => 'TIKI',
            'wahana'  => 'Wahana Prestasi',
            'sap'     => 'SAP Express',
            'sentral' => 'Sentral Cargo',
            'rex'     => 'REX Express',
        ];
        return $names[$code] ?? strtoupper($code);
    }

    /**
     * Get city name from district ID
     */
    public function getCityNameFromDistrictId(int $districtId): ?string
    {
        $location = $this->findLocationById($districtId);
        return $location['city_name'] ?? null;
    }
}