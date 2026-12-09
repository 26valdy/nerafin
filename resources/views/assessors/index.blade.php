{{-- Halaman Data Master Asesor: daftar asesor, ringkasan tabungan, modal tambah/edit, toggle status, dan ekspor CSV --}}
@extends('layouts.app')

@section('title', 'Data Master Asesor - NERAFIN')

@section('content')
<div class="space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-lspgray-text">Data Master Asesor</h1>
            <p class="text-xs text-lspgray-soft mt-1">
                Kelola identitas asesor dan pantau saldo tabungan terkait.
            </p>
        </div>
        <div>
            <button
                type="button"
                onclick="document.getElementById('modalTambahAsesor').classList.remove('hidden')"
                class="inline-flex items-center gap-2 px-4 py-2.5 bg-teal hover:bg-teal-dark text-white rounded-xl text-xs font-semibold shadow-xs transition-colors"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                </svg>
                <span>Tambah Asesor</span>
            </button>
        </div>
    </div>

    <!-- Master Navigation Tabs -->
    <div class="bg-white rounded-2xl border border-lspgray-border p-1.5 flex items-center gap-2 w-fit shadow-xs">
        <a href="{{ route('categories.index') }}" class="px-5 py-2 rounded-xl text-xs font-semibold text-lspgray-soft hover:text-lspgray-text hover:bg-lspgray-bg transition-colors">
            Kategori
        </a>
        <a href="{{ route('assessors.index') }}" class="px-5 py-2 rounded-xl text-xs font-semibold bg-teal-soft text-teal shadow-2xs">
            Asesor
        </a>
        <a href="{{ route('fund-allocations.index') }}" class="px-5 py-2 rounded-xl text-xs font-semibold text-lspgray-soft hover:text-lspgray-text hover:bg-lspgray-bg transition-colors">
            Alokasi Dana
        </a>
    </div>

    <!-- Top 3 Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 shadow-xs">
            <p class="text-xs font-medium text-lspgray-soft">Total asesor</p>
            <h3 class="text-2xl font-bold text-lspgray-text mt-2">{{ $totalAssessors }}</h3>
        </div>
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 shadow-xs">
            <p class="text-xs font-medium text-lspgray-soft">Asesor aktif</p>
            <h3 class="text-2xl font-bold text-lspgray-text mt-2">{{ $activeAssessors }}</h3>
        </div>
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 shadow-xs">
            <p class="text-xs font-medium text-lspgray-soft">Total tabungan</p>
            <h3 class="text-2xl font-bold text-lspgray-text mt-2">Rp {{ number_format($totalSavings, 0, ',', '.') }}</h3>
        </div>
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-2xl border border-lspgray-border p-6 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-5">
            <div>
                <h2 class="text-sm font-bold text-lspgray-text">Daftar asesor</h2>
                <p class="text-xs text-lspgray-muted mt-0.5">Data asesor aktif dapat dipilih pada transaksi honor dan tabungan.</p>
            </div>

            <!-- Search Filter -->
            <form method="GET" action="{{ route('assessors.index') }}" class="flex items-center gap-3">
                <div class="relative">
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari Asesor..."
                        class="pl-8 pr-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs text-lspgray-text placeholder-lspgray-muted focus:outline-none focus:border-teal"
                    >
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
                        <th class="py-3 px-3">NAMA ASESOR</th>
                        <th class="py-3 px-3">NO. REGISTRASI</th>
                        <th class="py-3 px-3">BIDANG KOMPETENSI</th>
                        <th class="py-3 px-3 text-right">SALDO TABUNGAN</th>
                        <th class="py-3 px-3 text-center">STATUS</th>
                        <th class="py-3 px-3 text-center">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-lspgray-border/60">
                    @forelse($assessors as $a)
                        <tr class="hover:bg-lspgray-bg/50 transition-colors">
                            <td class="py-3.5 px-3 font-semibold text-lspgray-text whitespace-nowrap">{{ $a->formatted_code }}</td>
                            <td class="py-3.5 px-3 font-medium text-lspgray-text whitespace-nowrap">{{ $a->name }}</td>
                            <td class="py-3.5 px-3 text-lspgray-soft whitespace-nowrap">{{ $a->no_registration ?? '-' }}</td>
                            <td class="py-3.5 px-3 text-lspgray-soft">{{ $a->competency_field ?? '-' }}</td>
                            <td class="py-3.5 px-3 text-right font-semibold text-lspgray-text whitespace-nowrap">
                                Rp {{ number_format($a->balance, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-3 text-center whitespace-nowrap">
                                @if($a->is_active)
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
                                    <button
                                        type="button"
                                        class="js-edit-assessor text-teal hover:underline font-semibold"
                                        data-id="{{ $a->id }}"
                                        data-name="{{ $a->name }}"
                                        data-registration="{{ $a->no_registration }}"
                                        data-field="{{ $a->competency_field }}"
                                        data-is-active="{{ $a->is_active ? 1 : 0 }}"
                                    >
                                        Edit
                                    </button>
                                    <span class="text-lspgray-muted">|</span>
                                    <form method="POST" action="{{ route('assessors.toggle', $a) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-lspgray-soft hover:text-lspgray-text font-medium">
                                            {{ $a->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-6 text-center text-lspgray-muted">Belum ada data asesor.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Footer with Pagination & Export -->
        <div class="mt-6 flex flex-col sm:flex-row items-center justify-between gap-4 pt-4 border-t border-lspgray-border text-xs text-lspgray-muted">
            <div>
                Menampilkan {{ $assessors->firstItem() ?? 0 }}-{{ $assessors->lastItem() ?? 0 }} dari {{ $assessors->total() }} asesor
            </div>
            <div class="flex items-center gap-4">
                {{ $assessors->links() }}
                <!-- Ekspor Data Button (from UI/UX 05) -->
                <a
                    href="{{ route('assessors.export') }}"
                    class="inline-flex items-center gap-2 px-3.5 py-2 border border-lspgray-border rounded-xl text-xs font-semibold text-lspgray-text hover:bg-lspgray-bg transition-colors"
                >
                    <svg class="w-4 h-4 text-lspgray-soft" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                    </svg>
                    <span>Ekspor Data</span>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Asesor -->
<div id="modalTambahAsesor" class="fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl border border-lspgray-border max-w-md w-full p-6 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-lspgray-text">Tambah Asesor Baru</h3>
            <button type="button" onclick="document.getElementById('modalTambahAsesor').classList.add('hidden')" class="text-lspgray-muted hover:text-lspgray-text text-lg">&times;</button>
        </div>
        <form method="POST" action="{{ route('assessors.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Nama Asesor *</label>
                <input type="text" name="name" placeholder="Contoh: Dr. Rina Marlina, M.Pd." class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">No. Registrasi MET</label>
                <input type="text" name="no_registration" placeholder="MET.000.001234" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal">
            </div>
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Bidang Kompetensi</label>
                <input type="text" name="competency_field" placeholder="Contoh: Teknik Komputer & Jaringan" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal">
            </div>
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Saldo Tabungan Awal (Rp)</label>
                <input type="number" name="initial_saving" value="0" min="0" step="1000" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal">
            </div>
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Status *</label>
                <select name="is_active" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal" required>
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
            <div class="flex items-center justify-end gap-3 pt-3">
                <button type="button" onclick="document.getElementById('modalTambahAsesor').classList.add('hidden')" class="px-4 py-2 border border-lspgray-border rounded-xl text-xs font-medium text-lspgray-soft hover:bg-lspgray-bg">Batal</button>
                <button type="submit" class="px-4 py-2 bg-teal hover:bg-teal-dark text-white rounded-xl text-xs font-semibold shadow-xs">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Asesor -->
<div id="modalEditAsesor" class="fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl border border-lspgray-border max-w-md w-full p-6 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-lspgray-text">Edit Asesor</h3>
            <button type="button" onclick="document.getElementById('modalEditAsesor').classList.add('hidden')" class="text-lspgray-muted hover:text-lspgray-text text-lg">&times;</button>
        </div>
        <form id="formEditAsesor" method="POST" action="" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Nama Asesor *</label>
                <input type="text" id="edit_assessor_name" name="name" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">No. Registrasi MET</label>
                <input type="text" id="edit_assessor_reg" name="no_registration" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal">
            </div>
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Bidang Kompetensi</label>
                <input type="text" id="edit_assessor_field" name="competency_field" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal">
            </div>
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Status *</label>
                <select id="edit_assessor_status" name="is_active" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal" required>
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
            <div class="flex items-center justify-end gap-3 pt-3">
                <button type="button" onclick="document.getElementById('modalEditAsesor').classList.add('hidden')" class="px-4 py-2 border border-lspgray-border rounded-xl text-xs font-medium text-lspgray-soft hover:bg-lspgray-bg">Batal</button>
                <button type="submit" class="px-4 py-2 bg-teal hover:bg-teal-dark text-white rounded-xl text-xs font-semibold shadow-xs">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@stack('scripts')
<script>
    document.querySelectorAll('.js-edit-assessor').forEach(function(button) {
        button.addEventListener('click', function() {
            openEditAssessorModal(this.dataset);
        });
    });

    function openEditAssessorModal(data) {
        const form = document.getElementById('formEditAsesor');
        form.action = '/assessors/' + data.id;
        document.getElementById('edit_assessor_name').value = data.name || '';
        document.getElementById('edit_assessor_reg').value = data.registration || '';
        document.getElementById('edit_assessor_field').value = data.field || '';
        document.getElementById('edit_assessor_status').value = data.isActive === '1' ? '1' : '0';
        document.getElementById('modalEditAsesor').classList.remove('hidden');
    }
</script>
