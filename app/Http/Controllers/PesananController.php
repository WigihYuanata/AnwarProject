<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class PesananController extends Controller
{
    public function index(Request $request)
    {
        $uid = auth()->id();
        $filters = $request->validate([
            'sumber' => 'nullable|in:WHATSAPP,TUKA_TUKU',
            'status' => 'nullable|in:MENUNGGU,DIPROSES,SELESAI,DIBATALKAN',
            'dari' => 'nullable|date_format:Y-m-d',
            'sampai' => 'nullable|date_format:Y-m-d|after_or_equal:dari',
            'cari' => 'nullable|string|max:100',
        ]);
        $products = DB::table('produk')->where('id_pengguna',$uid)->where('status_aktif',1)->orderBy('nama_produk')->get();
        $query = DB::table('pesanan')->where('id_pengguna', $uid);
        foreach (['sumber' => 'sumber_pesanan', 'status' => 'status_pesanan'] as $key => $column) {
            if (!empty($filters[$key])) $query->where($column, $filters[$key]);
        }
        if (!empty($filters['dari'])) $query->whereDate('tanggal_pengambilan', '>=', $filters['dari']);
        if (!empty($filters['sampai'])) $query->whereDate('tanggal_pengambilan', '<=', $filters['sampai']);
        if (!empty($filters['cari'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('nama_pelanggan', 'like', '%'.$filters['cari'].'%')
                    ->orWhere('kode_pesanan_sumber', 'like', '%'.$filters['cari'].'%');
            });
        }
        $orders = $query->orderByDesc('tanggal_pemesanan')->orderByDesc('id_pesanan')->paginate(20)->withQueryString();
        $details = DB::table('detail_pesanan')->where('id_pengguna', $uid)
            ->whereIn('id_pesanan', $orders->pluck('id_pesanan'))->get()->groupBy('id_pesanan');
        return view('pesanan.index', compact('products','orders','details'));
    }

    public function updateStatus(Request $request, int $id)
    {
        $data = $request->validate(['status_pesanan' => 'required|in:MENUNGGU,DIPROSES,SELESAI,DIBATALKAN']);
        $order = DB::table('pesanan')->where('id_pengguna', auth()->id())->where('id_pesanan', $id)->first();
        abort_unless($order, 404);
        DB::table('pesanan')->where('id_pengguna', auth()->id())->where('id_pesanan', $id)
            ->update(['status_pesanan' => $data['status_pesanan'], 'updated_at' => now()]);
        return back()->with('success', 'Status pesanan tersimpan. Buat kembali daftar belanja agar jumlah bahannya sesuai.');
    }

    public function storeWhatsApp(Request $request)
    {
        $data = $request->validate([
            'nama_pelanggan'=>'required|string|max:120','tanggal_pengambilan'=>'required|date',
            'catatan'=>'nullable|string','items'=>'required|array|min:1',
            'items.*.id_produk'=>'required|integer','items.*.jumlah'=>'required|integer|min:1',
        ]);
        $uid = auth()->id();
        DB::transaction(function () use ($data,$uid) {
            $orderId = DB::table('pesanan')->insertGetId([
                'id_pengguna'=>$uid,'sumber_pesanan'=>'WHATSAPP','kode_pesanan_sumber'=>null,
                'nama_pelanggan'=>$data['nama_pelanggan'],'tanggal_pemesanan'=>now(),
                'tanggal_pengambilan'=>$data['tanggal_pengambilan'],'status_pesanan'=>'MENUNGGU',
                'status_pesanan_sumber'=>null,'catatan'=>$data['catatan'] ?? null,
                'created_at'=>now(),'updated_at'=>now(),
            ]);
            foreach ($data['items'] as $item) {
                $product = DB::table('produk')->where('id_pengguna',$uid)->where('id_produk',$item['id_produk'])->where('status_aktif',1)->first();
                if (!$product) throw ValidationException::withMessages(['items'=>'Menu tidak ditemukan.']);
                DB::table('detail_pesanan')->insert([
                    'id_pengguna'=>$uid,'id_pesanan'=>$orderId,'id_produk'=>$product->id_produk,
                    'nama_produk_saat_pesan'=>$product->nama_produk,'jumlah'=>$item['jumlah'],
                    'created_at'=>now(),'updated_at'=>now(),
                ]);
            }
        });
        return back()->with('success','Pesanan WhatsApp berhasil dicatat.');
    }

    public function importTukaTuku(Request $request)
    {
        $request->validate(['file'=>'required|file|mimes:csv,txt|max:5120']);
        $uid = auth()->id();
        $path = $request->file('file')->getRealPath();
        $handle = fopen($path,'r');
        if (!$handle) throw ValidationException::withMessages(['file'=>'File pesanan tidak dapat dibuka.']);
        $headers = fgetcsv($handle,0,',');
        if (!$headers) { fclose($handle); throw ValidationException::withMessages(['file'=>'File pesanan masih kosong.']); }
        $headers[0] = preg_replace('/^\xEF\xBB\xBF/','',$headers[0]);
        $headers = array_map(fn($v)=>trim((string)$v),$headers);
        if (in_array('', $headers, true) || count(array_unique($headers)) !== count($headers)
            || !mb_check_encoding(implode(',', $headers), 'UTF-8')) {
            fclose($handle);
            throw ValidationException::withMessages(['file'=>'Bagian judul kolom pada file tidak sesuai. Gunakan contoh file yang disediakan.']);
        }
        $required = ['kode_pesanan_sumber','tanggal_pengambilan','status_pesanan','kode_produk_tuka_tuku','jumlah'];
        foreach ($required as $column) if (!in_array($column,$headers,true)) {
            fclose($handle); throw ValidationException::withMessages(['file'=>"Kolom wajib tidak ditemukan: {$column}"]);
        }
        $groups=[]; $line=1;
        while (($values=fgetcsv($handle,0,','))!==false) {
            $line++;
            if (count($values)===1 && trim((string)$values[0])==='') continue;
            if (count($values)!==count($headers)) {
                $invalidRows[]="Baris {$line}: jumlah kolom tidak sesuai header.";
                continue;
            }
            if (!mb_check_encoding(implode(',', $values), 'UTF-8')) {
                $invalidRows[]="Baris {$line}: teks bukan UTF-8.";
                continue;
            }
            $row=array_combine($headers,$values);
            $key=trim((string)$row['kode_pesanan_sumber']);
            if ($key==='') { $invalidRows[]="Baris {$line}: kode pesanan kosong."; continue; }
            $row['_line']=$line;
            $groups[$key][]=$row;
        }
        fclose($handle);
        $inserted=0; $duplicates=0; $skipped=$invalidRows ?? [];
        foreach ($groups as $externalCode=>$rows) {
            if (DB::table('pesanan')->where('id_pengguna',$uid)->where('sumber_pesanan','TUKA_TUKU')->where('kode_pesanan_sumber',$externalCode)->exists()) { $duplicates++; continue; }
            $items=[]; $header=$rows[0]; $problem=null;
            foreach ($rows as $row) {
                $product=DB::table('produk')->where('id_pengguna',$uid)->where('kode_produk_tuka_tuku',trim((string)$row['kode_produk_tuka_tuku']))->where('status_aktif',1)->first();
                if (!$product) { $problem="Kode menu Tuka Tuku belum terdaftar: ".trim((string)$row['kode_produk_tuka_tuku']); break; }
                $qty=filter_var(trim((string)$row['jumlah']), FILTER_VALIDATE_INT);
                if ($qty===false || $qty<1) { $problem='Jumlah menu harus paling sedikit 1.'; break; }
                $items[]=['product'=>$product,'qty'=>$qty,'line'=>$row];
            }
            $pickup=trim((string)$header['tanggal_pengambilan']);
            if (!$problem && !$this->isDate($pickup)) $problem='Tanggal pengambilan harus berformat YYYY-MM-DD.';
            foreach ($rows as $row) {
                if ($row['tanggal_pengambilan'] !== $header['tanggal_pengambilan'] || $row['status_pesanan'] !== $header['status_pesanan']) {
                    $problem='Tanggal ambil atau status berbeda untuk nomor pesanan yang sama.';
                    break;
                }
            }
            if (!$problem && !empty($header['tanggal_pemesanan'])) {
                try { Carbon::parse($header['tanggal_pemesanan']); }
                catch (\Throwable $e) { $problem='Tanggal pemesanan tidak valid.'; }
            }
            $rawStatus=trim((string)$header['status_pesanan']);
            $status=$this->normalizeStatus($rawStatus);
            if (!$status && !$problem) $problem='Status pesanan tidak dikenali.';
            if ($problem) { $skipped[]="Pesanan {$externalCode}: {$problem}"; continue; }
            DB::transaction(function () use ($uid,$externalCode,$header,$items,$pickup,$rawStatus,$status) {
                $orderId=DB::table('pesanan')->insertGetId([
                    'id_pengguna'=>$uid,'sumber_pesanan'=>'TUKA_TUKU','kode_pesanan_sumber'=>$externalCode,
                    'nama_pelanggan'=>trim((string)($header['nama_pelanggan'] ?? '')) ?: null,
                    'tanggal_pemesanan'=>!empty($header['tanggal_pemesanan']) ? Carbon::parse($header['tanggal_pemesanan']) : now(),
                    'tanggal_pengambilan'=>$pickup,'status_pesanan'=>$status,'status_pesanan_sumber'=>$rawStatus,
                    'created_at'=>now(),'updated_at'=>now(),
                ]);
                foreach ($items as $item) DB::table('detail_pesanan')->insert([
                    'id_pengguna'=>$uid,'id_pesanan'=>$orderId,'id_produk'=>$item['product']->id_produk,
                    'nama_produk_saat_pesan'=>$item['product']->nama_produk,'jumlah'=>$item['qty'],
                    'created_at'=>now(),'updated_at'=>now(),
                ]);
            });
            $inserted++;
        }
        return back()->with('import_report',[
            'inserted'=>$inserted,'duplicates'=>$duplicates,'skipped'=>$skipped,
        ]);
    }

    private function isDate(string $value): bool
    {
        $date=\DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function normalizeStatus(string $raw): ?string
    {
        $v=mb_strtolower(trim($raw));
        return match ($v) {
            'batal', 'dibatalkan', 'cancel', 'cancelled' => 'DIBATALKAN',
            'selesai', 'complete', 'completed' => 'SELESAI',
            'belum diproses', 'menunggu', 'pending' => 'MENUNGGU',
            'diproses', 'proses', 'processing' => 'DIPROSES',
            default => null,
        };
    }
}
