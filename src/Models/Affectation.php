<?php 

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Affectation extends Model {
    
    protected $table = 'affectation';
    public $timestamps = false;

    protected $fillable = ['utilisateur_id', 'section_id', 'role', 'actif', 'date_fin'];

    protected $casts = [
        'actif'    => 'boolean',
        'date_fin' => 'date',
    ];

    public function scopeRolesActifs(Builder $requete, array $roles): Builder
    {
        return $requete->where('actif', true)->whereIn('role', $roles);
    }

    public function utilisateur(){
        return $this->belongsTo(Utilisateur::class);
    }

    public function section(){
        return $this->belongsTo(Section::class);
    }
        

    }
