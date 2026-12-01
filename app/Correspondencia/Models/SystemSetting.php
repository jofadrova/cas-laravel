<?php

namespace App\Correspondencia\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $connection = 'correspondencia';

    public $incrementing = false;
    protected $primaryKey = 'key';
    protected $keyType = 'string';
    protected $fillable = ['key', 'value', 'type', 'group'];

    public static function integer(string $key, int $default): int
    {
        return (int) (static::query()->whereKey($key)->value('value') ?? $default);
    }
}
