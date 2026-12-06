<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Versement qui rembourse tout ou partie d'un emprunt, pour une personne. */
class Remboursement extends Model
{
    use SoftDeletes;

    protected $fillable = ['uuid', 'emprunt_uuid', 'personne_uuid', 'montant', 'date', 'mode_paiement', 'note'];

    protected $hidden = ['id', 'user_id'];

    protected function casts(): array
    {
        return [
            'montant' => 'float',
            'date' => 'date:Y-m-d',
        ];
    }
}
