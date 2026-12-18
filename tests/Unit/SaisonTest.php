<?php

use App\Models\Saison;
use Carbon\Carbon;

it('renvoie la saison courante', function (string $date, string $attendu) {
    Carbon::setTestNow($date);

    expect(Saison::courante())->toBe($attendu);
})->with([
    'veille de la rentrée' => ['2026-08-31', '2025-2026'],
    'jour de la rentrée'   => ['2026-09-01', '2026-2027'],
    'décembre'             => ['2026-12-18', '2026-2027'],
    'janvier'              => ['2027-01-15', '2026-2027'],
]);