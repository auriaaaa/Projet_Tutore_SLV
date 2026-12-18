<?php

namespace App\Models;

use Carbon\Carbon;

class Saison
{
    public static function courante(): string
    {
        $now   = Carbon::now();
        $debut = $now->month >= 9 ? $now->year : $now->year - 1;

        return $debut . '-' . ($debut + 1);
    }
}