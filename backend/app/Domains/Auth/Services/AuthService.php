<?php

declare(strict_types=1);

namespace App\Domains\Auth\Services;

use App\Domains\Auth\Models\Role;
use App\Domains\Cart\Services\CartService;
use App\Domains\Users\Models\User;
use App\Domains\Users\Models\UserProfile;
use App\Support\Exceptions\DomainException;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthService
{
    public function __construct(private readonly CartService $carts) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{user: User, token: string}
     */
    public function register(array $data, ?string $guestCartToken = null): array
    {
        $user = DB::transaction(function () use ($data): User {
            $user = User::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => strtolower(trim($data['email'])),
                'phone' => $data['phone'] ?? null,
                'locale' => $data['locale'] ?? config('app.locale'),
                'password' => $data['password'],
                'is_active' => true,
            ]);

            UserProfile::create([
                'user_id' => $user->getKey(),
                'newsletter_opt_in' => (bool) ($data['newsletter_opt_in'] ?? false),
            ]);

            $customerRole = Role::where('slug', Role::CUSTOMER)->first();

            if ($customerRole !== null) {
                $user->roles()->sync([$customerRole->getKey()]);
            }

            return $user;
        });

        event(new Registered($user));

        // Le panier invité suit l'utilisateur après inscription.
        if ($guestCartToken !== null && trim($guestCartToken) !== '') {
            $this->carts->mergeGuestCartForUser($user, $guestCartToken);
        }

        return [
            'user' => $user->load(['roles', 'profile']),
            'token' => $this->issueToken($user, $data['device_name'] ?? 'web'),
        ];
    }

    /**
     * @param  array<string, mixed>  $credentials
     * @return array{user: User, token: string}
     */
    public function login(array $credentials, ?string $guestCartToken = null): array
    {
        $user = User::where('email', strtolower(trim($credentials['email'])))->first();

        if ($user === null || ! password_verify($credentials['password'], $user->password)) {
            // Message volontairement générique pour ne pas révéler l'existence du compte.
            throw ValidationException::withMessages([
                'email' => ['Ces identifiants ne correspondent à aucun compte.'],
            ]);
        }

        if (! $user->is_active) {
            throw new DomainException('Ce compte est désactivé.', 403, 'ACCOUNT_DISABLED');
        }

        $user->forceFill(['last_login_at' => now()])->save();

        if ($guestCartToken !== null && trim($guestCartToken) !== '') {
            $this->carts->mergeGuestCartForUser($user, $guestCartToken);
        }

        return [
            'user' => $user->load(['roles', 'profile']),
            'token' => $this->issueToken($user, $credentials['device_name'] ?? 'web'),
        ];
    }

    public function logout(User $user, bool $allDevices = false, ?string $bearerToken = null): void
    {
        if ($allDevices) {
            $user->tokens()->delete();

            return;
        }

        $token = $user->currentAccessToken();

        if ($token !== null && method_exists($token, 'delete')) {
            $token->delete();

            return;
        }

        if ($bearerToken !== null && trim($bearerToken) !== '') {
            $accessToken = PersonalAccessToken::findToken($bearerToken);

            if ($accessToken !== null && (int) $accessToken->tokenable_id === (int) $user->getKey()) {
                $accessToken->delete();
            }
        }
    }

    public function sendResetLink(string $email): string
    {
        $status = Password::sendResetLink(['email' => strtolower(trim($email))]);

        // On renvoie toujours un statut neutre : pas d'énumération d'emails.
        return $status;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function resetPassword(array $data): string
    {
        $status = Password::reset([
            'email' => strtolower(trim($data['email'])),
            'password' => $data['password'],
            'password_confirmation' => $data['password_confirmation'] ?? $data['password'],
            'token' => $data['token'],
        ], function (User $user, string $password): void {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();

            // Invalide toutes les sessions API après changement de mot de passe.
            $user->tokens()->delete();
        });

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages([
                'token' => ['Ce lien de réinitialisation est invalide ou expiré.'],
            ]);
        }

        return $status;
    }

    private function issueToken(User $user, string $deviceName): string
    {
        return $user->createToken($deviceName, ['*'], now()->addDays(30))->plainTextToken;
    }
}
