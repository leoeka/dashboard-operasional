<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Renewal & Maintenance: aset website klien, persetujuan email reminder,
 * pipeline renewal, jadwal & log maintenance, uptime/SSL, notifikasi internal.
 *
 * Layanan berulang (domain, hosting, SSL, maintenance) tetap memakai tabel
 * billing_subscriptions milik Finance, supaya invoice dan reminder hanya punya
 * satu mesin. Di sini hanya ditambah tautan ke website dan nama provider.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_websites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('url');
            $table->string('domain');
            $table->string('contact_name')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 50)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('monitor_uptime')->default(true);
            $table->string('status', 20)->default('active'); // active|inactive

            $table->string('last_check_status', 20)->nullable(); // up|slow|down|error
            $table->timestamp('last_checked_at')->nullable();
            $table->unsignedInteger('last_response_ms')->nullable();
            $table->unsignedSmallInteger('last_http_code')->nullable();
            $table->string('last_check_error')->nullable();
            $table->unsignedSmallInteger('consecutive_failures')->default(0);

            $table->timestamp('ssl_expires_at')->nullable();
            $table->string('ssl_issuer')->nullable();
            $table->timestamp('ssl_checked_at')->nullable();
            $table->string('ssl_error')->nullable();

            $table->timestamps();
            $table->index(['status', 'monitor_uptime']);
            $table->index('domain');
        });

        Schema::table('billing_subscriptions', function (Blueprint $table) {
            $table->foreignId('client_website_id')->nullable()->after('project_id')->constrained()->nullOnDelete();
            $table->string('provider')->nullable()->after('name');
        });

        // Persetujuan admin sebelum email reminder/invoice terkirim ke klien.
        Schema::table('billing_reminder_logs', function (Blueprint $table) {
            $table->string('approval_status', 20)->nullable()->after('status'); // awaiting|approved|rejected
            $table->foreignId('approved_by')->nullable()->after('approval_status')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->string('email_subject')->nullable()->after('approved_at');
            $table->text('email_intro')->nullable()->after('email_subject');
            $table->string('rejection_reason')->nullable()->after('email_intro');
            $table->index('approval_status');
        });

        Schema::create('renewal_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('billing_subscription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->date('renewal_date');
            $table->string('status', 30)->default('perlu_dihubungi');
            $table->timestamp('status_changed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['billing_subscription_id', 'renewal_date']);
            $table->index(['status', 'renewal_date']);
        });

        Schema::create('renewal_case_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('renewal_case_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('note')->nullable();
            $table->string('attachment_path')->nullable();
            $table->boolean('automatic')->default(false);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('maintenance_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_website_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('title');
            $table->string('frequency', 20); // weekly|monthly|quarterly|yearly
            $table->date('next_due_on');
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['active', 'next_due_on']);
        });

        Schema::create('maintenance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_website_id')->constrained()->cascadeOnDelete();
            $table->foreignId('maintenance_task_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30);
            $table->string('title');
            $table->date('due_on')->nullable();
            $table->string('status', 20)->default('todo'); // todo|in_progress|done|skipped
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('description')->nullable();
            $table->text('result')->nullable();
            $table->string('attachment_path')->nullable();
            $table->timestamp('done_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['maintenance_task_id', 'due_on']); // satu tugas berulang = satu log per jatuh tempo
            $table->index(['status', 'due_on']);
        });

        Schema::create('maintenance_log_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maintenance_log_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->text('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('website_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_website_id')->constrained()->cascadeOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('resolved_at')->nullable();
            $table->string('reason');
            $table->unsignedSmallInteger('http_code')->nullable();
            $table->timestamps();
            $table->index(['client_website_id', 'resolved_at']);
        });

        Schema::create('ops_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('type', 40);
            $table->string('level', 10)->default('info'); // info|warning|danger
            $table->string('title');
            $table->text('message')->nullable();
            $table->string('url')->nullable();
            $table->string('dedupe_key')->unique(); // mencegah notifikasi ganda
            $table->timestamp('read_at')->nullable();
            $table->timestamp('emailed_at')->nullable();
            $table->timestamps();
            $table->index(['read_at', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ops_alerts');
        Schema::dropIfExists('website_incidents');
        Schema::dropIfExists('maintenance_log_events');
        Schema::dropIfExists('maintenance_logs');
        Schema::dropIfExists('maintenance_tasks');
        Schema::dropIfExists('renewal_case_events');
        Schema::dropIfExists('renewal_cases');

        Schema::table('billing_reminder_logs', function (Blueprint $table) {
            $table->dropIndex(['approval_status']);
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['approval_status', 'approved_at', 'email_subject', 'email_intro', 'rejection_reason']);
        });

        Schema::table('billing_subscriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('client_website_id');
            $table->dropColumn('provider');
        });

        Schema::dropIfExists('client_websites');
    }
};
