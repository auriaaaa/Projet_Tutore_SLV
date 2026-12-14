<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Groupe extends Model
{
    protected $table = 'groupe';
    public $timestamps = false;

    protected $fillable = [
        'section_id', 'nom', 'jour', 'heure_debut', 'heure_fin',
    ];

    protected $casts = [
        'actif' => 'boolean',
        'date_desactivation' => 'date',
    ];

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function adhesions()
    {
        return $this->belongsToMany(
            AdhesionSection::class,
            'adhesion_groupe',      // table pivot
            'groupe_id',            // clé de ce modèle dans le pivot
            'adhesion_section_id'   // clé de l'autre modèle dans le pivot
        );
    }
}