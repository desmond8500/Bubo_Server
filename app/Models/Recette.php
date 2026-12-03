<?php

namespace App\Models;

use App\Models\Concerns\HasAuteur;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Recette de cuisine (donnée commune) : proposée chaque jour selon le moment du repas. */
class Recette extends Model
{
    use HasAuteur, SoftDeletes;

    protected $fillable = ['uuid', 'nom', 'description', 'moments', 'type_plat', 'personnes', 'duree', 'difficulte',
        'ingredients', 'etapes', 'images'];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'moments' => 'array',
            'images' => 'array',
            'personnes' => 'integer',
            'duree' => 'integer',
        ];
    }
}
