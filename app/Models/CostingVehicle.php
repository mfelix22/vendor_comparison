<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CostingVehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'costing_id',
        'sort_order',
        'pulau',
        'provinsi',
        'brand',
        'vehicle_type',
        'odoo_product_id',
        'nik',
        'bbn',
        'odoo_bbn_id',
        'pemakaian',
        'qty',
        'harga_otr',
        'diskon',
        'harga_nett',
        'estimasi_kenaikan',
        'harga_setelah_kenaikan',
        'total_acc',
        'grand_total',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'qty'                    => 'integer',
            'harga_otr'              => 'decimal:2',
            'diskon'                 => 'decimal:2',
            'harga_nett'             => 'decimal:2',
            'estimasi_kenaikan'      => 'decimal:2',
            'harga_setelah_kenaikan' => 'decimal:2',
            'total_acc'              => 'decimal:2',
            'grand_total'            => 'decimal:2',
        ];
    }

    public function costing(): BelongsTo
    {
        return $this->belongsTo(Costing::class, 'costing_id');
    }

    public function accessories(): HasMany
    {
        return $this->hasMany(CostingAccessory::class, 'costing_vehicle_id')->orderBy('sort_order');
    }

    /**
     * Regional priority rank for standard Indonesian geographic sequence:
     * 1. Jawa
     * 2. Bali
     * 3. Nusa Tenggara
     * 4. Sumatra
     * 5. Kalimantan
     * 6. Sulawesi
     * 7. Papua & Maluku
     */
    public static function determineRegionRank(?string $pulau, ?string $provinsi): int
    {
        $p = strtoupper(trim($pulau ?? ''));
        $pr = strtoupper(trim($provinsi ?? ''));

        // 1. Jawa (including Madura)
        if (
            str_contains($p, 'JAWA') || $p === 'MADURA' ||
            str_contains($pr, 'JAWA') || str_contains($pr, 'JAKARTA') ||
            str_contains($pr, 'BANTEN') || str_contains($pr, 'YOGYA')
        ) {
            return 1;
        }

        // 2. Bali
        if ($pr === 'BALI' || str_contains($pr, 'BALI') || $p === 'BALI') {
            return 2;
        }

        // 3. Nusa Tenggara
        if (
            str_contains($pr, 'NUSA TENGGARA') || str_contains($pr, 'NTB') || str_contains($pr, 'NTT') ||
            $p === 'NUSA TENGGARA'
        ) {
            return 3;
        }

        // If pulau is 'BALI & NUSA TENGGARA' but provinsi didn't match Bali or NT explicitly
        if (str_contains($p, 'BALI') || str_contains($p, 'NUSA TENGGARA')) {
            return 2;
        }

        // 4. Sumatra / Sumatera
        if (
            str_contains($p, 'SUMAT') || str_contains($pr, 'SUMAT') ||
            str_contains($pr, 'ACEH') || str_contains($pr, 'RIAU') ||
            str_contains($pr, 'JAMBI') || str_contains($pr, 'LAMPUNG') ||
            str_contains($pr, 'BENGKULU') || str_contains($pr, 'BANGKA')
        ) {
            return 4;
        }

        // 5. Kalimantan
        if (str_contains($p, 'KALIMANTAN') || str_contains($pr, 'KALIMANTAN')) {
            return 5;
        }

        // 6. Sulawesi
        if (
            str_contains($p, 'SULAWESI') || str_contains($pr, 'SULAWESI') ||
            str_contains($pr, 'GORONTALO')
        ) {
            return 6;
        }

        // 7. Papua & Maluku
        if (
            str_contains($p, 'PAPUA') || str_contains($p, 'MALUKU') ||
            str_contains($pr, 'PAPUA') || str_contains($pr, 'MALUKU')
        ) {
            return 7;
        }

        return 99;
    }

    /**
     * Standardized display pulau name.
     * Separates combined regions (e.g. 'BALI & NUSA TENGGARA') into distinct islands.
     */
    public static function determineDisplayPulau(?string $pulau, ?string $provinsi): string
    {
        $p = strtoupper(trim($pulau ?? ''));
        $pr = strtoupper(trim($provinsi ?? ''));

        // If pulau is 'BALI & NUSA TENGGARA', distinguish Bali vs Nusa Tenggara
        if (str_contains($p, 'BALI') && str_contains($p, 'NUSA TENGGARA')) {
            if ($pr === 'BALI' || str_contains($pr, 'BALI')) {
                return 'BALI';
            }
            if (str_contains($pr, 'NUSA TENGGARA') || str_contains($pr, 'NTB') || str_contains($pr, 'NTT')) {
                return 'NUSA TENGGARA';
            }
        }

        // If pulau is 'PAPUA & MALUKU', distinguish Maluku vs Papua if province is specific
        if (str_contains($p, 'PAPUA') && str_contains($p, 'MALUKU')) {
            if (str_contains($pr, 'MALUKU')) {
                return 'MALUKU';
            }
            if (str_contains($pr, 'PAPUA')) {
                return 'PAPUA';
            }
        }

        // If pulau is empty, infer from region rank
        if ($p === '') {
            $rank = self::determineRegionRank($pulau, $provinsi);
            return match ($rank) {
                1 => 'JAWA',
                2 => 'BALI',
                3 => 'NUSA TENGGARA',
                4 => 'SUMATERA',
                5 => 'KALIMANTAN',
                6 => 'SULAWESI',
                7 => (str_contains($pr, 'MALUKU') ? 'MALUKU' : 'PAPUA'),
                default => 'OTHER',
            };
        }

        return $p;
    }

    /**
     * Instance helper for region rank.
     */
    public function getRegionRank(): int
    {
        return self::determineRegionRank($this->pulau, $this->provinsi);
    }

    /**
     * Instance helper for display pulau.
     */
    public function getDisplayPulau(): string
    {
        return self::determineDisplayPulau($this->pulau, $this->provinsi);
    }

    /**
     * Sort vehicles grouped by Vehicle Type (A-Z) first, then within each type
     * in national geographic priority order:
     * 1. Jawa
     * 2. Bali
     * 3. Nusa Tenggara
     * 4. Sumatra
     * 5. Kalimantan
     * 6. Sulawesi
     * 7. Papua & Maluku
     * Followed by Provinsi (asc) -> Pemakaian (asc) -> sort_order (asc)
     *
     * @param mixed $vehicles
     * @param bool $groupByType Group by vehicle_type (asc) before region sorting
     * @return \Illuminate\Support\Collection
     */
    public static function sortVehicles($vehicles, bool $groupByType = true)
    {
        $collection = collect($vehicles);

        return $collection->sort(function ($a, $b) use ($groupByType) {
            if ($groupByType) {
                $typeA = strtolower(trim((string) ($a->vehicle_type ?? '')));
                $typeB = strtolower(trim((string) ($b->vehicle_type ?? '')));
                if ($typeA !== $typeB) {
                    if ($typeA === '' || $typeB === '') {
                        return $typeA === '' ? 1 : -1;
                    }
                    return $typeA <=> $typeB;
                }

                $brandA = strtolower(trim((string) ($a->brand ?? '')));
                $brandB = strtolower(trim((string) ($b->brand ?? '')));
                if ($brandA !== $brandB) {
                    return $brandA <=> $brandB;
                }
            }

            $rankA = self::determineRegionRank($a->pulau ?? null, $a->provinsi ?? null);
            $rankB = self::determineRegionRank($b->pulau ?? null, $b->provinsi ?? null);

            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }

            $provA = strtoupper(trim($a->provinsi ?? ''));
            $provB = strtoupper(trim($b->provinsi ?? ''));
            if ($provA !== $provB) {
                return $provA <=> $provB;
            }

            $pemA = strtolower(trim($a->pemakaian ?? ''));
            $pemB = strtolower(trim($b->pemakaian ?? ''));
            if ($pemA !== $pemB) {
                return $pemA <=> $pemB;
            }

            $sortA = (int) ($a->sort_order ?? 0);
            $sortB = (int) ($b->sort_order ?? 0);
            if ($sortA !== $sortB) {
                return $sortA <=> $sortB;
            }

            return ($a->id ?? 0) <=> ($b->id ?? 0);
        })->values();
    }
}
