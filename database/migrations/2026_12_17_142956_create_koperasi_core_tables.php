<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah role & status aktif di tabel users bawaan Breeze
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'ketua', 'anggota'])->default('anggota')->after('email');
            $table->boolean('is_active')->default(true)->after('role');
        });

        // 2. Data Master Anggota Koperasi
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('member_code', 30)->unique();
            $table->string('nik', 16)->unique();
            $table->string('phone', 20)->nullable();
            $table->text('address')->nullable();
            $table->string('ktp_photo')->nullable();
            $table->date('join_date');
            $table->enum('status', ['active', 'inactive', 'resigned'])->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        // 3. Transaksi Simpanan (Pokok, Wajib, Sukarela)
        Schema::create('savings_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->restrictOnDelete();
            $table->enum('type', ['pokok', 'wajib', 'sukarela']);
            $table->enum('direction', ['in', 'out']);
            $table->decimal('amount', 15, 2);
            $table->decimal('balance_after', 15, 2);
            $table->date('transaction_date');
            $table->unsignedTinyInteger('period_month')->nullable();
            $table->unsignedSmallInteger('period_year')->nullable();
            $table->string('notes')->nullable();
            $table->boolean('is_void')->default(false);
            $table->string('void_reason')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['member_id', 'type', 'transaction_date']);
        });

        // 4. Data Induk Pinjaman
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->string('loan_code', 30)->unique();
            $table->foreignId('member_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->unsignedSmallInteger('tenor_months');
            $table->decimal('interest_rate', 5, 2); // Snapshot bunga % per bulan
            $table->enum('interest_type', ['flat', 'effective'])->default('flat');
            $table->decimal('monthly_principal', 15, 2);
            $table->decimal('monthly_interest', 15, 2);
            $table->decimal('total_payable', 15, 2);
            $table->enum('status', ['pending', 'approved', 'rejected', 'active', 'paid_off'])->default('pending');
            $table->string('purpose')->nullable();
            $table->date('applied_at');
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('rejection_reason')->nullable();
            $table->timestamps();

            $table->index(['member_id', 'status']);
        });

        // 5. Jadwal & Pembayaran Angsuran Pinjaman
        Schema::create('loan_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('installment_number');
            $table->date('due_date');
            $table->decimal('principal_amount', 15, 2);
            $table->decimal('interest_amount', 15, 2);
            $table->decimal('penalty_amount', 15, 2)->default(0);
            $table->decimal('total_paid', 15, 2)->default(0);
            $table->enum('status', ['unpaid', 'paid', 'overdue'])->default('unpaid');
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['loan_id', 'status', 'due_date']);
        });

        // 6. Buku Kas Operasional Koperasi
        Schema::create('cash_flows', function (Blueprint $table) {
            $table->id();
            $table->date('transaction_date');
            $table->enum('type', ['in', 'out']);
            $table->string('category', 50); // simpanan, pencairan_pinjaman, angsuran, operasional
            $table->decimal('amount', 15, 2);
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('description');
            $table->boolean('is_void')->default(false);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['transaction_date', 'type']);
        });

        // 7. Pengaturan Dinamis (Bunga, Denda, Simpanan Pokok/Wajib, SHU)
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->string('value');
            $table->string('label');
            $table->timestamps();
        });

        // 8. Audit Trail / Log Aktivitas
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 100);
            $table->text('description');
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('cash_flows');
        Schema::dropIfExists('loan_installments');
        Schema::dropIfExists('loans');
        Schema::dropIfExists('savings_transactions');
        Schema::dropIfExists('members');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'is_active']);
        });
    }
};
