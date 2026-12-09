<?php

use App\Support\LocalTime;
use Illuminate\Support\Carbon;

/*
 * Waktu disimpan dalam UTC, tetapi tim membaca jam Bali (WITA, UTC+8).
 */

afterEach(fn () => Carbon::setTestNow());

it('shows a stored UTC time as Bali time', function () {
    expect(LocalTime::format(Carbon::parse('2026-12-09 09:05:00', 'UTC')))->toBe('09 Des 2026 17.05 WITA')
        ->and(LocalTime::format('2026-12-09 20:30:00'))->toBe('10 Des 2026 04.30 WITA');
});

it('shows the current moment in Bali time when no value is given', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-09 01:00:00', 'UTC'));

    expect(LocalTime::format(null, 'd/m/Y H.i'))->toBe('09/12/2026 09.00 WITA');
});

it('leaves text that is not a time untouched', function () {
    expect(LocalTime::format('belum pernah'))->toBe('belum pernah');
});
