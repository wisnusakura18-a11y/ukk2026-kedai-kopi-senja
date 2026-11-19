<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser, HasName
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', // Tambahkan ini agar Filament bisa menangkap input name dari form
        'username',
        'email',
        'role',
        'password',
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

    /**
     * Otomatis set role = 'manager' jika daftar via /manager/register
     */
    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (empty($user->role)) {
                $user->role = 'kasir' || 'manager';
            }
        });
    }

    /**
     * Memberi tahu Filament untuk memakai kolom 'username' sebagai nama tampilan
     */
    public function getFilamentName(): string
    {
        return $this->username ?? $this->email;
    }

    /**
     * Mengunci panel /manager agar HANYA bisa diakses oleh role 'manager'
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->role === 'manager';
    }

    public function setNameAttribute($value): void
    {
        $this->attributes['username'] = $value;
    }
}