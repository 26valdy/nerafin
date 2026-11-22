<?php

namespace Database\Seeders;

use App\Models\Assessor;
use App\Models\AssessorSaving;
use App\Models\Category;
use App\Models\FundAllocation;
use App\Models\OpeningBalance;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Users
        |--------------------------------------------------------------------------
        */
        $bendahara = User::updateOrCreate(
            ['email' => 'bendahara@lsp-nusantara.id'],
            [
                'name' => 'Dewi Sartika',
                'password' => Hash::make('Bendahara123'),
                'role' => 'Bendahara',
            ]
        );

        // Also alias dewi@lsp-nusantara.id if needed
        User::updateOrCreate(
            ['email' => 'dewi@lsp-nusantara.id'],
            [
                'name' => 'Dewi Sartika',
                'password' => Hash::make('Bendahara123'),
                'role' => 'Bendahara',
            ]
        );

        $ketua = User::updateOrCreate(
            ['email' => 'ketua@lsp-nusantara.id'],
            [
                'name' => 'Ahmad Rizki',
                'password' => Hash::make('Ketua12345'),
                'role' => 'Ketua',
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Categories (matching UI/UX)
        |--------------------------------------------------------------------------
        */
        $categoriesData = [
            ['code' => 'KAT-001', 'type' => 'Penerimaan', 'name' => 'Biaya Sertifikasi', 'description' => 'Pendapatan dari pelaksanaan uji kompetensi', 'is_active' => true],
            ['code' => 'KAT-002', 'type' => 'Penerimaan', 'name' => 'Pelatihan Kompetensi', 'description' => 'Pendapatan pelatihan dan pembekalan peserta', 'is_active' => true],
            ['code' => 'KAT-003', 'type' => 'Pengeluaran', 'name' => 'Honor Asesor', 'description' => 'Pembayaran honor pelaksanaan asesmen', 'is_active' => true],
            ['code' => 'KAT-004', 'type' => 'Pengeluaran', 'name' => 'Operasional TUK', 'description' => 'Biaya kegiatan dan fasilitas tempat uji', 'is_active' => true],
            ['code' => 'KAT-005', 'type' => 'Pengeluaran', 'name' => 'Perlengkapan ATK', 'description' => 'Kebutuhan alat tulis dan administrasi', 'is_active' => true],
            ['code' => 'KAT-006', 'type' => 'Pengeluaran', 'name' => 'Perjalanan Dinas', 'description' => 'Transportasi dan akomodasi kegiatan', 'is_active' => false],
            ['code' => 'KAT-007', 'type' => 'Penerimaan', 'name' => 'Pendapatan Lainnya', 'description' => 'Penerimaan lain-lain', 'is_active' => true],
            ['code' => 'KAT-008', 'type' => 'Pengeluaran', 'name' => 'Pemeliharaan TUK', 'description' => 'Perawatan sarana tempat uji', 'is_active' => true],
        ];

        $categories = [];
        foreach ($categoriesData as $c) {
            $categories[$c['code']] = Category::updateOrCreate(
                ['code' => $c['code']],
                $c
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Assessors (matching UI/UX)
        |--------------------------------------------------------------------------
        */
        $assessorsData = [
            ['code' => 'ASR-001', 'name' => 'Dr. Rina Marlina, M.Pd.', 'no_registration' => 'MET.000.001234', 'competency_field' => 'Teknik Komputer & Jaringan', 'is_active' => true],
            ['code' => 'ASR-002', 'name' => 'Budi Santoso, S.Kom.', 'no_registration' => 'MET.000.001287', 'competency_field' => 'Rekayasa Perangkat Lunak', 'is_active' => true],
            ['code' => 'ASR-003', 'name' => 'Siti Rahmawati, M.M.', 'no_registration' => 'MET.000.001341', 'competency_field' => 'Administrasi Perkantoran', 'is_active' => true],
            ['code' => 'ASR-004', 'name' => 'Andi Pranata, S.E.', 'no_registration' => 'MET.000.001402', 'competency_field' => 'Akuntansi dan Keuangan', 'is_active' => true],
            ['code' => 'ASR-005', 'name' => 'Nur Aisyah, S.T.', 'no_registration' => 'MET.000.001455', 'competency_field' => 'Desain Grafis', 'is_active' => false],
        ];

        $assessors = [];
        foreach ($assessorsData as $a) {
            $assessors[$a['code']] = Assessor::updateOrCreate(
                ['code' => $a['code']],
                $a
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Assessor Savings (Year 2026)
        |--------------------------------------------------------------------------
        */
        $savingsData = [
            'ASR-001' => ['saved_amount' => 9500000, 'used_amount' => 2250000],
            'ASR-002' => ['saved_amount' => 7350000, 'used_amount' => 1500000],
            'ASR-003' => ['saved_amount' => 8100000, 'used_amount' => 2000000],
            'ASR-004' => ['saved_amount' => 5725000, 'used_amount' => 1000000],
            'ASR-005' => ['saved_amount' => 4650000, 'used_amount' => 750000],
        ];

        $savings = [];
        foreach ($savingsData as $code => $s) {
            $savings[$code] = AssessorSaving::updateOrCreate(
                ['assessor_id' => $assessors[$code]->id, 'year' => 2026],
                [
                    'saved_amount' => $s['saved_amount'],
                    'used_amount' => $s['used_amount'],
                ]
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Fund Allocations (Year 2026)
        |--------------------------------------------------------------------------
        */
        $allocationsData = [
            ['code' => 'AL-2026-001', 'year' => 2026, 'name' => 'Operasional LSP', 'description' => 'Kebutuhan rutin kantor dan operasional', 'budget_amount' => 120000000, 'is_active' => true],
            ['code' => 'AL-2026-002', 'year' => 2026, 'name' => 'Program Sertifikasi', 'description' => 'Pelaksanaan asesmen dan uji sertifikasi', 'budget_amount' => 200000000, 'is_active' => true],
            ['code' => 'AL-2026-003', 'year' => 2026, 'name' => 'Pengembangan SDM', 'description' => 'Pelatihan asesor dan tenaga penguji', 'budget_amount' => 80000000, 'is_active' => true],
            ['code' => 'AL-2026-004', 'year' => 2026, 'name' => 'Pemeliharaan TUK', 'description' => 'Perawatan sarana tempat uji kompetensi', 'budget_amount' => 65000000, 'is_active' => true],
        ];

        $allocations = [];
        foreach ($allocationsData as $al) {
            $allocations[$al['code']] = FundAllocation::updateOrCreate(
                ['code' => $al['code']],
                $al
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Opening Balance (Year 2026)
        |--------------------------------------------------------------------------
        */
        OpeningBalance::updateOrCreate(
            ['year' => 2026],
            [
                'date' => '2026-01-01',
                'amount' => 185000000,
                'description' => 'Saldo akhir tahun buku 2025 yang dibawa ke tahun 2026.',
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Transactions (Approved, Pending, Rejected)
        |--------------------------------------------------------------------------
        */
        $transactionsData = [
            // Approved September Transactions
            [
                'transaction_code' => 'TRX-260903-004',
                'transaction_date' => '2026-09-03',
                'type' => 'Penerimaan',
                'description' => 'Penerimaan biaya sertifikasi batch 09-A',
                'amount' => 22500000,
                'category_id' => $categories['KAT-001']->id,
                'fund_allocation_id' => $allocations['AL-2026-002']->id,
                'status' => 'approved',
                'created_by' => $bendahara->id,
                'approved_by' => $ketua->id,
                'approved_at' => '2026-09-03 14:00:00',
            ],
            [
                'transaction_code' => 'TRX-260908-006',
                'transaction_date' => '2026-09-08',
                'type' => 'Pengeluaran',
                'description' => 'Pembelian perlengkapan administrasi dan alat tulis kantor',
                'amount' => 3250000,
                'category_id' => $categories['KAT-005']->id,
                'fund_allocation_id' => $allocations['AL-2026-001']->id,
                'status' => 'approved',
                'created_by' => $bendahara->id,
                'approved_by' => $ketua->id,
                'approved_at' => '2026-09-08 16:30:00',
            ],
            [
                'transaction_code' => 'TRX-260912-009',
                'transaction_date' => '2026-09-12',
                'type' => 'Penerimaan',
                'description' => 'Penerimaan pelatihan kompetensi batch 3',
                'amount' => 18000000,
                'category_id' => $categories['KAT-002']->id,
                'fund_allocation_id' => $allocations['AL-2026-003']->id,
                'status' => 'approved',
                'created_by' => $bendahara->id,
                'approved_by' => $ketua->id,
                'approved_at' => '2026-09-12 11:15:00',
            ],
            [
                'transaction_code' => 'TRX-260916-012',
                'transaction_date' => '2026-09-16',
                'type' => 'Penerimaan',
                'description' => 'Penerimaan biaya sertifikasi batch 09-B',
                'amount' => 18000000,
                'category_id' => $categories['KAT-001']->id,
                'fund_allocation_id' => $allocations['AL-2026-002']->id,
                'status' => 'approved',
                'created_by' => $bendahara->id,
                'approved_by' => $ketua->id,
                'approved_at' => '2026-09-16 15:45:00',
            ],
            [
                'transaction_code' => 'TRX-260920-015',
                'transaction_date' => '2026-09-20',
                'type' => 'Penerimaan',
                'description' => 'Penerimaan pelatihan kompetensi pengawas',
                'amount' => 8750000,
                'category_id' => $categories['KAT-002']->id,
                'fund_allocation_id' => $allocations['AL-2026-003']->id,
                'status' => 'approved',
                'created_by' => $bendahara->id,
                'approved_by' => $ketua->id,
                'approved_at' => '2026-09-20 17:00:00',
            ],
            [
                'transaction_code' => 'TRX-260922-016',
                'transaction_date' => '2026-09-22',
                'type' => 'Pengeluaran',
                'description' => 'Biaya operasional TUK Mandiri pelaksanaan uji',
                'amount' => 2350000,
                'category_id' => $categories['KAT-004']->id,
                'fund_allocation_id' => $allocations['AL-2026-001']->id,
                'status' => 'approved',
                'created_by' => $bendahara->id,
                'approved_by' => $ketua->id,
                'approved_at' => '2026-09-22 13:20:00',
            ],
            [
                'transaction_code' => 'TRX-260924-018',
                'transaction_date' => '2026-09-24',
                'type' => 'Penerimaan',
                'description' => 'Biaya sertifikasi batch 09-C',
                'amount' => 12500000,
                'category_id' => $categories['KAT-001']->id,
                'fund_allocation_id' => $allocations['AL-2026-002']->id,
                'status' => 'approved',
                'created_by' => $bendahara->id,
                'approved_by' => $ketua->id,
                'approved_at' => '2026-09-24 16:10:00',
            ],

            // Rejected transaction
            [
                'transaction_code' => 'TRX-260919-014',
                'transaction_date' => '2026-09-19',
                'type' => 'Pengeluaran',
                'description' => 'Perlengkapan ATK non-standar',
                'amount' => 1125000,
                'category_id' => $categories['KAT-005']->id,
                'fund_allocation_id' => $allocations['AL-2026-001']->id,
                'status' => 'rejected',
                'rejection_note' => 'Nota pembelian belum lengkap dan format tidak sesuai SOP.',
                'created_by' => $bendahara->id,
                'approved_by' => $ketua->id,
                'approved_at' => '2026-09-19 14:15:00',
            ],

            // Pending transactions (matching Ketua's approval list)
            [
                'transaction_code' => 'TRX-260923-017',
                'transaction_date' => '2026-09-23',
                'type' => 'Pengeluaran',
                'description' => 'Pembayaran honor asesmen skema Junior Web Developer batch September.',
                'amount' => 4800000,
                'category_id' => $categories['KAT-003']->id,
                'fund_allocation_id' => $allocations['AL-2026-002']->id,
                'assessor_id' => $assessors['ASR-001']->id,
                'assessor_saving_id' => $savings['ASR-001']->id,
                'saving_used_amount' => 1250000,
                'proof_document' => 'bukti-honor-september.pdf',
                'status' => 'pending',
                'created_by' => $bendahara->id,
                'approved_by' => null,
                'approved_at' => null,
            ],
            [
                'transaction_code' => 'TRX-260918-013',
                'transaction_date' => '2026-09-18',
                'type' => 'Pengeluaran',
                'description' => 'Perjalanan Dinas verifikasi tempat uji kompetensi wilayah timur.',
                'amount' => 3600000,
                'category_id' => $categories['KAT-006']->id,
                'fund_allocation_id' => $allocations['AL-2026-001']->id,
                'proof_document' => 'surat-tugas-perdin.pdf',
                'status' => 'pending',
                'created_by' => $bendahara->id,
                'approved_by' => null,
                'approved_at' => null,
            ],
            [
                'transaction_code' => 'TRX-260917-012',
                'transaction_date' => '2026-09-17',
                'type' => 'Pengeluaran',
                'description' => 'Pemeliharaan TUK dan pengecekan jaringan server ujian.',
                'amount' => 1250000,
                'category_id' => $categories['KAT-008']->id,
                'fund_allocation_id' => $allocations['AL-2026-004']->id,
                'proof_document' => 'kwitansi-servis.pdf',
                'status' => 'pending',
                'created_by' => $bendahara->id,
                'approved_by' => null,
                'approved_at' => null,
            ],
        ];

        foreach ($transactionsData as $t) {
            Transaction::updateOrCreate(
                ['transaction_code' => $t['transaction_code']],
                $t
            );
        }
    }
}
