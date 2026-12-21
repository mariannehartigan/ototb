<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * An invitation for someone (by email) to share an account, read/write or
 * read only. See AccountInvitationController.
 */
class AccountInvitation extends Model
{
    protected $fillable = ['account_id', 'invited_by', 'email', 'readonly', 'token_hash', 'accepted_by', 'accepted_at', 'expires_at'];

    protected $casts = [
        'readonly' => 'boolean',
        'accepted_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function inviter()
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    // The invitation for a link's token, if it can still be accepted.
    public static function usable(?string $token): ?self
    {
        if (!$token) {
            return null;
        }

        return static::where('token_hash', hash('sha256', $token))
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->first();
    }
}
