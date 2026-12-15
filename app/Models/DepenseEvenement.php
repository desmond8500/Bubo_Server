<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Dépense d'un événement : prévue (montant estimé), puis effectuée (montant payé, date, mode de paiement). */
class DepenseEvenement extends Model
{
    use SoftDeletes;

    protected $table = 'depenses_evenements';

    protected $fillable = [
        'uuid', 'evenement_uuid', 'designation', 'categorie_uuid', 'montant_prevu', 'effectuee', 'montant', 'date',
        'mode_paiement', 'note',
    ];

    protected $hidden = ['id', 'user_id'];

    protected function casts(): array
    {
        return [
            'montant_prevu' => 'float',
            'effectuee' => 'boolean',
            'montant' => 'float',
            'date' => 'date:Y-m-d',
        ];
    }
}
