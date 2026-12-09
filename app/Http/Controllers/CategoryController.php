<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Controller master data kategori transaksi (khusus Bendahara).
class CategoryController extends Controller
{
    // Menampilkan daftar kategori dengan filter jenis/pencarian dan ringkasan jumlah aktif.
    public function index(Request $request): View
    {
        $query = Category::query();

        if ($request->filled('type') && $request->type !== 'Semua') {
            $query->where('type', $request->type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $categories = $query->orderBy('id')->paginate(10)->withQueryString();

        $totalCategories = Category::count();
        $activeIncome = Category::where('type', 'Penerimaan')->where('is_active', true)->count();
        $activeExpense = Category::where('type', 'Pengeluaran')->where('is_active', true)->count();
        $inactiveCategories = Category::where('is_active', false)->count();

        return view('categories.index', compact(
            'categories',
            'totalCategories',
            'activeIncome',
            'activeExpense',
            'inactiveCategories'
        ));
    }

    // Menyimpan kategori transaksi baru setelah validasi input.
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:50'],
            'type' => ['required', 'in:Penerimaan,Pengeluaran'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ], [
            'type.required' => 'Jenis kategori wajib dipilih.',
            'type.in' => 'Jenis kategori harus Penerimaan atau Pengeluaran.',
            'name.required' => 'Nama kategori wajib diisi.',
            'is_active.required' => 'Status kategori wajib dipilih.',
        ]);

        Category::create($validated);

        return redirect()->route('categories.index')->with('success', 'Kategori baru berhasil ditambahkan.');
    }

    // Memperbarui data kategori; jenis kategori dikunci jika sudah dipakai transaksi.
    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:50'],
            'type' => ['required', 'in:Penerimaan,Pengeluaran'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ], [
            'type.required' => 'Jenis kategori wajib dipilih.',
            'type.in' => 'Jenis kategori harus Penerimaan atau Pengeluaran.',
            'name.required' => 'Nama kategori wajib diisi.',
            'is_active.required' => 'Status kategori wajib dipilih.',
        ]);

        if (
            $validated['type'] !== $category->type
            && $category->transactions()->exists()
        ) {
            return back()->withErrors([
                'type' => 'Jenis kategori tidak dapat diubah karena kategori sudah digunakan oleh transaksi.',
            ])->withInput();
        }

        $category->update($validated);

        return redirect()->route('categories.index')->with('success', 'Data kategori berhasil diperbarui.');
    }

    // Mengubah status aktif/nonaktif kategori.
    public function toggleStatus(Category $category): RedirectResponse
    {
        $category->update(['is_active' => !$category->is_active]);
        $statusText = $category->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('categories.index')->with('success', "Kategori {$category->name} berhasil {$statusText}.");
    }

    // Menghapus kategori jika belum memiliki transaksi terkait.
    public function destroy(Category $category): RedirectResponse
    {
        if ($category->transactions()->exists()) {
            return back()->with('error', 'Kategori tidak dapat dihapus karena sudah memiliki transaksi terkait.');
        }

        $category->delete();

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil dihapus.');
    }
}
