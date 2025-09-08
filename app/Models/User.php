<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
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
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Check if user has admin role
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Check if user has translator role
     */
    public function isTranslator(): bool
    {
        return in_array($this->role, ['translator', 'admin']);
    }

    /**
     * Check if user has reviewer role
     */
    public function isReviewer(): bool
    {
        return in_array($this->role, ['reviewer', 'admin']);
    }

    /**
     * Get translation projects owned by this user
     */
    public function translationProjects()
    {
        return $this->hasMany(TranslationProject::class, 'user_id');
    }

    /**
     * Get translations created by this user
     */
    public function translations()
    {
        return $this->hasMany(Translation::class, 'translator_id');
    }

    /**
     * Get translations reviewed by this user
     */
    public function reviewedTranslations()
    {
        return $this->hasMany(Translation::class, 'reviewer_id');
    }
}
