<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'active',
        'telegram_chat_id',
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
            'role' => Role::class,
            'active' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ContentItem::class, 'pic', 'name');
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function canManageSchedule(): bool
    {
        return $this->role->canManageSchedule();
    }

    /** Admins and leaders see everything; a PIC only sees their own tasks. */
    public function seesAllContent(): bool
    {
        return $this->role !== Role::Pic;
    }
}