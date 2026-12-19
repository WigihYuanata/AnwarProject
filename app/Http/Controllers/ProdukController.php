<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProdukController extends Controller
{
    public function index()
    {
        $uid = auth()->id();
        $products = DB::table('produk')->where('id_pengguna', $uid)->orderBy('nama_produk')->get();
        $materials = DB::table('bahan_baku')->where('id_pengguna', $uid)->where('status_aktif', 1)->orderBy('nama_bahan')->get();
        $bom = DB::table('komposisi_bahan')->where('id_pengguna', $uid)->get()->groupBy('id_produk');

        return view('produk.index', compact('products', 'materials', 'bom'));
    }

    public function store(Request $request)
    {
        $data = $this->validateProduct($request);
        $uid = auth()->id();
        $this->assertUniqueMarketplaceCode($data['kode_produk_tuka_tuku'] ?? null, $uid);
        $imagePath = $request->file('gambar_produk')?->store('produk', 'public');

        try {
            DB::transaction(function () use ($data, $uid, $imagePath) {
                $id = DB::table('produk')->insertGetId([
                    'id_pengguna' => $uid,
                    'nama_produk' => $data['nama_produk'],
                    'satuan_jual' => $data['satuan_jual'],
                    'kode_produk_tuka_tuku' => $data['kode_produk_tuka_tuku'] ?? null,
                    'gambar_produk' => $imagePath,
                    'status_aktif' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $this->saveBom($uid, $id, $data['komposisi'] ?? []);
            });
        } catch (Throwable $exception) {
            if ($imagePath) Storage::disk('public')->delete($imagePath);
            throw $exception;
        }

        return back()->with('success', 'Menu berhasil disimpan.');
    }

    public function update(Request $request, int $id)
    {
        $data = $this->validateProduct($request);
        $uid = auth()->id();
        $product = DB::table('produk')->where('id_pengguna', $uid)->where('id_produk', $id)->first();
        abort_unless($product, 404);

        $this->assertUniqueMarketplaceCode($data['kode_produk_tuka_tuku'] ?? null, $uid, $id);
        $newImagePath = $request->file('gambar_produk')?->store('produk', 'public');

        try {
            DB::transaction(function () use ($data, $uid, $id, $newImagePath) {
                $changes = [
                    'nama_produk' => $data['nama_produk'],
                    'satuan_jual' => $data['satuan_jual'],
                    'kode_produk_tuka_tuku' => $data['kode_produk_tuka_tuku'] ?? null,
                    'updated_at' => now(),
                ];

                if ($newImagePath) {
                    $changes['gambar_produk'] = $newImagePath;
                }

                DB::table('produk')->where('id_pengguna', $uid)->where('id_produk', $id)->update($changes);
                DB::table('komposisi_bahan')->where('id_pengguna', $uid)->where('id_produk', $id)->delete();
                $this->saveBom($uid, $id, $data['komposisi'] ?? []);
            });
        } catch (Throwable $exception) {
            if ($newImagePath) Storage::disk('public')->delete($newImagePath);
            throw $exception;
        }

        if ($newImagePath && $product->gambar_produk) {
            Storage::disk('public')->delete($product->gambar_produk);
        }

        return back()->with('success', 'Menu berhasil diperbarui.');
    }

    private function validateProduct(Request $request): array
    {
        return $request->validate([
            'nama_produk' => 'required|string|max:150',
            'satuan_jual' => 'required|string|max:30',
            'kode_produk_tuka_tuku' => 'nullable|string|max:100',
            'gambar_produk' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'komposisi' => 'nullable|array',
            'komposisi.*' => 'nullable|numeric|min:0',
        ]);
    }

    private function assertUniqueMarketplaceCode(?string $code, int $uid, ?int $except = null): void
    {
        if (!$code) return;

        $query = DB::table('produk')
            ->where('id_pengguna', $uid)
            ->where('kode_produk_tuka_tuku', $code);

        if ($except) $query->where('id_produk', '!=', $except);

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'kode_produk_tuka_tuku' => 'Kode Tuka Tuku sudah digunakan oleh produk lain.',
            ]);
        }
    }

    private function saveBom(int $uid, int $productId, array $composition): void
    {
        foreach ($composition as $materialId => $qty) {
            if ($qty === null || $qty === '' || (float) $qty <= 0) continue;

            $valid = DB::table('bahan_baku')
                ->where('id_pengguna', $uid)
                ->where('id_bahan', (int) $materialId)
                ->where('status_aktif', 1)
                ->exists();

            if (!$valid) {
                throw ValidationException::withMessages(['komposisi' => 'Bahan baku tidak valid.']);
            }

            DB::table('komposisi_bahan')->insert([
                'id_pengguna' => $uid,
                'id_produk' => $productId,
                'id_bahan' => (int) $materialId,
                'jumlah_bahan_per_produk' => $qty,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
