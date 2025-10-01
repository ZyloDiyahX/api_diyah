<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    /**
     * Tampilkan semua produk beserta pemilik (user).
     */
    public function index()
    {
        $products = Product::query()
            ->where('is_available', true)
            ->with('user')
            ->get();

        return response()->json([
            'status' => 'Sukses',
            'data'   => $products
        ]);
    }

    /**
     * Cari produk berdasarkan nama (minimal 3 huruf).
     */
    public function search(Request $req)
    {
        try {
            $validated = $req->validate([
                'teks' => 'required|min:3'
            ], [
                'teks.required' => 'Woy! Kolom :attribute jangan dikosongin lah 😤',
                'teks.min'      => 'Cuma :min huruf? Kurang panjang bro ✍️',
            ], [
                'teks' => 'kata kunci pencarian'
            ]);

            $products = Product::query()
                ->where('name', 'like', '%' . $req->teks . '%')
                ->with('user')
                ->get();

            return response()->json([
                'status' => 'Sukses',
                'data'   => $products,
            ]);
        } catch (ValidationException $ex) {
            return response()->json([
                'status' => 'Gagal',
                'errors' => $ex->errors(),
            ]);
        }
    }

    /**
     * Tambah produk baru ke database.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'user_id'     => 'required|exists:users,id',
                'name'        => 'required|string|max:255',
                'description' => 'nullable|string',
                'price'       => 'required|numeric|min:0',
                'stock'       => 'required|integer|min:0',
                'image_path'  => 'nullable|string|max:255',
                'is_available'=> 'boolean',
            ], [
                'user_id.required' => 'ID user wajib diisi, jangan males 😎',
                'user_id.exists'   => 'User-nya gak ketemu bro 🙅',
                'name.required'    => 'Nama produk harus ada, masa kosong? 🤨',
                'price.required'   => 'Harga jangan lupa diisi!',
                'price.numeric'    => 'Harga harus angka, jangan huruf 😂',
                'stock.required'   => 'Stok wajib dicantumin!',
                'stock.integer'    => 'Stok harus angka bulat, bukan koma-koma 😏',
            ]);

            $validated['is_available'] = $request->is_available ?? true;

            $product = Product::create($validated);

            return response()->json([
                'status'  => 'Sukses',
                'message' => 'Produk baru berhasil ditambahkan 🎉',
                'data'    => $product->load('user')
            ]);
        } catch (ValidationException $ex) {
            return response()->json([
                'status' => 'Gagal',
                'errors' => $ex->errors(),
            ]);
        }
    }

    /**
     * Detail produk berdasarkan ID (?id=1).
     */
    public function show(Request $request)
    {
        $product = Product::find($request->id);

        if (!$product) {
            return response()->json([
                'status'  => 'Gagal',
                'message' => 'Produk gak ketemu bro 😢'
            ]);
        }

        return response()->json([
            'status' => 'Sukses',
            'data'   => $product->load('user')
        ]);
    }

    /**
     * Update produk (?id=1).
     */
    public function update(Request $request)
    {
        try {
            $product = Product::find($request->id);

            if (!$product) {
                return response()->json([
                    'status'  => 'Gagal',
                    'message' => 'Produk gak ketemu, update gagal 😶'
                ]);
            }

            $validated = $request->validate([
                'name'        => 'nullable|string|max:255',
                'description' => 'nullable|string',
                'price'       => 'nullable|numeric|min:0',
                'stock'       => 'nullable|integer|min:0',
                'image_path'  => 'nullable|string|max:255',
                'is_available'=> 'boolean',
            ]);

            $validated = array_filter($validated, fn($v) => $v !== null);

            $product->update($validated);

            return response()->json([
                'status'  => 'Sukses',
                'message' => 'Produk berhasil diupdate 🔧',
                'data'    => $product->load('user')
            ]);
        } catch (ValidationException $ex) {
            return response()->json([
                'status' => 'Gagal',
                'errors' => $ex->errors(),
            ]);
        }
    }

    /**
     * Hapus produk (?id=1).
     */
    public function destroy(Request $request)
    {
        $product = Product::find($request->id);

        if (!$product) {
            return response()->json([
                'status'  => 'Gagal',
                'message' => 'Produk gak ada, hapus gagal 😬'
            ]);
        }

        $product->delete();

        return response()->json([
            'status'  => 'Sukses',
            'message' => 'Produk berhasil dihapus 🗑️'
        ]);
    }
}
