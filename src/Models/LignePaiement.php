<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LignePaiement extends Model
{
    protected $table = 'ligne_paiement';
    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'adhesion_section_id',
        'adhesion_association_id',
        'montant',
        'moyen',
        'date_paiement',
        'enregistre_par_id'
    ];

    protected $casts = [
        'montant' => 'decimal:2',
        'date_paiement' => 'date'
    ];

    public function adhesionSection(): BelongsTo
    {
        return $this->belongsTo(
            AdhesionSection::class,
            'adhesion_section_id'
        );
    }

    public function adhesionAssociation(): BelongsTo
    {
        return $this->belongsTo(
            AdhesionAssociation::class,
            'adhesion_association_id'
        );
    }

    public function enregistrePar(): BelongsTo
    {
        return $this->belongsTo(
            Utilisateur::class,
            'enregistre_par_id'
        );
    }
}
