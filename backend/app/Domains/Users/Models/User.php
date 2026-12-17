<?php

declare(strict_types=1);

namespace App\Domains\Users\Models;

use App\Domains\Auth\Models\Permission;
use App\Domains\Auth\Models\Role;
use App\Domains\Cart\Models\Cart;
use App\Domains\Cart\Models\Wishlist;
use App\Domains\Notifications\Notifications\ResetPasswordNotification;
use App\Domains\Orders\Models\Order;
use App\Domains\Reviews\Models\Review;
use App\Support\Concerns\HasUuid;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use HasUuid;
    use Notifiable;
    use SoftDeletes;

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'locale',
        'password',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }

    // --- Relations ---------------------------------------------------------

    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function defaultAddress(): HasOne
    {
        return $this->hasOne(Address::class)->where('is_default', true);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function carts(): HasMany
    {
        return $this->hasMany(Cart::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    // --- Attributs dérivés -------------------------------------------------

    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => trim(($this->first_name ?? '').' '.($this->last_name ?? '')));
    }

    // --- Rôles & permissions ----------------------------------------------

    /**
     * @param  string|list<string>  $roles
     */
    public function hasRole(string|array $roles): bool
    {
        $slugs = $this->roles->pluck('slug');

        foreach ((array) $roles as $role) {
            if ($slugs->contains($role)) {
                return true;
            }
        }

        return false;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::ADMIN);
    }

    public function isManager(): bool
    {
        return $this->hasRole(Role::MANAGER);
    }

    /**
     * Accès au back-office : admin (complet) ou gestionnaire avec au moins une permission.
     */
    public function canAccessBackoffice(): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->isManager() && $this->permissions()->isNotEmpty()) {
            return true;
        }

        return false;
    }

    /**
     * Permissions effectives : union des permissions de tous les rôles.
     *
     * @return Collection<int, Permission>
     */
    public function permissions(): Collection
    {
        return $this->roles->loadMissing('permissions')
            ->flatMap(fn (Role $role) => $role->permissions)
            ->unique('id')
            ->values();
    }

    public function hasPermission(string $permission): bool
    {
        // L'admin dispose implicitement de toutes les permissions.
        return $this->isAdmin() || $this->permissions()->contains('slug', $permission);
    }

    public function assignRole(Role|string $role): void
    {
        $model = $role instanceof Role ? $role : Role::where('slug', $role)->firstOrFail();

        $this->roles()->syncWithoutDetaching([$model->getKey()]);
        $this->unsetRelation('roles');
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token, $this->email));
    }
}
