<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BahanBaku extends Model
{
    protected $table = 'bahan_baku';
    protected $primaryKey = 'id_bahan';
    protected $fillable = ['id_pengguna','nama_bahan','satuan_dasar','stok_saat_ini','batas_stok_minimum','rata_pemakaian_harian','waktu_tunggu_hari','persentase_cadangan','status_aktif'];
}
