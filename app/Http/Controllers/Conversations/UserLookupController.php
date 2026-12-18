<?php

namespace App\Http\Controllers\Conversations;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class UserLookupController
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone_number' => ['required', 'string', 'digits:16'],
        ]);

        $user = User::query()
            ->where('phone_number', $validated['phone_number'])
            ->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'phone_number' => 'Nomor tersebut belum terdaftar.',
            ]);
        }

        if ($user->is($request->user())) {
            throw ValidationException::withMessages([
                'phone_number' => 'Anda tidak dapat memulai chat dengan nomor sendiri.',
            ]);
        }

        return response()->json([
            'user' => [
                'name' => $user->name,
                'phone_number' => $user->phone_number,
            ],
        ]);
    }
}
