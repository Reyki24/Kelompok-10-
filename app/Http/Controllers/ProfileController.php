<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        if ($shell = $this->asyncShell($request, 'Profil Nasabah', 'Profil', 'profile')) {
            return $shell;
        }

        return view('nasabah.profile', ['user' => $user]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username,'.$user->id],
            'email' => ['required', 'email', 'max:150', 'unique:users,email,'.$user->id],
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $previousPhotoPath = $user->profile_photo;
        $newPhotoPath = null;

        if ($request->hasFile('profile_photo')) {
            $newPhotoPath = $request->file('profile_photo')->store('profiles', 'public');

            if (! is_string($newPhotoPath)) {
                return back()
                    ->withErrors(['profile_photo' => 'Foto profil gagal disimpan. Silakan coba kembali.'])
                    ->withInput();
            }

            $data['profile_photo'] = $newPhotoPath;
        }

        $user->update($data);

        if ($newPhotoPath !== null && $previousPhotoPath !== null && $previousPhotoPath !== $newPhotoPath) {
            Storage::disk('public')->delete($previousPhotoPath);
        }

        return redirect()
            ->route('nasabah.profile')
            ->with('success', 'Profil berhasil diperbarui.');
    }
}
