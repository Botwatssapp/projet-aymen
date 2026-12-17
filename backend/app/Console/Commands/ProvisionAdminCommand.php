<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domains\Auth\Models\Role;
use App\Domains\Users\Models\User;
use App\Domains\Users\Models\UserProfile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class ProvisionAdminCommand extends Command
{
    protected $signature = 'aurous:provision-admin
                            {--email= : Email de l’administrateur}
                            {--password= : Mot de passe (sinon invite interactive)}';

    protected $description = 'Crée ou met à jour le compte administrateur unique (rôle admin uniquement).';

    public function handle(): int
    {
        $email = $this->option('email') ?? $this->ask('Email administrateur');

        $validator = Validator::make(['email' => $email], [
            'email' => ['required', 'email:rfc'],
        ]);

        if ($validator->fails()) {
            $this->error('Email invalide.');

            return self::FAILURE;
        }

        $email = strtolower(trim((string) $email));

        $existing = User::where('email', $email)->first();

        if ($existing !== null && ! $existing->isAdmin() && $existing->hasRole(Role::CUSTOMER)) {
            $this->error('Un compte client existe déjà avec cet email. Aucune promotion automatique vers admin.');

            return self::FAILURE;
        }

        $password = $this->option('password') ?? $this->secret('Mot de passe administrateur');

        if (! is_string($password) || $password === '') {
            $this->error('Mot de passe requis.');

            return self::FAILURE;
        }

        $passwordValidator = Validator::make(
            ['password' => $password],
            ['password' => ['required', Password::min(12)->letters()->numbers()->symbols()]],
        );

        if ($passwordValidator->fails()) {
            $this->error('Mot de passe trop faible (min. 12 caractères, lettres, chiffres, symbole).');

            return self::FAILURE;
        }

        $adminRole = Role::where('slug', Role::ADMIN)->first();

        if ($adminRole === null) {
            $this->error('Rôle admin introuvable. Exécutez d’abord les migrations et RolesSeeder.');

            return self::FAILURE;
        }

        try {
            $user = DB::transaction(function () use ($email, $existing, $password, $adminRole): User {
                $user = User::updateOrCreate(
                    ['email' => $email],
                    [
                        'first_name' => $existing?->first_name ?? 'Admin',
                        'last_name' => $existing?->last_name ?? 'AUROUS',
                        'phone' => $existing?->phone,
                        'locale' => $existing?->locale ?? config('app.locale', 'fr'),
                        'password' => Hash::make($password),
                        'is_active' => true,
                    ],
                );

                $user->forceFill(['email_verified_at' => now()])->save();

                UserProfile::firstOrCreate(
                    ['user_id' => $user->getKey()],
                    ['newsletter_opt_in' => false],
                );

                $user->roles()->sync([$adminRole->getKey()]);
                $user->tokens()->delete();

                return $user->fresh(['roles']);
            });
        } catch (\Throwable $e) {
            $this->error('Provisionnement interrompu : '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Compte administrateur provisionné : '.$email);
        $this->line('Identifiant interne : '.$user->uuid);
        $this->warn('Conservez le mot de passe hors des journaux et changez-le après la première connexion.');

        return self::SUCCESS;
    }
}