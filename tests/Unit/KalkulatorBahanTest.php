<?php

namespace Tests\Unit;

use App\Services\KalkulatorBahan;
use PHPUnit\Framework\TestCase;

class KalkulatorBahanTest extends TestCase
{
    public function test_contoh_numerik_bab_dua(): void
    {
        // Oracle manual: (2 × 0.250) + (3 × 0.100) = 0.800 kg.
        $result = (new KalkulatorBahan())->hitung('0.800', '10.00', '0.600', '0.100', '0.200', '2.00');
        $this->assertSame('0.800', $result['kebutuhan_kotor']);
        $this->assertSame('0.080', $result['jumlah_cadangan']);
        $this->assertSame('0.880', $result['total_kebutuhan_rencana']);
        $this->assertSame('0.280', $result['kebutuhan_bersih']);
        $this->assertSame('-0.280', $result['stok_proyeksi']);
        $this->assertSame('0.400', $result['nilai_rop']);
        $this->assertSame('0.680', $result['jumlah_disarankan']);
    }

    public function test_stok_cukup_dan_rop_tidak_valid_memakai_minimum(): void
    {
        $result = (new KalkulatorBahan())->hitung('0.500', '0', '2.000', '0.300', '0', '2');
        $this->assertSame('0.000', $result['kebutuhan_bersih']);
        $this->assertSame('1.500', $result['stok_proyeksi']);
        $this->assertNull($result['nilai_rop']);
        $this->assertSame('MINIMUM', $result['dasar_ambang']);
        $this->assertSame('0.000', $result['jumlah_disarankan']);
    }

    public function test_pembulatan_tiga_desimal_dilakukan_sebelum_disimpan(): void
    {
        $result = (new KalkulatorBahan())->hitung('0.005', '10', '0', '0', null, null);
        $this->assertSame('0.001', $result['jumlah_cadangan']);
        $this->assertSame('0.006', $result['total_kebutuhan_rencana']);
        $this->assertSame('0.006', $result['jumlah_disarankan']);
    }
}
