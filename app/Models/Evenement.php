<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Événement (mariage, baptême, voyage…) dont on suit les dépenses prévues et payées (propre à chaque utilisateur). */
class Evenement extends Model
{
    use SoftDeletes;

    protected $fillable = ['uuid', 'nom', 'type', 'date', 'date_fin', 'lieu', 'budget', 'description'];

    protected $hidden = ['id', 'user_id'];

    protected function casts(): array
    {
        return [
            'budget' => 'float',
            'date' => 'date:Y-m-d',
            'date_fin' => 'date:Y-m-d',
        ];
    }
}
