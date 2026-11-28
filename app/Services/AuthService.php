<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthService
{
    public function __construct(private readonly GoogleTokenVerifier $googleVerifier) {}

    public function register(array $data): array
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        return $this->createToken($user,$data['device_name']);
    }

    public function login(array $data): array
    {
        $user = User::where('email',$data['email'])->first();

        if (!$user || !$user->password || !Hash::check($data['password'],$user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('messages.invalid_credentials')],
            ]);
        }

        return $this->createToken($user,$data['device_name']);
    }

    public function loginWithGoogle(array $data): array
    {
        $payload = $this->googleVerifier->verify($data['id_token']);

        $googleId = $payload['sub'];
        $email = strtolower(trim($payload['email']));
        $user = User::where('google_id',$googleId)->first();

        if ($user) {
            if ($user->role === UserRole::ADMIN) {
                throw ValidationException::withMessages([
                    'id_token' => [__('messages.google_admin_forbidden')],
                ]);
            }

            return $this->createToken($user,$data['device_name']);
        }

        if (User::where('email',$email)->exists()) {
            throw ValidationException::withMessages([
                'email' => [__('messages.account_exists')],
            ]);
        }

        $user = User::create([
            'name' => mb_substr($payload['name'] ?? 'مستخدم Google',0,255),
            'email' => $email,
            'google_id' => $googleId,
            'password' => null,
        ]);

        $googleOwnsEmail = str_ends_with($email,'@gmail.com') || !empty($payload['hd']);

        if ($googleOwnsEmail) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return $this->createToken($user,$data['device_name']);
    }

    public function logout(User $user): void
    {
        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }
    }

    private function createToken(User $user,string $deviceName): array
    {
        $token = $user->createToken($deviceName)->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
            'token_type' => 'Bearer',
        ];
    }
}
