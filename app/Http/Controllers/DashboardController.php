<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $period = $request->validate([
            'mulai' => 'nullable|date_format:Y-m-d',
            'selesai' => 'nullable|date_format:Y-m-d|after_or_equal:mulai',
        ]);
        $start = $period['mulai'] ?? now()->subDays(29)->toDateString();
        $end = $period['selesai'] ?? now()->toDateString();
        if ($start > $end) {
            throw \Illuminate\Validation\ValidationException::withMessages(['mulai' => 'Tanggal mulai tidak boleh setelah tanggal selesai.']);
        }
        $uid = auth()->id();
        $ordersInPeriod = DB::table('pesanan')->where('id_pengguna', $uid)
            ->whereBetween('tanggal_pengambilan', [$start, $end]);
        $counts = [
            'produk' => DB::table('produk')->where('id_pengguna',$uid)->where('status_aktif',1)->count(),
            'bahan' => DB::table('bahan_baku')->where('id_pengguna',$uid)->where('status_aktif',1)->count(),
            'pesanan' => (clone $ordersInPeriod)->whereIn('status_pesanan',['MENUNGGU','DIPROSES'])->count(),
            'belanja' => DB::table('daftar_belanja')->where('id_pengguna',$uid)->where('status_daftar','AKTIF')->count(),
        ];
        $sources = (clone $ordersInPeriod)->select('sumber_pesanan')->selectRaw('COUNT(*) as jumlah')
            ->groupBy('sumber_pesanan')->pluck('jumlah', 'sumber_pesanan');
        $trendStart = Carbon::parse($end)->subDays(6)->toDateString();
        $trend = DB::table('pesanan')->where('id_pengguna', $uid)
            ->whereBetween('tanggal_pengambilan', [$start > $trendStart ? $start : $trendStart, $end])
            ->select('tanggal_pengambilan')->selectRaw('COUNT(*) as jumlah')
            ->groupBy('tanggal_pengambilan')->orderBy('tanggal_pengambilan')->get();
        $reminders = DB::table('v_pengingat_stok')->where('id_pengguna',$uid)->orderBy('nama_bahan')->limit(8)->get();
        // One card per order, irrespective of the number of product detail rows.
        $orders = DB::table('pesanan')->where('id_pengguna',$uid)
            ->orderByDesc('tanggal_pemesanan')->orderByDesc('id_pesanan')->limit(8)->get();
        return view('dashboard', compact('counts','reminders','orders','start','end','sources','trend'));
    }
}
