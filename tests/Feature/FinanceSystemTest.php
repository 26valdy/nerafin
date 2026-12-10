<?php

namespace Tests\Feature;

use App\Models\Assessor;
use App\Models\AssessorSaving;
use App\Models\Category;
use App\Models\FundAllocation;
use App\Models\OpeningBalance;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinanceSystemTest extends TestCase
{
    use RefreshDatabase;

    protected User $bendahara;
    protected User $ketua;
    protected Category $categoryIncome;
    protected Category $categoryExpense;
    protected FundAllocation $allocation;
    protected Assessor $assessor;
    protected AssessorSaving $saving;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bendahara = User::create([
            'name' => 'Dewi Sartika',
            'email' => 'bendahara@lsp-nusantara.id',
            'password' => Hash::make('Bendahara123'),
            'role' => 'Bendahara',
        ]);

        $this->ketua = User::create([
            'name' => 'Ahmad Rizki',
            'email' => 'ketua@lsp-nusantara.id',
            'password' => Hash::make('Ketua12345'),
            'role' => 'Ketua',
        ]);

        $this->categoryIncome = Category::create([
            'code' => 'KAT-001',
            'type' => 'Penerimaan',
            'name' => 'Biaya Sertifikasi',
            'is_active' => true,
        ]);

        $this->categoryExpense = Category::create([
            'code' => 'KAT-003',
            'type' => 'Pengeluaran',
            'name' => 'Honor Asesor',
            'is_active' => true,
        ]);

        $this->allocation = FundAllocation::create([
            'code' => 'AL-2026-001',
            'year' => 2026,
            'name' => 'Program Sertifikasi',
            'budget_amount' => 100000000,
            'is_active' => true,
        ]);

        $this->assessor = Assessor::create([
            'code' => 'ASR-001',
            'name' => 'Dr. Rina Marlina, M.Pd.',
            'no_registration' => 'MET.000.001234',
            'competency_field' => 'Teknik Komputer & Jaringan',
            'is_active' => true,
        ]);

        $this->saving = AssessorSaving::create([
            'assessor_id' => $this->assessor->id,
            'year' => 2026,
            'saved_amount' => 5000000,
            'used_amount' => 1000000,
        ]);

        OpeningBalance::create([
            'year' => 2026,
            'date' => '2026-01-01',
            'amount' => 100000000,
            'description' => 'Saldo awal 2026',
        ]);
    }

    public function test_login_as_bendahara_redirects_to_bendahara_dashboard(): void
    {
        $response = $this->post('/login', [
            'email' => 'bendahara@lsp-nusantara.id',
            'password' => 'Bendahara123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->bendahara);
    }

    public function test_login_as_ketua_redirects_to_ketua_dashboard(): void
    {
        $response = $this->post('/login', [
            'email' => 'ketua@lsp-nusantara.id',
            'password' => 'Ketua12345',
        ]);

        $response->assertRedirect(route('ketua.dashboard'));
        $this->assertAuthenticatedAs($this->ketua);
    }

    public function test_ketua_cannot_access_bendahara_routes(): void
    {
        $response = $this->actingAs($this->ketua)->get('/categories');
        $response->assertStatus(403);
    }

    public function test_bendahara_can_create_category(): void
    {
        $response = $this->actingAs($this->bendahara)->post('/categories', [
            'type' => 'Penerimaan',
            'name' => 'Pendapatan Seminar',
            'is_active' => 1,
        ]);

        $response->assertRedirect(route('categories.index'));
        $this->assertDatabaseHas('categories', ['name' => 'Pendapatan Seminar']);
    }

    public function test_assessor_saving_page_defaults_to_current_year(): void
    {
        $response = $this->actingAs($this->bendahara)->get('/assessor-savings');

        $response->assertOk()
            ->assertViewHas('year', now()->year);
    }

    public function test_initial_assessor_saving_uses_current_year(): void
    {
        $response = $this->actingAs($this->bendahara)->post('/assessors', [
            'name' => 'Asesor Tahun Berjalan',
            'is_active' => 1,
            'initial_saving' => 1000000,
        ]);

        $response->assertRedirect(route('assessors.index'));
        $this->assertDatabaseHas('assessor_savings', [
            'year' => now()->year,
            'saved_amount' => 1000000,
        ]);
    }

    public function test_transaction_fails_if_category_type_mismatches(): void
    {
        $response = $this->actingAs($this->bendahara)->post('/transactions', [
            'transaction_date' => '2026-09-25',
            'type' => 'Pengeluaran',
            'category_id' => $this->categoryIncome->id, // Income category used for expense!
            'description' => 'Salah jenis kategori',
            'amount' => 1000000,
        ]);

        $response->assertSessionHasErrors('category_id');
    }

    public function test_transaction_fails_for_inactive_fund_allocation(): void
    {
        $this->allocation->update(['is_active' => false]);

        $response = $this->actingAs($this->bendahara)->post('/transactions', [
            'transaction_date' => '2026-09-25',
            'type' => 'Pengeluaran',
            'category_id' => $this->categoryExpense->id,
            'fund_allocation_id' => $this->allocation->id,
            'description' => 'Transaksi memakai pos dana nonaktif',
            'amount' => 1000000,
        ]);

        $response->assertSessionHasErrors('fund_allocation_id');
    }

    public function test_transaction_fails_when_fund_allocation_year_does_not_match(): void
    {
        $previousAllocation = FundAllocation::create([
            'code' => 'AL-2025-001',
            'year' => 2025,
            'name' => 'Alokasi tahun sebelumnya',
            'budget_amount' => 50000000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->bendahara)->post('/transactions', [
            'transaction_date' => '2026-09-25',
            'type' => 'Pengeluaran',
            'category_id' => $this->categoryExpense->id,
            'fund_allocation_id' => $previousAllocation->id,
            'description' => 'Pos dana lintas tahun',
            'amount' => 1000000,
        ]);

        $response->assertSessionHasErrors('fund_allocation_id');
    }

    public function test_transaction_fails_for_inactive_assessor(): void
    {
        $this->assessor->update(['is_active' => false]);

        $response = $this->actingAs($this->bendahara)->post('/transactions', [
            'transaction_date' => '2026-09-25',
            'type' => 'Pengeluaran',
            'category_id' => $this->categoryExpense->id,
            'assessor_id' => $this->assessor->id,
            'description' => 'Transaksi memakai asesor nonaktif',
            'amount' => 1000000,
        ]);

        $response->assertSessionHasErrors('assessor_id');
    }

    public function test_transaction_fails_if_assessor_saving_usage_exceeds_balance(): void
    {
        // Available balance is 5,000,000 - 1,000,000 = 4,000,000
        $response = $this->actingAs($this->bendahara)->post('/transactions', [
            'transaction_date' => '2026-09-25',
            'type' => 'Pengeluaran',
            'category_id' => $this->categoryExpense->id,
            'description' => 'Honor asesor melebihi tabungan',
            'amount' => 6000000,
            'assessor_id' => $this->assessor->id,
            'saving_used_amount' => 5000000, // Exceeds 4,000,000!
        ]);

        $response->assertSessionHasErrors('saving_used_amount');
    }

    public function test_transaction_fails_if_assessor_saving_usage_exceeds_transaction_amount(): void
    {
        $response = $this->actingAs($this->bendahara)->post('/transactions', [
            'transaction_date' => '2026-09-25',
            'type' => 'Pengeluaran',
            'category_id' => $this->categoryExpense->id,
            'description' => 'Penggunaan tabungan melebihi nilai transaksi',
            'amount' => 300000,
            'assessor_id' => $this->assessor->id,
            'saving_used_amount' => 500000,
        ]);

        $response->assertSessionHasErrors('saving_used_amount');
    }

    public function test_assessor_saving_cannot_be_used_for_income_transaction(): void
    {
        $response = $this->actingAs($this->bendahara)->post('/transactions', [
            'transaction_date' => '2026-09-25',
            'type' => 'Penerimaan',
            'category_id' => $this->categoryIncome->id,
            'description' => 'Penerimaan dengan penggunaan tabungan',
            'amount' => 1000000,
            'assessor_id' => $this->assessor->id,
            'saving_used_amount' => 500000,
        ]);

        $response->assertSessionHasErrors('saving_used_amount');
    }

    public function test_category_type_cannot_change_after_transaction_exists(): void
    {
        Transaction::create([
            'transaction_code' => 'TRX-CATEGORY-TYPE-001',
            'transaction_date' => '2026-09-25',
            'type' => 'Pengeluaran',
            'description' => 'Transaksi kategori lama',
            'amount' => 500000,
            'category_id' => $this->categoryExpense->id,
            'status' => 'pending',
            'created_by' => $this->bendahara->id,
        ]);

        $response = $this->actingAs($this->bendahara)->put(
            "/categories/{$this->categoryExpense->id}",
            [
                'code' => $this->categoryExpense->code,
                'type' => 'Penerimaan',
                'name' => $this->categoryExpense->name,
                'description' => null,
                'is_active' => 1,
            ]
        );

        $response->assertSessionHasErrors('type');
        $this->assertEquals('Pengeluaran', $this->categoryExpense->fresh()->type);
    }

    public function test_bendahara_can_submit_valid_transaction_as_pending(): void
    {
        $response = $this->actingAs($this->bendahara)->post('/transactions', [
            'transaction_date' => '2026-09-25',
            'type' => 'Pengeluaran',
            'category_id' => $this->categoryExpense->id,
            'fund_allocation_id' => $this->allocation->id,
            'description' => 'Pembayaran honor valid',
            'amount' => 2000000,
            'assessor_id' => $this->assessor->id,
            'saving_used_amount' => 500000,
        ]);

        $response->assertRedirect(route('transactions.index'));
        $this->assertDatabaseHas('transactions', [
            'description' => 'Pembayaran honor valid',
            'status' => 'pending',
            'saving_used_amount' => 500000,
        ]);
    }

    public function test_transaction_uses_assessor_saving_for_transaction_year(): void
    {
        $savingForPreviousYear = AssessorSaving::create([
            'assessor_id' => $this->assessor->id,
            'year' => 2025,
            'saved_amount' => 1000000,
            'used_amount' => 0,
        ]);

        $response = $this->actingAs($this->bendahara)->post('/transactions', [
            'transaction_date' => '2025-09-25',
            'type' => 'Pengeluaran',
            'category_id' => $this->categoryExpense->id,
            'description' => 'Penggunaan tabungan tahun sebelumnya',
            'amount' => 1000000,
            'assessor_id' => $this->assessor->id,
            'saving_used_amount' => 500000,
        ]);

        $response->assertRedirect(route('transactions.index'));
        $this->assertDatabaseHas('transactions', [
            'description' => 'Penggunaan tabungan tahun sebelumnya',
            'assessor_saving_id' => $savingForPreviousYear->id,
            'status' => 'pending',
        ]);
    }

    public function test_ketua_can_approve_transaction_and_updates_saving(): void
    {
        $transaction = Transaction::create([
            'transaction_code' => 'TRX-260925-001',
            'transaction_date' => '2026-09-25',
            'type' => 'Pengeluaran',
            'description' => 'Uji kompetensi asesor',
            'amount' => 1500000,
            'category_id' => $this->categoryExpense->id,
            'assessor_id' => $this->assessor->id,
            'assessor_saving_id' => $this->saving->id,
            'saving_used_amount' => 500000,
            'status' => 'pending',
            'created_by' => $this->bendahara->id,
        ]);

        $initialUsed = $this->saving->fresh()->used_amount;

        $response = $this->actingAs($this->ketua)->post("/approvals/{$transaction->id}/approve");

        $response->assertRedirect(route('approvals.index'));
        $this->assertEquals('approved', $transaction->fresh()->status);
        $this->assertEquals($this->ketua->id, $transaction->fresh()->approved_by);
        $this->assertEquals($initialUsed + 500000, $this->saving->fresh()->used_amount);
    }

    public function test_approval_is_rejected_if_assessor_saving_balance_has_changed(): void
    {
        $transaction = Transaction::create([
            'transaction_code' => 'TRX-260925-003',
            'transaction_date' => '2026-09-25',
            'type' => 'Pengeluaran',
            'description' => 'Penggunaan tabungan melebihi saldo terbaru',
            'amount' => 1500000,
            'category_id' => $this->categoryExpense->id,
            'assessor_id' => $this->assessor->id,
            'assessor_saving_id' => $this->saving->id,
            'saving_used_amount' => 1000000,
            'status' => 'pending',
            'created_by' => $this->bendahara->id,
        ]);
        $this->saving->update(['used_amount' => 4500000]);

        $response = $this->actingAs($this->ketua)
            ->post("/approvals/{$transaction->id}/approve");

        $response->assertSessionHasErrors('transaction');
        $this->assertEquals('pending', $transaction->fresh()->status);
        $this->assertEquals(4500000, (float) $this->saving->fresh()->used_amount);
    }

    public function test_authorized_users_can_download_transaction_proof(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('proofs/nota-uji.pdf', 'nota');

        $transaction = Transaction::create([
            'transaction_code' => 'TRX-PROOF-001',
            'transaction_date' => '2026-09-25',
            'type' => 'Pengeluaran',
            'description' => 'Transaksi dengan bukti',
            'amount' => 750000,
            'category_id' => $this->categoryExpense->id,
            'proof_document' => 'proofs/nota-uji.pdf',
            'status' => 'pending',
            'created_by' => $this->bendahara->id,
        ]);

        $response = $this->actingAs($this->ketua)
            ->get("/transactions/{$transaction->id}/proof");

        $response->assertOk();
    }

    public function test_transaction_proof_upload_is_stored_on_private_disk(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $response = $this->actingAs($this->bendahara)->post('/transactions', [
            'transaction_date' => '2026-09-25',
            'type' => 'Pengeluaran',
            'category_id' => $this->categoryExpense->id,
            'description' => 'Transaksi dengan bukti privat',
            'amount' => 750000,
            'proof_file' => UploadedFile::fake()->createWithContent('nota.pdf', '%PDF-1.4 test document'),
        ]);

        $response->assertRedirect(route('transactions.index'));
        $transaction = Transaction::where('description', 'Transaksi dengan bukti privat')->firstOrFail();
        $this->assertStringStartsWith('proofs/', $transaction->proof_document);
        Storage::disk('local')->assertExists($transaction->proof_document);
        Storage::disk('public')->assertMissing($transaction->proof_document);
    }

    public function test_proof_download_rejects_paths_outside_private_proof_directory(): void
    {
        $transaction = Transaction::create([
            'transaction_code' => 'TRX-PROOF-PATH-001',
            'transaction_date' => '2026-09-25',
            'type' => 'Pengeluaran',
            'description' => 'Transaksi dengan path bukti tidak valid',
            'amount' => 750000,
            'category_id' => $this->categoryExpense->id,
            'proof_document' => '../.env',
            'status' => 'pending',
            'created_by' => $this->bendahara->id,
        ]);

        $this->actingAs($this->ketua)
            ->get("/transactions/{$transaction->id}/proof")
            ->assertNotFound();
    }

    public function test_ketua_can_open_pending_approval_detail_page(): void
    {
        $transaction = Transaction::create([
            'transaction_code' => 'TRX-APPROVAL-SHOW-001',
            'transaction_date' => '2026-09-25',
            'type' => 'Pengeluaran',
            'description' => 'Transaksi untuk halaman detail',
            'amount' => 750000,
            'category_id' => $this->categoryExpense->id,
            'status' => 'pending',
            'created_by' => $this->bendahara->id,
        ]);

        $response = $this->actingAs($this->ketua)
            ->get("/approvals/{$transaction->id}");

        $response->assertOk()
            ->assertViewIs('approvals.show')
            ->assertSee('TRX-APPROVAL-SHOW-001');
    }

    public function test_ketua_can_reject_transaction(): void
    {
        $transaction = Transaction::create([
            'transaction_code' => 'TRX-260925-002',
            'transaction_date' => '2026-09-25',
            'type' => 'Pengeluaran',
            'description' => 'Nota tidak sah',
            'amount' => 750000,
            'category_id' => $this->categoryExpense->id,
            'status' => 'pending',
            'created_by' => $this->bendahara->id,
        ]);

        $response = $this->actingAs($this->ketua)->post("/approvals/{$transaction->id}/reject", [
            'rejection_note' => 'Nota pembelian belum dilampirkan.',
        ]);

        $response->assertRedirect(route('approvals.index'));
        $this->assertEquals('rejected', $transaction->fresh()->status);
        $this->assertEquals('Nota pembelian belum dilampirkan.', $transaction->fresh()->rejection_note);
    }

    public function test_dashboard_balance_uses_current_year_transactions_only(): void
    {
        $year = now()->year;
        OpeningBalance::updateOrCreate(
            ['year' => $year],
            [
                'date' => now()->startOfYear()->toDateString(),
                'amount' => 100000000,
                'description' => 'Saldo awal tahun berjalan',
            ]
        );

        Transaction::create([
            'transaction_code' => 'TRX-OLD-YEAR-001',
            'transaction_date' => now()->subYear()->toDateString(),
            'type' => 'Penerimaan',
            'description' => 'Transaksi tahun sebelumnya',
            'amount' => 1000000,
            'category_id' => $this->categoryIncome->id,
            'status' => 'approved',
            'created_by' => $this->bendahara->id,
        ]);

        Transaction::create([
            'transaction_code' => 'TRX-CURRENT-YEAR-001',
            'transaction_date' => now()->startOfYear()->toDateString(),
            'type' => 'Penerimaan',
            'description' => 'Transaksi tahun berjalan',
            'amount' => 2000000,
            'category_id' => $this->categoryIncome->id,
            'status' => 'approved',
            'created_by' => $this->bendahara->id,
        ]);

        $response = $this->actingAs($this->bendahara)->get('/dashboard');

        $response->assertOk()
            ->assertViewHas('currentBalance', 102000000.0);
    }

    public function test_approval_monthly_count_uses_approval_date(): void
    {
        Transaction::create([
            'transaction_code' => 'TRX-APPROVAL-DATE-001',
            'transaction_date' => now()->toDateString(),
            'type' => 'Pengeluaran',
            'description' => 'Transaksi disetujui pada bulan sebelumnya',
            'amount' => 1000000,
            'category_id' => $this->categoryExpense->id,
            'status' => 'approved',
            'created_by' => $this->bendahara->id,
            'approved_by' => $this->ketua->id,
            'approved_at' => now()->startOfMonth()->subSecond(),
        ]);

        $response = $this->actingAs($this->ketua)->get('/approvals');

        $response->assertOk()
            ->assertViewHas('approvedThisMonthCount', 0);
    }

    public function test_financial_report_ending_balance_includes_transactions_before_selected_period(): void
    {
        Transaction::create([
            'transaction_code' => 'TRX-260115-001',
            'transaction_date' => '2026-01-15',
            'type' => 'Penerimaan',
            'description' => 'Penerimaan sebelum periode laporan',
            'amount' => 2000000,
            'category_id' => $this->categoryIncome->id,
            'status' => 'approved',
            'created_by' => $this->bendahara->id,
        ]);

        Transaction::create([
            'transaction_code' => 'TRX-260910-001',
            'transaction_date' => '2026-09-10',
            'type' => 'Pengeluaran',
            'description' => 'Pengeluaran dalam periode laporan',
            'amount' => 1000000,
            'category_id' => $this->categoryExpense->id,
            'status' => 'approved',
            'created_by' => $this->bendahara->id,
        ]);

        $response = $this->actingAs($this->bendahara)->get(
            '/financial-reports?start_date=2026-09-01&end_date=2026-09-30'
        );

        $response->assertOk()
            ->assertViewHas('endingBalance', 101000000.0);
    }

    public function test_financial_report_does_not_show_global_balance_for_single_allocation(): void
    {
        $response = $this->actingAs($this->bendahara)->get(
            '/financial-reports?start_date=2026-01-01&end_date=2026-09-30&pos_dana=' . $this->allocation->id
        );

        $response->assertOk()
            ->assertViewHas('endingBalance', null);
    }

    public function test_exports_return_successful_excel_and_pdf_streams(): void
    {
        $xlsxContentType = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        // 1. Assessors export (.xlsx)
        $response = $this->actingAs($this->bendahara)->get('/assessors-export');
        $response->assertStatus(200);
        $response->assertHeader('content-type', $xlsxContentType);
        $this->assertStringStartsWith('PK', $response->streamedContent());

        // 2. Assessor savings export (.xlsx)
        $response = $this->actingAs($this->bendahara)->get('/assessor-savings-export?year=2026');
        $response->assertStatus(200);
        $response->assertHeader('content-type', $xlsxContentType);
        $this->assertStringStartsWith('PK', $response->streamedContent());

        // 3. Transactions export (.xlsx)
        $response = $this->actingAs($this->bendahara)->get('/transactions-export');
        $response->assertStatus(200);
        $response->assertHeader('content-type', $xlsxContentType);
        $this->assertStringStartsWith('PK', $response->streamedContent());

        // 4. Cash book export (.xlsx)
        $response = $this->actingAs($this->bendahara)->get('/cash-book/export?year=2026&month=9');
        $response->assertStatus(200);
        $response->assertHeader('content-type', $xlsxContentType);
        $this->assertStringStartsWith('PK', $response->streamedContent());

        // 5. Financial report export excel (.xlsx)
        $response = $this->actingAs($this->bendahara)->get('/financial-reports/export-excel');
        $response->assertStatus(200);
        $response->assertHeader('content-type', $xlsxContentType);
        $this->assertStringStartsWith('PK', $response->streamedContent());

        // 6. Financial report export pdf (.pdf)
        $response = $this->actingAs($this->bendahara)->get('/financial-reports/export-pdf');
        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_status_change_is_logged_by_database_trigger(): void
    {
        $transaction = Transaction::create([
            'transaction_date' => '2026-09-25',
            'type' => 'Pengeluaran',
            'description' => 'Uji trigger status',
            'amount' => 1000,
            'category_id' => $this->categoryExpense->id,
            'created_by' => $this->bendahara->id,
            'status' => 'pending',
        ]);

        // Update langsung ke database agar test memastikan trigger DB yang bekerja.
        Transaction::whereKey($transaction->id)->update([
            'status' => 'approved',
        ]);

        $this->assertDatabaseHas('transaction_status_logs', [
            'transaction_id' => $transaction->id,
            'transaction_code' => $transaction->transaction_code,
            'old_status' => 'pending',
            'new_status' => 'approved',
        ]);
    }
}
