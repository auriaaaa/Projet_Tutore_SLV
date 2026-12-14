<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}