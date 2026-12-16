<?php

namespace App\Models;

use App\Enums\ContentType;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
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

    /** Admin and leader: see every row, manage accounts and reports. */
    public function canManageSchedule(): bool
    {
        return $this->role->isManager();
    }

    /** Content types this account owns — the {type} routes are gated on this. */
    public function canAccessType(ContentType|string $type): bool
    {
        $type = $type instanceof ContentType ? $type : ContentType::tryFrom($type);

        return $type !== null && in_array($type, $this->role->types(), true);
    }

    /**
     * A PIC owns every row inside its content stream (PIC Artikel edits all
     * artikel rows); managers own all streams. Streams a role does not own are
     * fully blocked — read and write.
     */
    public function canEditItem(ContentItem $item): bool
    {
        return $this->canAccessType($item->type);
    }

    /** Admins and leaders see every PIC's rows; a PIC sees only its own streams. */
    public function seesAllContent(): bool
    {
        return $this->canManageSchedule();
    }
}
