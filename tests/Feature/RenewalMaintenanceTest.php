<?php

use App\Jobs\SendFinanceReminderEmail;
use App\Mail\OpsDigestMail;
use App\Mail\RenewalConfirmationMail;
use App\Models\Client;
use App\Models\ClientWebsite;
use App\Models\FinanceReminderLog;
use App\Models\FinanceSubscription;
use App\Models\Invoice;
use App\Models\MaintenanceLog;
use App\Models\MaintenanceTask;
use App\Models\OpsAlert;
use App\Models\RenewalCase;
use App\Models\User;
use App\Models\WebsiteIncident;
use App\Services\Article\PublicUrlGuard;
use App\Services\Finance\FinanceRenewalService;
use App\Services\Finance\ReminderPolicy;
use App\Services\Finance\ReminderTimeline;
use App\Services\Renewal\MaintenanceScheduler;
use App\Services\Renewal\RenewalTracker;
use App\Services\Renewal\SslInspector;
use App\Services\Renewal\UptimeMonitor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    config(['renewal.client_email_mode' => 'approval', 'renewal.notify_email' => null]);
    app()->instance(PublicUrlGuard::class, new class extends PublicUrlGuard {
        public function isSafe(string $url): bool
        {
            return true;
        }
    });
});

afterEach(fn () => Carbon::setTestNow());

function renClient(array $overrides = []): Client
{
    return Client::create(array_merge(['company_name' => 'Villa Sunset', 'contact_name' => 'Made', 'email' => 'made@villa.test'], $overrides));
}

function renWebsite(Client $client, array $overrides = []): ClientWebsite
{
    return ClientWebsite::create(array_merge(['client_id' => $client->id, 'name' => 'villasunset.com', 'url' => 'https://villasunset.com', 'domain' => 'villasunset.com'], $overrides));
}

function renSubscription(Client $client, array $overrides = []): FinanceSubscription
{
    return FinanceSubscription::create(array_merge([
        'client_id' => $client->id,
        'name' => 'Domain villasunset.com',
        'service_type' => 'domain',
        'billing_cycle' => FinanceSubscription::CYCLE_YEARLY,
        'amount' => 350000,
        'start_date' => '2025-12-01',
        'next_renewal_date' => '2026-12-01',
    ], $overrides));
}

/** Jalankan mesin renewal Finance pada H-30 dari 2026-12-01. */
function renRunAtH30(): FinanceReminderLog
{
    Carbon::setTestNow(Carbon::parse('2026-11-01 09:00:00', config('finance.timezone'))->utc());
    app(FinanceRenewalService::class)->processDue();

    return FinanceReminderLog::sole();
}

// ------------------------------------------------------------------ jadwal ---

it('uses H-30/H-14/H-7/H-3 for domain, hosting and SSL, and H-7/H-3/H-1 for monthly services', function () {
    $policy = app(ReminderPolicy::class);

    expect($policy->thresholdsForType('domain'))->toBe([30, 14, 7, 3])
        ->and($policy->thresholdsForType('hosting'))->toBe([30, 14, 7, 3])
        ->and($policy->thresholdsForType('ssl'))->toBe([30, 14, 7, 3])
        ->and($policy->thresholdsForType('seo'))->toBe([7, 3, 1])
        ->and($policy->thresholdsForType('maintenance'))->toBe([7, 3, 1]);

    config(['renewal.reminder_days.maintenance' => [14, 7]]);
    expect($policy->thresholdsForType('maintenance'))->toBe([14, 7]);
});

// ------------------------------------------------------- persetujuan admin ---

it('issues the invoice on schedule but holds the client email until an admin approves it', function () {
    Queue::fake();
    renSubscription(renClient());

    $log = renRunAtH30();

    expect(Invoice::where('purpose', 'renewal')->count())->toBe(1)
        ->and($log->status)->toBe(FinanceReminderLog::PENDING)
        ->and($log->approval_status)->toBe(FinanceReminderLog::AWAITING_APPROVAL)
        ->and(OpsAlert::where('dedupe_key', 'approval:' . $log->id)->exists())->toBeTrue();
    Queue::assertNotPushed(SendFinanceReminderEmail::class);

    $timeline = app(ReminderTimeline::class)->for($log->invoice->fresh());
    expect(collect($timeline)->firstWhere('threshold', 30)['state_label'])->toBe('Menunggu persetujuan admin');

    // Proses ulang di hari yang sama tidak membuat antrean ganda.
    app(FinanceRenewalService::class)->processDue();
    expect(FinanceReminderLog::count())->toBe(1)->and(OpsAlert::where('type', 'approval')->count())->toBe(1);
});

