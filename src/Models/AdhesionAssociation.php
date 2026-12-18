<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class AdhesionAssociation extends Model
{
    protected $table = 'adhesion_association';
    public $timestamps = false;

    protected $fillable = [
        'utilisateur_id', 'association_id', 'saison', 'montant',
    ];

    protected $casts = [
        'date_creation' => 'datetime',
    ];

    public function utilisateur()
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }

    public function association()
    {
        return $this->belongsTo(Association::class, 'association_id');
    }

    public function paiements()
    {
        return $this->hasMany(LignePaiement::class, 'adhesion_association_id');
    }

    public function totalPaye(): string
    {
        $somme = $this->paiements_sum_montant ?? $this->paiements()->sum('montant');

        return number_format((float) $somme, 2, '.', '');
    }

    public function reste(): string
    {
        return number_format((float) $this->montant - (float) $this->totalPaye(), 2, '.', '');
    }

    public function scopeSaison(Builder $q, string $saison): Builder
    {
        return $q->where('saison', $saison);
    }
}
