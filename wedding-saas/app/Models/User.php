<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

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

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class)->latest();
    }

    public function invitation(): HasOne
    {
        return $this->hasOne(Invitation::class)->latestOfMany();
    }

    /**
     * Resolve currently selected client invitation from session, or latest owned invitation.
     */
    public function activeInvitation(): ?Invitation
    {
        $activeId = session('active_invitation_id');

        if ($activeId) {
            $found = $this->invitations()->where('id', $activeId)->first();
            if ($found) {
                return $found;
            }
        }

        $latest = $this->invitations()->first();
        if ($latest) {
            session(['active_invitation_id' => $latest->id]);
        }

        return $latest;
    }
}