it('sends straight away when the mode is set back to auto', function () {
    Queue::fake();
    config(['renewal.client_email_mode' => 'auto']);
    renSubscription(renClient());

    renRunAtH30();

    Queue::assertPushed(SendFinanceReminderEmail::class);
});

it('lets the admin check, edit and approve the email, then queues it and moves the pipeline', function () {
    Queue::fake();
    $user = User::factory()->create(['name' => 'Ayu']);
    renSubscription(renClient());
    $log = renRunAtH30();
    Carbon::setTestNow();

    $this->actingAs($user)->get(route('renewal.approvals.index'))->assertOk()->assertSee('Villa Sunset');
    $this->get(route('renewal.approvals.show', $log))->assertOk()->assertSee('Setujui & kirim ke klien', false)->assertSee('Rincian invoice');

    // Simpan rincian invoice dulu (belum kirim), nomor invoice tidak berubah.
    $number = $log->invoice->invoice_number;
    $this->post(route('renewal.approvals.invoice', $log), ['unit_price' => 400000, 'discount' => 50000, 'tax' => 0])->assertSessionHas('success');
    expect((float) $log->invoice->fresh()->amount)->toBe(350000.0)
        ->and($log->invoice->fresh()->invoice_number)->toBe($number);
    Queue::assertNotPushed(SendFinanceReminderEmail::class);

    // Tanpa centang konfirmasi alamat, ditolak.
    $this->post(route('renewal.approvals.approve', $log), ['recipient' => 'finance@villa.test'])->assertSessionHasErrors('confirm_recipient');

    $this->post(route('renewal.approvals.approve', $log), [
        'recipient' => 'finance@villa.test',
        'confirm_recipient' => '1',
        'subject' => 'Perpanjangan domain villasunset.com',
        'intro' => 'Halo Pak Made, domain Anda akan diperpanjang.',
        'unit_price' => 400000, 'discount' => 50000, 'tax' => 0,
    ])->assertRedirect(route('renewal.approvals.index'));

    $log->refresh();
    expect($log->approval_status)->toBe(FinanceReminderLog::APPROVED)
        ->and($log->approved_by)->toBe($user->id)
        ->and($log->recipient)->toBe('finance@villa.test')
        ->and($log->email_subject)->toBe('Perpanjangan domain villasunset.com')
        ->and(RenewalCase::sole()->status)->toBe('penawaran_dikirim');
    Queue::assertPushed(SendFinanceReminderEmail::class, fn ($job) => $job->reminderLogId === $log->id);

    $mail = new \App\Mail\FinanceRenewalReminderMail($log->invoice, $log);
    expect($mail->subjectLine())->toBe('Perpanjangan domain villasunset.com')
        ->and($mail->introText())->toBe('Halo Pak Made, domain Anda akan diperpanjang.');
});

it('records a rejected email and never re-queues it for approval', function () {
    Queue::fake();
    $user = User::factory()->create();
    renSubscription(renClient());
    $log = renRunAtH30();

    $this->actingAs($user)->post(route('renewal.approvals.reject', $log), ['reason' => 'Klien sudah konfirmasi via WA'])->assertRedirect();
    app(FinanceRenewalService::class)->processDue();

    $log->refresh();
    expect($log->approval_status)->toBe(FinanceReminderLog::REJECTED)
        ->and($log->rejection_reason)->toBe('Klien sudah konfirmasi via WA');
    Queue::assertNotPushed(SendFinanceReminderEmail::class);

    $this->get(route('pages.finance', ['tab' => 'reminders']))->assertOk()->assertSee('Dibatalkan admin');
});

it('shows the approval state in the finance reminder history', function () {
    Queue::fake();
    renSubscription(renClient());
    $log = renRunAtH30();
    Carbon::setTestNow();

    $this->actingAs(User::factory()->create())
        ->get(route('pages.finance', ['tab' => 'reminders']))
        ->assertOk()
        ->assertSee('Menunggu persetujuan')
        ->assertSee(route('renewal.approvals.show', $log));
});

// ---------------------------------------------- reminder internal & pipeline ---

