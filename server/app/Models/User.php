<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<User> */
    use HasApiTokens, HasFactory, Notifiable;

    /** Rôles : admin = tout, assistant = gestion quotidienne, user = lecture seule. */
    public const ROLES = ['admin', 'assistant', 'user'];

    protected $fillable = [
        'company_id',
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function estAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Peut créer / modifier / supprimer les données quotidiennes. */
    public function peutEcrire(): bool
    {
        return in_array($this->role, ['admin', 'assistant'], true);
    }
}
