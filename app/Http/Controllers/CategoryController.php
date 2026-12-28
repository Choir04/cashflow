<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $query = Category::query()->withCount('transaksis');

        if ($tipe = $request->string('tipe')->toString()) {
            $query->where('tipe', $tipe);
        }

        $categories = $query->orderBy('tipe')->orderBy('nama')->get();

        return view('categories.index', [
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('categories', 'nama')->where(fn ($query) => $query->where('tipe', $request->input('tipe'))),
            ],
            'tipe' => ['required', Rule::in(['masuk', 'keluar'])],
            'warna' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
        ], [
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.unique' => 'Kategori dengan nama dan tipe tersebut sudah ada.',
            'warna.regex' => 'Format warna harus hex (contoh: #10b981).',
        ]);

        $category = Category::query()->create([
            ...$validated,
            'is_active' => true,
        ]);

        ActivityLog::record('create_category', "Menambahkan kategori {$category->nama} ({$category->tipe}).");

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('categories', 'nama')
                    ->ignore($category->id)
                    ->where(fn ($query) => $query->where('tipe', $request->input('tipe'))),
            ],
            'tipe' => ['required', Rule::in(['masuk', 'keluar'])],
            'warna' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category->update([
            'nama' => $validated['nama'],
            'tipe' => $validated['tipe'],
            'warna' => $validated['warna'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityLog::record('update_category', "Memperbarui kategori {$category->nama}.");

        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->transaksis()->exists()) {
            return back()->with('error', 'Kategori tidak dapat dihapus karena masih digunakan pada data transaksi.');
        }

        $nama = $category->nama;
        $category->delete();
        ActivityLog::record('delete_category', "Menghapus kategori {$nama}.");

        return back()->with('success', 'Kategori berhasil dihapus.');
    }
}