it('raises one internal reminder per threshold day and builds the renewal pipeline', function () {
    $sub = renSubscription(renClient(), ['next_renewal_date' => '2026-12-15']);
    Carbon::setTestNow(Carbon::parse('2026-12-01 08:00:00', config('finance.timezone'))->utc());

    $this->artisan('renewal:daily --no-ssl')->assertSuccessful();
    $this->artisan('renewal:daily --no-ssl')->assertSuccessful();

    expect(OpsAlert::where('type', 'renewal')->count())->toBe(1)
        ->and(OpsAlert::where('type', 'renewal')->sole()->title)->toContain('H-14')
        ->and(RenewalCase::count())->toBe(1)
        ->and(RenewalCase::sole()->status)->toBe('perlu_dihubungi')
        ->and(RenewalCase::sole()->events()->count())->toBe(1);

    // Invoice yang ditandai lunas di Finance menggeser pipeline otomatis.
    $invoice = Invoice::create(['client_id' => $sub->client_id, 'billing_subscription_id' => $sub->id, 'invoice_number' => 'INV-R-1',
        'purpose' => 'renewal', 'amount' => 350000, 'due_date' => '2026-12-15', 'billing_period_start' => '2026-12-15', 'status' => 'paid', 'paid_at' => '2026-12-01']);
    app(RenewalTracker::class)->syncCases();

    expect(RenewalCase::sole()->invoice_id)->toBe($invoice->id)->and(RenewalCase::sole()->status)->toBe('lunas');
});

it('emails the internal digest to the team when an address is configured', function () {
    Mail::fake();
    config(['renewal.notify_email' => 'ops@exito.test, salah-format']);
    renSubscription(renClient(), ['next_renewal_date' => '2026-12-04']);
    Carbon::setTestNow(Carbon::parse('2026-12-01 08:00:00', config('finance.timezone'))->utc());

    $this->artisan('renewal:daily --no-ssl')->assertSuccessful();

    Mail::assertSent(OpsDigestMail::class, fn ($m) => $m->hasTo('ops@exito.test') && $m->alerts->count() === 1);
    expect(OpsAlert::sole()->emailed_at)->not->toBeNull()->and(OpsAlert::sole()->level)->toBe('danger');
});

it('updates a renewal case with a note, proof and a reviewed confirmation email', function () {
    Mail::fake();
    Storage::fake('local');
    $user = User::factory()->create();
    $sub = renSubscription(renClient(), ['next_renewal_date' => now()->addDays(10)->toDateString()]);
    app(RenewalTracker::class)->syncCases();
    $case = RenewalCase::sole();

    $this->actingAs($user)->get(route('renewal.cases.index'))->assertOk()->assertSee('Villa Sunset');
    $this->get(route('renewal.cases.show', $case))->assertOk();

    $this->put(route('renewal.cases.update', $case), [
        'status' => 'diperpanjang',
        'note' => 'Transfer BCA diterima',
        'attachment' => UploadedFile::fake()->create('bukti.pdf', 50, 'application/pdf'),
        'send_confirmation' => '1',
        'confirmation_recipient' => 'made@villa.test',
        'confirmation_subject' => 'Konfirmasi perpanjangan',
        'confirmation_body' => "Terima kasih.\n\nDomain sudah diperpanjang.",
    ])->assertSessionHas('success');

    $event = $case->events()->first();
    expect($case->fresh()->status)->toBe('diperpanjang')
        ->and($event->note)->toContain('Transfer BCA diterima')->toContain('made@villa.test')
        ->and($event->user_id)->toBe($user->id);
    Storage::disk('local')->assertExists($event->attachment_path);
    Mail::assertSent(RenewalConfirmationMail::class, fn ($m) => $m->hasTo('made@villa.test'));
    $this->get(route('renewal.cases.attachment', [$case, $event->id]))->assertOk();

    $this->put(route('renewal.cases.update', $case), ['status' => 'tidak_diperpanjang', 'cancel_subscription' => '1'])->assertSessionHas('success');
    expect($sub->fresh()->status)->toBe('cancelled');
});

// --------------------------------------------------------- aset website ---

