<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Utilisateur extends Model
{
    protected $table = 'utilisateur';
    public $timestamps = false;

    protected $fillable = [
        'nom', 'prenom', 'email', 'mot_de_passe', 'date_naissance',
        'telephone', 'adresse', 'photo', 'responsable_legal_id',
    ];

    protected $hidden = ['mot_de_passe'];

    protected $casts = [
        'est_admin' => 'boolean',
        'actif' => 'boolean',
        'date_naissance' => 'date',
        'date_desactivation' => 'date',
        'date_creation' => 'datetime',
    ];

    public function responsableLegal()
    {
        return $this->belongsTo(Utilisateur::class, 'responsable_legal_id');
    }

    public function personnesACharge()
    {
        return $this->hasMany(Utilisateur::class, 'responsable_legal_id');
    }

    public function affectations()
    {
        return $this->hasMany(Affectation::class, 'utilisateur_id');
    }

    public function adhesionsSections()
    {
        return $this->hasMany(AdhesionSection::class, 'utilisateur_id');
    }

    public function adhesionsAssociation()
    {
        return $this->hasMany(AdhesionAssociation::class, 'utilisateur_id');
    }

    public function certificats()
    {
        return $this->hasMany(CertificatMedical::class, 'utilisateur_id');
    }

    public function dernierCertificat(): HasOne
    {
        return $this->certificats()->one()->ofMany([
            'date_depot' => 'max',
            'id' => 'max',
        ]);
    }

    public function aRoleDansSection(Section $section, array $roles): bool
    {
        return $this->est_admin || $this->affectations()
            ->where('section_id', $section->id)
            ->rolesActifs($roles)
            ->exists();
    }
}
