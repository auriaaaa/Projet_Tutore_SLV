<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReponseChamp extends Model {

    protected $table = 'reponse_champ';
    public $timestamps = false;

    protected $fillable = ['adhesion_section_id', 'champ_id', 'valeur'];

    public function adhesionSection(): BelongsTo {
        return $this->belongsTo(AdhesionSection::class, 'adhesion_section_id');
    }

    public function champ(): BelongsTo {
        return $this->belongsTo(ChampFormulaire::class, 'champ_id');
    }
}
