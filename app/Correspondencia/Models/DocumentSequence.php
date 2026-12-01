<?php

namespace App\Correspondencia\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentSequence extends Model
{
    protected $connection = 'correspondencia';

    protected $fillable = ['document_type_id', 'office_id', 'year', 'last_number'];
}