it('stores a client website with a normalised domain and links services to it', function () {
    $this->actingAs(User::factory()->create());
    $client = renClient();
    $other = renClient(['company_name' => 'Lain', 'email' => 'lain@test.test']);

    $this->post(route('renewal.websites.store'), [
        'client_id' => $client->id, 'url' => 'www.VillaSunset.com/en', 'status' => 'active', 'monitor_uptime' => '1',
    ])->assertRedirect();

    $website = ClientWebsite::sole();
    expect($website->url)->toBe('https://www.VillaSunset.com/en')
        ->and($website->domain)->toBe('villasunset.com')
        ->and($website->name)->toBe('villasunset.com');

    $this->get(route('pages.finance.subscriptions.create', ['website' => $website->id]))->assertOk();

    $payload = ['client_id' => $client->id, 'client_website_id' => $website->id, 'provider' => 'Niagahoster', 'name' => 'SSL villasunset',
        'service_type' => 'ssl', 'amount' => 500000, 'start_date' => '2026-01-10', 'status' => 'active', 'auto_reminder' => '1'];
    $this->post(route('pages.finance.subscriptions.store'), $payload)->assertRedirect();

    $sub = FinanceSubscription::sole();
    expect($sub->client_website_id)->toBe($website->id)
        ->and($sub->provider)->toBe('Niagahoster')
        ->and($sub->billing_cycle)->toBe('yearly');

    // Website milik klien lain ditolak.
    $this->post(route('pages.finance.subscriptions.store'), ['client_id' => $other->id] + $payload)->assertSessionHasErrors('client_website_id');

    $this->get(route('renewal.websites.index'))->assertOk()->assertSee('villasunset.com');
    $this->get(route('renewal.websites.show', $website))->assertOk()->assertSee('SSL villasunset')->assertSee('Niagahoster');

    $this->delete(route('renewal.websites.destroy', $website), ['confirm_domain' => 'salah.com'])->assertSessionHasErrors('confirm_domain');
    $this->delete(route('renewal.websites.destroy', $website), ['confirm_domain' => 'villasunset.com'])->assertRedirect();
    expect(ClientWebsite::count())->toBe(0)->and($sub->fresh()->client_website_id)->toBeNull();
});

// ------------------------------------------------------------- maintenance ---

it('creates recurring maintenance work ahead of time, once, and flags overdue work', function () {
    $website = renWebsite(renClient());
    $task = MaintenanceTask::create(['client_website_id' => $website->id, 'type' => 'backup', 'title' => 'Backup penuh', 'frequency' => 'weekly', 'next_due_on' => '2026-12-03']);
    Carbon::setTestNow(Carbon::parse('2026-12-01 08:00:00', config('finance.timezone'))->utc());

    $scheduler = app(MaintenanceScheduler::class);
    expect($scheduler->generateDue())->toBe(1)->and($scheduler->generateDue())->toBe(0);
    expect($task->fresh()->next_due_on->toDateString())->toBe('2026-12-10');

    $log = MaintenanceLog::sole();
    expect($log->due_on->toDateString())->toBe('2026-12-03')->and($log->status)->toBe('todo');

    Carbon::setTestNow(Carbon::parse('2026-12-05 08:00:00', config('finance.timezone'))->utc());
    expect($scheduler->flagOverdue())->toBe(1)->and($scheduler->flagOverdue())->toBe(0);
});

it('catches up a long-missed schedule without flooding the list', function () {
    $website = renWebsite(renClient());
    MaintenanceTask::create(['client_website_id' => $website->id, 'type' => 'backup', 'title' => 'Backup', 'frequency' => 'weekly', 'next_due_on' => '2026-06-01']);
    Carbon::setTestNow(Carbon::parse('2026-12-01 08:00:00', config('finance.timezone'))->utc());

    app(MaintenanceScheduler::class)->generateDue();

    expect(MaintenanceLog::count())->toBe(3);
});

it('requires a note when a maintenance status changes, keeps the history and exports it', function () {
    $user = User::factory()->create();
    $website = renWebsite(renClient());
    $this->actingAs($user)->post(route('renewal.maintenance.store'), [
        'client_website_id' => $website->id, 'type' => 'update_cms', 'title' => 'Update plugin', 'status' => 'todo', 'due_on' => '2026-12-10',
    ])->assertRedirect();
    $log = MaintenanceLog::sole();

    $this->put(route('renewal.maintenance.update', $log), ['status' => 'done'])->assertSessionHasErrors('note');
    $this->put(route('renewal.maintenance.update', $log), ['status' => 'done', 'note' => 'Backup dulu, lalu update 12 plugin', 'result' => 'Aman'])->assertSessionHas('success');

    expect($log->fresh()->status)->toBe('done')->and($log->fresh()->done_at)->not->toBeNull()
        ->and($log->events()->count())->toBe(2);

    $this->get(route('renewal.maintenance', ['website' => $website->id]))->assertOk()->assertSee('Update plugin');
    $this->get(route('renewal.maintenance.show', $log))->assertOk()->assertSee('Backup dulu');
    $csv = $this->get(route('renewal.maintenance.export'))->assertOk()->streamedContent();
    expect($csv)->toContain('Update plugin')->toContain('Selesai');
});

// ---------------------------------------------------------- uptime & SSL ---

