<?php

namespace App\Services;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/** Exact decimal arithmetic for one material, stored to DECIMAL(14,3). */
class KalkulatorBahan
{
    public function hitung(string $gross, string $percent, string $stock, string $minimum, ?string $daily, ?string $leadDays): array
    {
        $g = BigDecimal::of($gross)->toScale(3, RoundingMode::HalfUp);
        $cadangan = $g->multipliedBy($percent)->dividedBy(100, 3, RoundingMode::HalfUp);
        $total = $g->plus($cadangan);
        $available = BigDecimal::of($stock)->toScale(3, RoundingMode::HalfUp);
        $projected = $available->minus($total);
        $zero = BigDecimal::of('0.000');
        $net = $projected->compareTo($zero) < 0 ? $projected->negated() : $zero;
        // Zero or missing inputs do not establish a usable reorder point.
        $hasRop = $daily !== null && $leadDays !== null
            && BigDecimal::of($daily)->compareTo($zero) > 0
            && BigDecimal::of($leadDays)->compareTo($zero) > 0;
        $rop = $hasRop
            ? BigDecimal::of($daily)->multipliedBy($leadDays)->toScale(3, RoundingMode::HalfUp)
            : null;
        $threshold = $rop ?? BigDecimal::of($minimum)->toScale(3, RoundingMode::HalfUp);
        $gap = $threshold->minus($projected);
        $recommended = $gap->compareTo($zero) > 0 ? $gap : $zero;

        return [
            'kebutuhan_kotor' => (string) $g,
            'jumlah_cadangan' => (string) $cadangan,
            'total_kebutuhan_rencana' => (string) $total,
            'stok_tersedia' => (string) $available,
            'kebutuhan_bersih' => (string) $net,
            'stok_proyeksi' => (string) $projected,
            'nilai_rop' => $rop === null ? null : (string) $rop,
            'ambang_digunakan' => (string) $threshold,
            'dasar_ambang' => $hasRop ? 'ROP' : 'MINIMUM',
            'jumlah_disarankan' => (string) $recommended,
        ];
    }
}
