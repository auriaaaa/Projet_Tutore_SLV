<?php 

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Section extends Model {
    
    protected $table = "section";
    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'association_id', 'categorie_id', 'nom', 'description',
        'photo', 'montant_annuel', 'certificat_requis',
    ];

    protected $casts = [
        'montant_annuel'     => 'decimal:2',
        'certificat_requis'  => 'boolean',
        'actif'              => 'boolean',
        'date_desactivation' => 'date',
    ];

    public function association(){
        return $this->belongsTo(Association::class);
    }

    public function categorie(){
        return $this->belongsTo(Categorie::class);
    }

    public function groupes(){ 
        return $this->hasMany(Groupe::class); 
    }
    
    public function affectations(){ 
        return $this->hasMany(Affectation::class); 
    }

    public function adhesions(){ 
        return $this->hasMany(AdhesionSection::class); 
    }

    public function scopeGerablesPar(Builder $requete, Utilisateur $utilisateur): Builder
    {
        if ($utilisateur->est_admin) {
            return $requete;
        }

        return $requete->whereHas('affectations', fn (Builder $affectations) => $affectations
            ->whereBelongsTo($utilisateur)
            ->rolesActifs(['encadrant', 'responsable']));
    }

        public function responsables()
    {
        return $this->belongsToMany(Utilisateur::class, 'affectation')
            ->wherePivot('role', 'responsable')->wherePivot('actif', true);
    }

    public function encadrants()
    {
        return $this->belongsToMany(Utilisateur::class, 'affectation')
            ->wherePivot('role', 'encadrant')->wherePivot('actif', true);
    }

    public function adherents()
    {
        return $this->belongsToMany(Utilisateur::class, 'adhesion_section')
            ->wherePivot('statut', 'inscrit');
    }

    public function champs() {
        return $this->hasMany(ChampFormulaire::class, "section_id")->where("actif", true)->orderBy("ordre");
    }

    public function groupesActifs() {
        return $this->hasMany(Groupe::class)->where('actif', true);
    }

}
