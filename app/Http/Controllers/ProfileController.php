<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    /**
     * Show the profile settings page
     */
    public function index()
    {
        $user = Auth::user();
        return view('pages.profile-settings', compact('user'));
    }

    /**
     * Update user profile
     */
    public function update(Request $request)
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'username' => 'sometimes|string|max:255|unique:users,username,' . $user->id,
            'phone' => 'nullable|string|max:20',
            'dob' => 'nullable|date',
            'password' => 'nullable|string|min:8|confirmed',
        ], [
            'username.unique' => 'This username is already taken.',
            'password.confirmed' => 'Password confirmation does not match.',
            'password.min' => 'Password must be at least 8 characters.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Prepare update data
        $updateData = [];

        if ($request->filled('name')) {
            $updateData['name'] = $request->name;
        }

        if ($request->filled('username')) {
            $updateData['username'] = $request->username;
        }

        // Email is not changeable - removed from update logic

        if ($request->has('phone')) {
            $updateData['phone'] = $request->phone;
        }

        if ($request->has('dob')) {
            $updateData['dob'] = $request->dob;
        }

        if ($request->filled('password')) {
            $updateData['password'] = $request->password;
        }

        // Update user
        $user->update($updateData);

        return redirect()->back()
            ->with('success', 'Profile updated successfully!');
    }
}

