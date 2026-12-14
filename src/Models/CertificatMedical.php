<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CertificatMedical extends Model {

    protected $table = 'certificat_medical';
    public $timestamps = false;

    protected $fillable = ['utilisateur_id', 'fichier', 'date_depot', 'date_validite'];

    protected $casts = [
        'date_depot' => 'date',
        'date_validite' => 'date',
    ];

    public function utilisateur(): BelongsTo {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }

    public function estValide(): bool {
        return $this->date_validite === null || $this->date_validite->endOfDay()->isFuture();
    }
}
