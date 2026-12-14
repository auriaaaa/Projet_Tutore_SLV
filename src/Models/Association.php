<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Association extends Model
{
    protected $table = 'association';
    public $timestamps = false;

    protected $fillable = [
        'nom', 'tarif_adhesion' 
    ];

    protected $casts = [
        'tarif_adhesion' => 'decimal:2',
        'actif' => 'boolean',
        'date_desactivation' => 'date',
    ];

    public function sections()
    {
        return $this->hasMany(Section::class, 'association_id');
    }

    public function adhesions()
    {
        return $this->hasMany(AdhesionAssociation::class, 'association_id');
    }
}