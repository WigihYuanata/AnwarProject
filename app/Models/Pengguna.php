<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pengguna extends Authenticatable
{
    protected $table = 'pengguna';
    protected $primaryKey = 'id_pengguna';
    protected $fillable = ['nama_pemilik','nama_usaha','email','password','alamat_usaha','jenis_usaha','status_aktif'];
    protected $hidden = ['password'];

    public function getAuthPassword(): string { return $this->password; }
    public function produk(): HasMany { return $this->hasMany(Produk::class, 'id_pengguna', 'id_pengguna'); }
    public function bahanBaku(): HasMany { return $this->hasMany(BahanBaku::class, 'id_pengguna', 'id_pengguna'); }
    public function pesanan(): HasMany { return $this->hasMany(Pesanan::class, 'id_pengguna', 'id_pengguna'); }
}
