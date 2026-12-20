<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Élément d'une liste d'événement : tâche « à faire » ou point « à améliorer ». */
class TacheEvenement extends Model
{
    use SoftDeletes;

    protected $table = 'taches_evenements';

    protected $fillable = ['uuid', 'evenement_uuid', 'liste', 'titre', 'faite', 'echeance', 'note'];

    protected $hidden = ['id', 'user_id'];

    protected function casts(): array
    {
        return [
            'faite' => 'boolean',
            'echeance' => 'date:Y-m-d',
        ];
    }
}
