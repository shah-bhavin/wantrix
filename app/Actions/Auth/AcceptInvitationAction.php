<?php

namespace App\Actions\Auth;

use App\Enums\UserType;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class AcceptInvitationAction
{
    public function execute(Invitation $invitation, array $data): User
    {
        if (User::where('email', $invitation->email)->exists()) {
            throw ValidationException::withMessages(['name' => 'An account with this email already exists.']);
        }

        $user = User::create([
            'vendor_id' => $invitation->vendor_id, 'type' => UserType::Vendor, 'role' => $invitation->role,
            'name' => $data['name'], 'email' => $invitation->email, 'password' => $data['password'],
        ]);
        $invitation->delete();
        return $user;
    }
}
