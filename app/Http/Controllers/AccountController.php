<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/** "My profile": name, phone and password for any logged-in user. */
class AccountController extends Controller
{
    public function edit()
    {
        return view('account');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120', 'phone' => 'nullable|string|max:20',
            'current_password' => 'nullable|required_with:password|current_password', 'password' => 'nullable|min:8|confirmed',
        ]);

        $user = $request->user();
        $user->fill(['name' => $data['name'], 'phone' => $data['phone'] ?? null]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();
        return back()->with('status', 'Profile updated.');
    }
}
