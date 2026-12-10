{{-- Halaman Data Master Kategori: daftar kategori, filter jenis, modal tambah/edit, dan toggle status --}}
@extends('layouts.app')

@section('title', 'Data Master Kategori - NERAFIN')

@section('content')
<div class="space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-lspgray-text">Data Master Kategori</h1>
            <p class="text-xs text-lspgray-soft mt-1">
                Kelola kategori penerimaan dan pengeluaran transaksi.
            </p>
        </div>
        <div>
            <button
                type="button"
                onclick="document.getElementById('modalTambahKategori').classList.remove('hidden')"
                class="inline-flex items-center gap-2 px-4 py-2.5 bg-teal hover:bg-teal-dark text-white rounded-xl text-xs font-semibold shadow-xs transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                <span>Tambah Kategori</span>
            </button>
        </div>
    </div>

    <!-- Master Navigation Tabs -->
    <div class="bg-white rounded-2xl border border-lspgray-border p-1.5 flex items-center gap-2 w-fit shadow-xs">
        <a href="{{ route('categories.index') }}" class="px-5 py-2 rounded-xl text-xs font-semibold bg-teal-soft text-teal shadow-2xs">
            Kategori
        </a>
        <a href="{{ route('assessors.index') }}" class="px-5 py-2 rounded-xl text-xs font-semibold text-lspgray-soft hover:text-lspgray-text hover:bg-lspgray-bg transition-colors">
            Asesor
        </a>
        <a href="{{ route('fund-allocations.index') }}" class="px-5 py-2 rounded-xl text-xs font-semibold text-lspgray-soft hover:text-lspgray-text hover:bg-lspgray-bg transition-colors">
            Alokasi Dana
        </a>
    </div>

    <!-- Top 4 Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 shadow-xs">
            <p class="text-xs font-medium text-lspgray-soft">Total kategori</p>
            <h3 class="text-2xl font-bold text-lspgray-text mt-2">{{ $totalCategories }}</h3>
        </div>
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 shadow-xs">
            <p class="text-xs font-medium text-lspgray-soft">Penerimaan aktif</p>
            <h3 class="text-2xl font-bold text-lspgray-text mt-2">{{ $activeIncome }}</h3>
        </div>
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 shadow-xs">
            <p class="text-xs font-medium text-lspgray-soft">Pengeluaran aktif</p>
            <h3 class="text-2xl font-bold text-lspgray-text mt-2">{{ $activeExpense }}</h3>
        </div>
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 shadow-xs">
            <p class="text-xs font-medium text-lspgray-soft">Kategori nonaktif</p>
            <h3 class="text-2xl font-bold text-lspgray-text mt-2">{{ $inactiveCategories }}</h3>
        </div>
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-2xl border border-lspgray-border p-6 shadow-xs">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-5">
            <div>
                <h2 class="text-sm font-bold text-lspgray-text">Daftar kategori</h2>
                <p class="text-xs text-lspgray-muted mt-0.5">Kategori wajib sesuai dengan jenis transaksi yang dipilih.</p>
            </div>

            <!-- Filters -->
            <form method="GET" action="{{ route('categories.index') }}" class="flex items-center gap-3">
                <select
                    name="type"
                    onchange="this.form.submit()"
                    class="px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs text-lspgray-text focus:outline-none focus:border-teal">
                    <option value="Semua" {{ request('type') == 'Semua' ? 'selected' : '' }}>Semua Jenis</option>
                    <option value="Penerimaan" {{ request('type') == 'Penerimaan' ? 'selected' : '' }}>Penerimaan</option>
                    <option value="Pengeluaran" {{ request('type') == 'Pengeluaran' ? 'selected' : '' }}>Pengeluaran</option>
                </select>

                <div class="relative">
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari..."
                        class="pl-8 pr-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs text-lspgray-text placeholder-lspgray-muted focus:outline-none focus:border-teal">
                    <svg class="w-3.5 h-3.5 text-lspgray-muted absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-lspgray-border text-[11px] font-semibold text-lspgray-muted uppercase tracking-wider">
                        <th class="py-3 px-3">KODE</th>
                        <th class="py-3 px-3">JENIS</th>
                        <th class="py-3 px-3">NAMA KATEGORI</th>
                        <th class="py-3 px-3">DESKRIPSI</th>
                        <th class="py-3 px-3 text-center">STATUS</th>
                        <th class="py-3 px-3 text-center">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-lspgray-border/60">
                    @forelse($categories as $c)
                    <tr class="hover:bg-lspgray-bg/50 transition-colors">
                        <td class="py-3.5 px-3 font-semibold text-lspgray-text whitespace-nowrap">{{ $c->formatted_code }}</td>
                        <td class="py-3.5 px-3 whitespace-nowrap">
                            @if($c->type === 'Penerimaan')
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-lspgreen-soft text-lspgreen">
                                <span class="w-1.5 h-1.5 rounded-full bg-lspgreen"></span>
                                Penerimaan
                            </span>
                            @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-lspred-soft text-lspred">
                                <span class="w-1.5 h-1.5 rounded-full bg-lspred"></span>
                                Pengeluaran
                            </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-3 font-medium text-lspgray-text">{{ $c->name }}</td>
                        <td class="py-3.5 px-3 text-lspgray-soft">{{ $c->description ?? '-' }}</td>
                        <td class="py-3.5 px-3 text-center whitespace-nowrap">
                            @if($c->is_active)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-lspgreen-soft text-lspgreen">
                                <span class="w-1.5 h-1.5 rounded-full bg-lspgreen"></span>
                                Aktif
                            </span>
                            @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-gray-100 text-gray-500">
                                <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                                Nonaktif
                            </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-3 text-center whitespace-nowrap">
                            <div class="flex items-center justify-center gap-2">

                                {{-- Tombol ini membuka modal edit dan mengirimkan seluruh data kategori --}}
                                <button
                                    type="button"
                                    class="js-edit-category text-teal hover:underline font-semibold"
                                    data-id="{{ $c->id }}"
                                    data-code="{{ $c->code }}"
                                    data-type="{{ $c->type }}"
                                    data-name="{{ $c->name }}"
                                    data-description="{{ $c->description }}"
                                    data-is-active="{{ $c->is_active ? '1' : '0' }}">
                                    Edit
                                </button>

                                <span class="text-lspgray-muted">|</span>

                                {{-- Form PATCH dipakai untuk mengubah status aktif atau nonaktif kategori --}}
                                <form
                                    method="POST"
                                    action="{{ route('categories.toggle', ['category' => $c->id]) }}"
                                    class="inline js-toggle-category">
                                    @csrf
                                    @method('PATCH')

                                    <button type="submit" class="text-lspgray-soft hover:text-lspgray-text font-medium">
                                        {{ $c->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-6 text-center text-lspgray-muted">Belum ada data kategori.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="mt-6 flex flex-col sm:flex-row items-center justify-between gap-4 pt-4 border-t border-lspgray-border text-xs text-lspgray-muted">
            <div>
                Menampilkan {{ $categories->firstItem() ?? 0 }}-{{ $categories->lastItem() ?? 0 }} dari {{ $categories->total() }} kategori
            </div>
            <div>
                {{ $categories->links() }}
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Kategori -->
<div id="modalTambahKategori" class="fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl border border-lspgray-border max-w-md w-full p-6 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-lspgray-text">Tambah Kategori Baru</h3>
            <button type="button" onclick="document.getElementById('modalTambahKategori').classList.add('hidden')" class="text-lspgray-muted hover:text-lspgray-text text-lg">&times;</button>
        </div>
        <form method="POST" action="{{ route('categories.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Jenis Kategori *</label>
                <select name="type" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal" required>
                    <option value="Penerimaan">Penerimaan</option>
                    <option value="Pengeluaran">Pengeluaran</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Nama Kategori *</label>
                <input type="text" name="name" placeholder="Contoh: Honor Asesor" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Deskripsi</label>
                <textarea name="description" rows="2" placeholder="Keterangan kategori..." class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal"></textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Status *</label>
                <select name="is_active" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal" required>
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
            <div class="flex items-center justify-end gap-3 pt-3">
                <button type="button" onclick="document.getElementById('modalTambahKategori').classList.add('hidden')" class="px-4 py-2 border border-lspgray-border rounded-xl text-xs font-medium text-lspgray-soft hover:bg-lspgray-bg">Batal</button>
                <button type="submit" class="px-4 py-2 bg-teal hover:bg-teal-dark text-white rounded-xl text-xs font-semibold shadow-xs">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Kategori -->
<div id="modalEditKategori" class="fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl border border-lspgray-border max-w-md w-full p-6 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-lspgray-text">Edit Kategori</h3>
            <button type="button" onclick="document.getElementById('modalEditKategori').classList.add('hidden')" class="text-lspgray-muted hover:text-lspgray-text text-lg">&times;</button>
        </div>
        <form id="formEditKategori" method="POST" action="" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Jenis Kategori *</label>
                <select id="edit_type" name="type" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal" required>
                    <option value="Penerimaan">Penerimaan</option>
                    <option value="Pengeluaran">Pengeluaran</option>
                </select>
            </div>
            {{-- Field kode kategori untuk mengedit data kategori --}}
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Kode Kategori</label>
                <input
                    type="text"
                    id="edit_code"
                    name="code"
                    maxlength="50"
                    class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal">
            </div>
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Nama Kategori *</label>
                <input type="text" id="edit_name" name="name" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Deskripsi</label>
                <textarea id="edit_description" name="description" rows="2" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal"></textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Status *</label>
                <select id="edit_is_active" name="is_active" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal" required>
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
            <div class="flex items-center justify-end gap-3 pt-3">
                <button type="button" onclick="document.getElementById('modalEditKategori').classList.add('hidden')" class="px-4 py-2 border border-lspgray-border rounded-xl text-xs font-medium text-lspgray-soft hover:bg-lspgray-bg">Batal</button>
                <button type="submit" class="px-4 py-2 bg-teal hover:bg-teal-dark text-white rounded-xl text-xs font-semibold shadow-xs">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

{{-- Memuat JavaScript pada posisi stack scripts milik layout agar event tombol Edit dijalankan --}}
@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Mengisi dan membuka modal edit kategori berdasarkan tombol Edit yang diklik.
            document.querySelectorAll('.js-edit-category').forEach(function(button) {
                button.addEventListener('click', function() {
                    const modal = document.getElementById('modalEditKategori');
                    const form = document.getElementById('formEditKategori');

                    // Mengubah action form supaya mengarah ke kategori yang dipilih.
                    form.action = '/categories/' + button.dataset.id;

                    document.getElementById('edit_code').value = button.dataset.code || '';
                    document.getElementById('edit_type').value = button.dataset.type || 'Penerimaan';
                    document.getElementById('edit_name').value = button.dataset.name || '';
                    document.getElementById('edit_description').value = button.dataset.description || '';
                    document.getElementById('edit_is_active').value =
                        button.dataset.isActive === '1' ? '1' : '0';

                    modal.classList.remove('hidden');
                });
            });
        });

        // Memastikan form toggle status tetap dapat dikirim meskipun modal atau halaman dirender ulang.
        document.querySelectorAll('.js-toggle-category').forEach(function(form) {
            form.addEventListener('submit', function() {
                const button = form.querySelector('button[type="submit"]');
                button.disabled = true;
            });
        });
    </script>
@endpush