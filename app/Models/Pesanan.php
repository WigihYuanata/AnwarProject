<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pesanan extends Model
{
    protected $table = 'pesanan';
    protected $primaryKey = 'id_pesanan';
    protected $fillable = ['id_pengguna','sumber_pesanan','kode_pesanan_sumber','nama_pelanggan','tanggal_pemesanan','tanggal_pengambilan','status_pesanan','status_pesanan_sumber','catatan'];
}
