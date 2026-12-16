<?php

namespace App\Models;

use App\Models\Concerns\HasAuteur;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Achat à faire (liste de courses du foyer) : article du catalogue ou texte libre, fournisseur, coché une fois acheté. */
class Achat extends Model
{
    use HasAuteur, SoftDeletes;

    protected $fillable = [
        'uuid', 'article_uuid', 'designation', 'quantite', 'montant_estime', 'fournisseur_uuid', 'urgent', 'fait', 'fait_le',
        'note',
    ];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'quantite' => 'float',
            'montant_estime' => 'float',
            'urgent' => 'boolean',
            'fait' => 'boolean',
            'fait_le' => 'date:Y-m-d',
        ];
    }
}