it('marks a website down only after repeated failures, alerts the team at once, and resolves on recovery', function () {
    Mail::fake();
    config(['renewal.notify_email' => 'ops@exito.test']);
    $client = renClient();
    $down = renWebsite($client, ['url' => 'https://mati.test', 'domain' => 'mati.test']);
    renWebsite($client, ['url' => 'https://hidup.test', 'domain' => 'hidup.test']);
    renWebsite($client, ['url' => 'https://lambat.test', 'domain' => 'lambat.test']);
    $failing = true;
    Http::fake(function ($request) use (&$failing) {
        return $failing && str_contains($request->url(), 'mati.test') ? Http::response('err', 503) : Http::response('ok', 200);
    });
    $monitor = app(UptimeMonitor::class);

    $monitor->checkAll();
    expect($down->fresh()->last_check_status)->toBe('error')->and(WebsiteIncident::count())->toBe(0);

    $monitor->checkAll();
    expect($down->fresh()->last_check_status)->toBe('down')
        ->and(WebsiteIncident::whereNull('resolved_at')->count())->toBe(1);
    Mail::assertSent(OpsDigestMail::class, fn ($m) => str_contains($m->subjectLine, 'mati.test DOWN'));

    $failing = false;
    $monitor->checkAll();
    expect($down->fresh()->last_check_status)->toBe('up')
        ->and(WebsiteIncident::sole()->resolved_at)->not->toBeNull()
        ->and(OpsAlert::where('title', 'like', '%kembali online%')->count())->toBe(1);
});

it('does not mark anything down when every website fails at once (checker problem)', function () {
    $client = renClient();
    foreach (['a.test', 'b.test', 'c.test'] as $domain) {
        renWebsite($client, ['url' => "https://{$domain}", 'domain' => $domain, 'consecutive_failures' => 0]);
    }
    Http::fake(['*' => Http::response('', 500)]);

    $monitor = app(UptimeMonitor::class);
    $monitor->checkAll();
    $result = $monitor->checkAll();

    expect($result['checker_problem'])->toBeTrue()
        ->and(WebsiteIncident::count())->toBe(0)
        ->and(ClientWebsite::where('last_check_status', 'down')->count())->toBe(0);
});

it('alerts once per SSL threshold crossed', function () {
    renWebsite(renClient());
    app()->instance(SslInspector::class, new class extends SslInspector {
        public function inspect(string $host, int $port = 443, int $timeout = 10): array
        {
            return ['expires_at' => new DateTimeImmutable('+10 days'), 'issuer' => "Let's Encrypt"];
        }
    });

    $monitor = app(UptimeMonitor::class);
    expect($monitor->checkSsl())->toBe(1)->and($monitor->checkSsl())->toBe(0);
    expect(OpsAlert::sole()->dedupe_key)->toEndWith(':14')
        ->and(ClientWebsite::sole()->ssl_issuer)->toBe("Let's Encrypt");
});

// ---------------------------------------------------------------- halaman ---

it('renders the renewal dashboard as a list and a calendar', function () {
    $this->actingAs(User::factory()->create());
    $client = renClient();
    renSubscription($client, ['client_website_id' => renWebsite($client)->id, 'next_renewal_date' => now()->addDays(5)->toDateString()]);

    $this->get(route('renewal.index', ['days' => 7]))->assertOk()->assertSee('Villa Sunset')->assertSee('villasunset.com');
    $this->get(route('renewal.index', ['days' => 7, 'type' => 'hosting']))->assertOk()->assertDontSee('Domain villasunset.com');
    $this->get(route('renewal.index', ['view' => 'calendar', 'month' => now(config('finance.timezone'))->addDays(5)->format('Y-m')]))->assertOk()->assertSee('villasunset.com');
    $this->get(route('renewal.uptime'))->assertOk();
    $this->get(route('renewal.alerts'))->assertOk();
});

it('groups billing pages under Finance and technical pages under Website & Maintenance', function () {
    $this->actingAs(\App\Models\User::factory()->create());

    foreach (['renewal.index', 'renewal.approvals.index', 'renewal.cases.index'] as $route) {
        $this->get(route($route))->assertOk()
            ->assertSee('Finance & Pemasukan')
            ->assertSee('Email pengingat')
            ->assertSee('Pipeline perpanjangan')
            ->assertDontSee('Jadwal &amp; log maintenance', false);
    }

    $this->get(route('pages.finance', ['tab' => 'reminders']))->assertOk()
        ->assertSee('Perlu persetujuan')->assertSee('Riwayat pengiriman');

    foreach (['renewal.websites.index', 'renewal.maintenance', 'renewal.uptime', 'renewal.alerts'] as $route) {
        $this->get(route($route))->assertOk()
            ->assertSee('Website &amp; Maintenance', false)
            ->assertSee('Jadwal &amp; log maintenance', false)
            ->assertDontSee('Pipeline perpanjangan');
    }
});
