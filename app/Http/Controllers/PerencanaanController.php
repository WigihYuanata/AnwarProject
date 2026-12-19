<?php

namespace App\Http\Controllers;

use App\Services\PerencanaanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PerencanaanController extends Controller
{
    public function index()
    {
        $uid=auth()->id();
        $lists=DB::table('daftar_belanja')->where('id_pengguna',$uid)->orderByDesc('created_at')->limit(30)->get();
        $reminders=DB::table('v_pengingat_stok')->where('id_pengguna',$uid)->orderBy('nama_bahan')->get();
        return view('perencanaan.index',compact('lists','reminders'));
    }

    public function store(Request $request, PerencanaanService $service)
    {
        $data=$request->validate(['tanggal_mulai'=>'required|date','tanggal_selesai'=>'required|date|after_or_equal:tanggal_mulai']);
        $id=$service->generate(auth()->id(),$data['tanggal_mulai'],$data['tanggal_selesai']);
        return redirect()->route('perencanaan.show',$id)->with('success','Daftar belanja berhasil dibuat.');
    }

    public function show(int $id)
    {
        $uid=auth()->id();
        $list=DB::table('daftar_belanja')->where('id_pengguna',$uid)->where('id_daftar_belanja',$id)->first();
        abort_unless($list,404);
        $details=DB::table('detail_daftar_belanja as d')->join('bahan_baku as b',function($j){$j->on('b.id_pengguna','=','d.id_pengguna')->on('b.id_bahan','=','d.id_bahan');})
            ->where('d.id_pengguna',$uid)->where('d.id_daftar_belanja',$id)->orderBy('b.nama_bahan')->select('d.*','b.nama_bahan','b.satuan_dasar')->get();
        $orders=DB::table('pesanan_daftar_belanja as pdb')->join('pesanan as p',function($j){$j->on('p.id_pengguna','=','pdb.id_pengguna')->on('p.id_pesanan','=','pdb.id_pesanan');})
            ->where('pdb.id_pengguna',$uid)->where('pdb.id_daftar_belanja',$id)->select('p.*')->get();
        return view('perencanaan.show',compact('list','details','orders'));
    }

    public function archive(int $id)
    {
        $changed = DB::table('daftar_belanja')->where('id_pengguna', auth()->id())
            ->where('id_daftar_belanja', $id)->where('status_daftar', 'AKTIF')
            ->update(['status_daftar' => 'SELESAI', 'updated_at' => now()]);
        abort_unless($changed, 404);

        return redirect()->route('perencanaan.index')
            ->with('success', 'Daftar selesai disimpan dalam riwayat.');
    }
}
