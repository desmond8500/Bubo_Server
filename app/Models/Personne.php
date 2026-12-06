<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Personne à qui l'on prête ou qui nous prête (propre à chaque utilisateur). */
class Personne extends Model
{
    use SoftDeletes;

    protected $fillable = ['uuid', 'nom', 'telephone', 'note'];

    protected $hidden = ['id', 'user_id'];
}
