<?php

namespace App\Models;

use App\Enums\ProjectRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'workspace_id',
        'name',
        'description',
    ];

    public function workspace()
    {
        return $this->belongsTo(Workspace::class);
    }

    public function memberships()
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function members()
    {
        return $this->belongsToMany(
            User::class,
            'project_members'
        )
        ->using(ProjectMember::class)
        ->withPivot('id', 'role', 'joined_at')
        ->withTimestamps();
    }

    public function managerMembership()
    {
        return $this->hasOne(ProjectMember::class)
            ->where('role', ProjectRole::MANAGER->value);
    }

    public function invitations()
    {
        return $this->hasMany(ProjectInvitation::class);
    }
}
