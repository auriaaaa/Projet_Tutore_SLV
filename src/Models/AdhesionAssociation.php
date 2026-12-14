<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}
