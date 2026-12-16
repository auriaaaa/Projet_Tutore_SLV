<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdhesionSection extends Model
{
    protected $table = 'adhesion_section';

    public $timestamps = false;

    protected $fillable = [
        'utilisateur_id',
        'section_id',
        'saison',
        'statut',
        'montant',
        'date_inscription',
        'inscrit_par_id',
        'date_traitement',
        'traite_par_id',
        'date_desinscription',
        'desinscrit_par_id',
    ];

    protected $casts = [
        'montant' => 'decimal:2',
        'date_inscription' => 'datetime',
        'date_traitement' => 'datetime',
        'date_desinscription' => 'datetime',
    ];

    public const EN_ATTENTE = 'en_attente';
    public const INSCRIT = 'inscrit';
    public const REFUSE = 'refuse';
    public const DESINSCRIT = 'desinscrit';

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function inscritPar(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'inscrit_par_id');
    }

    public function traitePar(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'traite_par_id');
    }

    public function desinscritPar(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'desinscrit_par_id');
    }

    public function groupes(): BelongsToMany
    {
        return $this->belongsToMany(Groupe::class, 'adhesion_groupe', 'adhesion_section_id', 'groupe_id');
    }

    public function reponses(): HasMany
    {
        return $this->hasMany(ReponseChamp::class, 'adhesion_section_id');
    }

    public function paiements(): HasMany
    {
        return $this->hasMany(LignePaiement::class, 'adhesion_section_id');
    }

    public function scopeEnAttente(Builder $q): Builder
    {
        return $q->where('statut', self::EN_ATTENTE);
    }

    public function scopeInscrit(Builder $q): Builder
    {
        return $q->where('statut', self::INSCRIT);
    }

    /** En attente ou acceptée (équivalent de la colonne en_cours = 1) */
    public function scopeEnCours(Builder $q): Builder
    {
        return $q->whereIn('statut', [self::EN_ATTENTE, self::INSCRIT]);
    }

    public function scopeSaison(Builder $q, string $saison): Builder
    {
        return $q->where('saison', $saison);
    }

    public static function inscrireDirectement(Utilisateur $personne, Section $section, string $saison, Utilisateur $responsable): self
    {
        return self::create([
            'utilisateur_id' => $personne->id,
            'section_id' => $section->id,
            'saison' => $saison,
            'statut' => self::INSCRIT,
            'montant' => $section->montant_annuel,
            'inscrit_par_id' => $responsable->id,
            'date_traitement' => Carbon::now(),
            'traite_par_id' => $responsable->id,
        ]);
    }

    public function accepter(Utilisateur $responsable): void
    {
        $this->exigerStatut([self::EN_ATTENTE]);

        $this->update([
            'statut' => self::INSCRIT,
            'date_traitement' => Carbon::now(),
            'traite_par_id' => $responsable->id,
        ]);
    }

    public function refuser(Utilisateur $responsable): void
    {
        $this->exigerStatut([self::EN_ATTENTE]);

        $this->update([
            'statut' => self::REFUSE,
            'date_traitement' => Carbon::now(),
            'traite_par_id' => $responsable->id,
        ]);
    }

    public function desinscrire(Utilisateur $auteur): void
    {
        $this->exigerStatut([self::EN_ATTENTE, self::INSCRIT]);

        $this->update([
            'statut' => self::DESINSCRIT,
            'date_desinscription' => Carbon::now(),
            'desinscrit_par_id' => $auteur->id,
            'date_traitement' => $this->date_traitement ?? Carbon::now(),
        ]);
    }

    private function exigerStatut(array $autorises): void
    {
        if (!in_array($this->statut, $autorises, true)) {
            throw new \DomainException(
                "Action impossible : l'adhésion est « {$this->statut} »."
            );
        }
    }

    public function totalPaye(): string
    {
        $somme = array_key_exists('paiements_sum_montant', $this->attributes)
            ? $this->paiements_sum_montant
            : $this->paiements()->sum('montant');

        return number_format((float) $somme, 2, '.', '');
    }

    public function reste(): string
    {
        return number_format((float) $this->montant - (float) $this->totalPaye(), 2, '.', '');
    }
}
