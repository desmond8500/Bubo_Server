<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Don reçu pour un événement, en argent ou en nature (valeur estimée). */
class ParticipationEvenement extends Model
{
    use SoftDeletes;

    protected $table = 'participations_evenements';

    protected $fillable = [
        'uuid', 'evenement_uuid', 'personne_uuid', 'nature', 'montant', 'description', 'mode_paiement', 'date', 'note',
    ];

    protected $hidden = ['id', 'user_id'];

    protected function casts(): array
    {
        return [
            'montant' => 'float',
            'date' => 'date:Y-m-d',
        ];
    }
}
