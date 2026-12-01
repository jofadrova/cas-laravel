<?php

namespace App\Correspondencia\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    protected $connection = 'correspondencia';

    protected static function newFactory()
    {
        return \Database\Factories\Correspondencia\UserFactory::new();
    }


    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'scas_user_id',
        'username',
        'office_id',
        'name',
        'rubric',
        'job_title',
        'email',
        'password',
        'active',
        'is_admin',
        'must_change_password',
        'preferences',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'is_admin' => 'boolean',
            'must_change_password' => 'boolean',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'preferences' => 'array',
        ];
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    public function scasAccount(): BelongsTo
    {
        $account = (new \App\Models\User)->setConnection(config('database.default'));
        return new BelongsTo($account->newQuery(), $this, 'scas_user_id', 'id', 'scasAccount');
    }

    public function permittedDocumentTypes(): BelongsToMany
    {
        return $this->belongsToMany(DocumentType::class)->withPivot('assigned_by')->withTimestamps();
    }

    public function documentFolders(): HasMany
    {
        return $this->hasMany(DocumentFolder::class);
    }

    public function documentArchives(): HasMany
    {
        return $this->hasMany(DocumentArchive::class);
    }

    public function frequentRecipients(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'user_frequent_recipients', 'user_id', 'recipient_id')->withTimestamps();
    }

    public function hasPermission(string $permission): bool
    {
        $account = $this->scasAccount;
        if (! $this->active || ! $account || $account->estado !== 'ACTIVO') return false;
        $permissions = $account->getAllPermissions()->pluck('name');
        return $permissions->contains('correspondencia.administrar')
            || $permissions->contains('correspondencia.'.$permission);
    }

    public function getIsAdminAttribute($value): bool
    {
        return $this->hasPermission('administrar');
    }

    public static function administratorAccountIds(): array
    {
        return \App\Models\User::permission('correspondencia.administrar')->pluck('id')->all();
    }

    public function scopeDocumentaryWorkers($query)
    {
        return $query->whereNotIn('scas_user_id', static::administratorAccountIds());
    }
}
