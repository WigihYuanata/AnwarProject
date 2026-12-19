<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Produk extends Model
{
    protected $table = 'produk';
    protected $primaryKey = 'id_produk';
    protected $fillable = ['id_pengguna','nama_produk','satuan_jual','kode_produk_tuka_tuku','gambar_produk','status_aktif'];
}
