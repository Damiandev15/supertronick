<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function show()
    {
        /** @var User $user */
        $user = auth('api')->user();
        $user->load(['role', 'sucursale']);

        return response()->json([
            'user' => $this->formatUser($user),
        ]);
    }

    public function update(Request $request)
    {
        /** @var User $user */
        $user = auth('api')->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'surname' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'type_document' => 'nullable|string|max:50',
            'n_document' => 'nullable|string|max:50',
            'gender' => 'nullable|string|in:M,F',
            'avatar' => 'nullable|image|max:3072',
            'current_password' => 'nullable|string',
            'new_password' => 'nullable|string|min:6|confirmed',
        ]);

        if (!empty($validated['new_password'])) {
            if (empty($validated['current_password']) || !Hash::check($validated['current_password'], $user->password)) {
                return response()->json([
                    'message' => 'La contraseña actual no es correcta.',
                ], 422);
            }
            $user->password = $validated['new_password'];
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            $user->avatar = $request->file('avatar')->store('users', 'public');
        }

        $user->name = $validated['name'];
        $user->surname = $validated['surname'] ?? $user->surname;
        $user->phone = $validated['phone'] ?? $user->phone;
        $user->type_document = $validated['type_document'] ?? $user->type_document;
        $user->n_document = $validated['n_document'] ?? $user->n_document;
        $user->gender = $validated['gender'] ?? $user->gender;
        $user->save();

        $user->load(['role', 'sucursale']);

        return response()->json([
            'message' => 'Perfil actualizado correctamente.',
            'user' => $this->formatUser($user),
        ]);
    }

    private function formatUser(User $user): array
    {
        $avatarUrl = null;
        if ($user->avatar) {
            if (str_starts_with($user->avatar, 'http://') || str_starts_with($user->avatar, 'https://')) {
                $avatarUrl = $user->avatar;
            } else {
                $avatarUrl = url('storage/' . ltrim($user->avatar, '/'));
            }
        }

        $permissions = $user->getAllPermissions()->pluck('name')->values()->toArray();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'surname' => $user->surname,
            'full_name' => trim($user->name . ' ' . ($user->surname ?? '')),
            'email' => $user->email,
            'phone' => $user->phone,
            'type_document' => $user->type_document,
            'n_document' => $user->n_document,
            'gender' => $user->gender,
            'avatar' => $avatarUrl,
            'role' => $user->role ? ['id' => $user->role->id, 'name' => $user->role->name] : null,
            'sucursale' => $user->sucursale ? ['id' => $user->sucursale->id, 'name' => $user->sucursale->name] : null,
            'permissions' => $permissions,
        ];
    }
}
