<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;


class ChampFormulaire extends Model {

    protected $table = 'champ_formulaire';
    public $timestamps = false; 

    protected $fillable = ['section_id', 'libelle', 'type', 'options', 'obligatoire', 'ordre', 'actif'];

    protected $casts = [
        'obligatoire' => 'boolean',
        'ordre' => 'integer',
        'actif' => 'boolean',
    ];

    public function section(): BelongsTo {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function reponses(): HasMany {
        return $this->hasMany(ReponseChamp::class, 'champ_id');
    }

    public function choix(): array {
        return $this->options ? explode(';', $this->options) : [];
    }
}
