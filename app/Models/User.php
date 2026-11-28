<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens;

    protected $fillable = [
        'name',
        'email',
        'password',
        'google_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $attributes = [
        'role' => 'user',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function ownedWorkspaces()
    {
        return $this->hasMany(Workspace::class, 'owner_id');
    }

    public function projectMemberships()
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function projects()
    {
        return $this->belongsToMany(
            Project::class,
            'project_members'
        )
        ->using(ProjectMember::class)
        ->withPivot('id', 'role', 'joined_at')
        ->withTimestamps();
    }

    public function sentInvitations()
    {
        return $this->hasMany(ProjectInvitation::class, 'invited_by');
    }

    public function receivedInvitations()
    {
        return $this->hasMany(
            ProjectInvitation::class,
            'email',
            'email'
        );
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::ADMIN;
    }
}
