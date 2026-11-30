<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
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

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    public function favoriteGames()
    {
        return $this->belongsToMany(
            Game::class,
            'favorites',
            'user_id',
            'game_id'
        )->withTimestamps();
    }

    public function reviews(
    ): \Illuminate\Database\Eloquent\Relations\HasMany {
        return $this->hasMany(Review::class);
    }
    public function comments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Comment::class);
    }
    public function commentLikes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
    return $this->hasMany(CommentLike::class);
    }
}

