<?php

namespace App\Correspondencia\Models;

use Illuminate\Database\Eloquent\Model;

class RouteSequence extends Model
{
    protected $connection = 'correspondencia';

    protected $fillable = ['institution_id', 'year', 'kind', 'last_number'];
}
