<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BahanBakuController extends Controller
{
    public function index()
    {
        $uid = auth()->id();
        $materials = DB::table('bahan_baku')->where('id_pengguna',$uid)->orderBy('nama_bahan')->get();
        $stockStatus = DB::table('v_status_stok')->where('id_pengguna',$uid)->get()->keyBy('id_bahan');
        $history = DB::table('riwayat_stok')->where('id_pengguna',$uid)->orderByDesc('waktu_perubahan')->limit(15)->get();
        return view('bahan.index', compact('materials','stockStatus','history'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_bahan'=>'required|string|max:120','satuan_dasar'=>'required|in:gram,kg,ml,liter,butir,pcs',
            'stok_awal'=>'required|numeric|min:0|decimal:0,3','batas_stok_minimum'=>'required|numeric|min:0|decimal:0,3',
            'rata_pemakaian_harian'=>'nullable|numeric|min:0','waktu_tunggu_hari'=>'nullable|numeric|min:0',
            'persentase_cadangan'=>'required|numeric|min:0|max:100',
        ]);
        $uid = auth()->id();
        DB::transaction(function () use ($data,$uid) {
            $id = DB::table('bahan_baku')->insertGetId([
                'id_pengguna'=>$uid,'nama_bahan'=>$data['nama_bahan'],'satuan_dasar'=>$data['satuan_dasar'],
                'stok_saat_ini'=>$data['stok_awal'],'batas_stok_minimum'=>$data['batas_stok_minimum'],
                'rata_pemakaian_harian'=>$data['rata_pemakaian_harian'] ?? null,
                'waktu_tunggu_hari'=>$data['waktu_tunggu_hari'] ?? null,
                'persentase_cadangan'=>$data['persentase_cadangan'],'status_aktif'=>1,
                'created_at'=>now(),'updated_at'=>now(),
            ]);
            if ((float)$data['stok_awal'] > 0) {
                DB::table('riwayat_stok')->insert([
                    'id_pengguna'=>$uid,'id_bahan'=>$id,'jenis_perubahan'=>'PENYESUAIAN',
                    'jumlah_perubahan'=>$data['stok_awal'],'stok_sebelum'=>0,'stok_sesudah'=>$data['stok_awal'],
                    'keterangan'=>'Stok awal saat bahan dibuat','waktu_perubahan'=>now(),
                ]);
            }
        });
        return back()->with('success','Bahan baku berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'batas_stok_minimum'=>'required|numeric|min:0|decimal:0,3','rata_pemakaian_harian'=>'nullable|numeric|min:0|decimal:0,3',
            'waktu_tunggu_hari'=>'nullable|numeric|min:0','persentase_cadangan'=>'required|numeric|min:0|max:100',
        ]);
        $uid = auth()->id();
        $updated = DB::table('bahan_baku')->where('id_pengguna',$uid)->where('id_bahan',$id)->update($data + ['updated_at'=>now()]);
        abort_unless($updated,404);
        return back()->with('success','Pengaturan bahan berhasil disimpan.');
    }

    public function mutasi(Request $request, int $id)
    {
        $data = $request->validate([
            'jenis_perubahan'=>'required|in:MASUK,KELUAR,PENYESUAIAN',
            'jumlah'=>'required|numeric|not_in:0','keterangan'=>'nullable|string|max:255',
        ]);
        $uid = auth()->id();
        DB::transaction(function () use ($data,$uid,$id) {
            $bahan = DB::table('bahan_baku')->where('id_pengguna',$uid)->where('id_bahan',$id)->lockForUpdate()->first();
            if (!$bahan) abort(404);
            $qty = (float)$data['jumlah'];
            if ($data['jenis_perubahan']==='MASUK') $delta = abs($qty);
            elseif ($data['jenis_perubahan']==='KELUAR') $delta = -abs($qty);
            else $delta = $qty;
            $before = (float)$bahan->stok_saat_ini;
            $after = $before + $delta;
            if ($after < 0) throw ValidationException::withMessages(['jumlah'=>'Stok tidak mencukupi; saldo tidak boleh negatif.']);
            DB::table('bahan_baku')->where('id_pengguna',$uid)->where('id_bahan',$id)->update(['stok_saat_ini'=>$after,'updated_at'=>now()]);
            DB::table('riwayat_stok')->insert([
                'id_pengguna'=>$uid,'id_bahan'=>$id,'jenis_perubahan'=>$data['jenis_perubahan'],
                'jumlah_perubahan'=>$delta,'stok_sebelum'=>$before,'stok_sesudah'=>$after,
                'keterangan'=>$data['keterangan'] ?? null,'waktu_perubahan'=>now(),
            ]);
        });
        return back()->with('success','Jumlah stok berhasil diperbarui.');
    }
}
