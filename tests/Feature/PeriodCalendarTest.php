<?php

use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Support\Carbon;

/*
 * Kalender "Periode" di topbar memilih bulan yang dipakai angka bulanan di
 * Dashboard dan Laporan. Tanpa pilihan, periode adalah bulan berjalan.
 */

afterEach(fn () => Carbon::setTestNow());

function periodPaidInvoice(string $paidAt, int $amount): void
{
    $client = Client::firstOrCreate(['company_name' => 'PT Periode']);
    Invoice::create([
        'invoice_number' => 'INV-PR-' . fake()->unique()->numberBetween(10000, 99999),
        'client_id' => $client->id,
        'type' => 'full',
        'amount' => $amount,
        'status' => 'paid',
        'due_date' => $paidAt,
        'paid_at' => $paidAt,
    ]);
}

it('shows the current month and a working calendar in the topbar', function () {
    Carbon::setTestNow('2026-12-09 10:00:00');

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Periode: Desember 2026')
        ->assertSee('Tampilkan data', false)
        ->assertSee(route('period.update'), false)
        ->assertDontSee('Kembali ke bulan berjalan');
});

it('switches the report and dashboard to the chosen month and back', function () {
    Carbon::setTestNow('2026-12-09 10:00:00');
    periodPaidInvoice('2026-10-15', 7_000_000);
    periodPaidInvoice('2026-12-02', 1_000_000);
    $this->actingAs(User::factory()->create());

    $this->from(route('pages.reports'))
        ->get(route('period.update', ['bulan' => '2026-10']))
        ->assertRedirect(route('pages.reports'))
        ->assertSessionHas('periode', '2026-10');

    $this->get(route('pages.reports'))
        ->assertOk()
        ->assertSee('Periode: Oktober 2026')
        ->assertSee('Terima Oktober 2026')
        ->assertSee('Rp7.000.000')
        ->assertSee('Kembali ke bulan berjalan');

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Omzet Oktober 2026');

    $this->get(route('period.update'))->assertSessionMissing('periode');
    $this->get(route('pages.reports'))
        ->assertSee('Periode: Desember 2026')
        ->assertSee('Terima bulan ini');
});

it('refuses a period in the future', function () {
    Carbon::setTestNow('2026-12-09 10:00:00');

    $this->actingAs(User::factory()->create())
        ->get(route('period.update', ['bulan' => '2027-01']))
        ->assertSessionHasErrors('bulan')
        ->assertSessionMissing('periode');
});

it('downloads the monthly report of an earlier month from the archive', function () {
    Carbon::setTestNow('2026-12-09 10:00:00');
    periodPaidInvoice('2026-10-15', 7_000_000);
    periodPaidInvoice('2026-12-02', 1_000_000);
    $this->actingAs(User::factory()->create());

    $this->get(route('pages.reports'))
        ->assertOk()
        ->assertSee('Arsip Laporan Bulanan')
        ->assertSee('Desember 2026')
        ->assertSee('Januari 2026')
        ->assertSee(route('pages.reports.download', ['bulan' => '2026-10']), false)
        ->assertDontSee(route('pages.reports.download', ['bulan' => '2025-12']), false);

    $response = $this->get(route('pages.reports.download-excel', ['bulan' => '2026-10']))->assertOk();
    expect($response->headers->get('content-disposition'))->toContain('Laporan-Bulanan-2026-10.csv');

    $csv = $response->streamedContent();
    expect($csv)->toContain('"MONTHLY REPORT","Oktober 2026"')
        ->and($csv)->toContain('"Income Oktober 2026",7000000')
        ->and($csv)->not->toContain('1000000');

    $pdf = $this->get(route('pages.reports.download', ['bulan' => '2026-10']))->assertOk();
    expect($pdf->headers->get('content-disposition'))->toContain('Laporan-Bulanan-2026-10.pdf');
});

it('falls back to the chosen period when the export month is invalid or in the future', function () {
    Carbon::setTestNow('2026-12-09 10:00:00');
    $this->actingAs(User::factory()->create());

    expect($this->get(route('pages.reports.download-excel', ['bulan' => '2027-03']))->headers->get('content-disposition'))
        ->toContain('Laporan-Bulanan-2026-12.csv');
});
