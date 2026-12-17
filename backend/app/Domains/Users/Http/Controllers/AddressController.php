<?php

declare(strict_types=1);

namespace App\Domains\Users\Http\Controllers;

use App\Domains\Users\Http\Requests\StoreAddressRequest;
use App\Domains\Users\Http\Resources\AddressResource;
use App\Domains\Users\Models\Address;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController
{
    public function index(Request $request): JsonResponse
    {
        $addresses = $request->user()->addresses()->orderByDesc('is_default')->get();

        return ApiResponse::success(AddressResource::collection($addresses));
    }

    public function defaultAddress(Request $request): JsonResponse
    {
        $address = $request->user()
            ->addresses()
            ->orderByDesc('is_default')
            ->orderByDesc('updated_at')
            ->first();

        if ($address === null) {
            return ApiResponse::error('Aucune adresse enregistrée.', 404, [], 'ADDRESS_NOT_FOUND');
        }

        return ApiResponse::success(new AddressResource($address));
    }

    public function makeDefault(Request $request, string $uuid): JsonResponse
    {
        if (! $request->user()->addresses()->where('uuid', $uuid)->exists()) {
            return ApiResponse::error('Accès refusé.', 403, [], 'FORBIDDEN');
        }

        $address = $this->find($request, $uuid);

        DB::transaction(function () use ($address): void {
            $address->update(['is_default' => true]);
            $this->ensureSingleDefault($address);
        });

        return ApiResponse::success(new AddressResource($address->refresh()), 'Adresse par défaut mise à jour.');
    }

    public function store(StoreAddressRequest $request): JsonResponse
    {
        $address = DB::transaction(function () use ($request): Address {
            $data = $request->validated();

            if (! $request->user()->addresses()->exists() && ! array_key_exists('is_default', $data)) {
                $data['is_default'] = true;
            }

            $address = $request->user()->addresses()->create($data);
            $this->ensureSingleDefault($address);

            return $address;
        });

        return ApiResponse::created(new AddressResource($address), 'Adresse enregistrée.');
    }

    public function update(StoreAddressRequest $request, string $uuid): JsonResponse
    {
        if (! $request->user()->addresses()->where('uuid', $uuid)->exists()) {
            return ApiResponse::error('Accès refusé.', 403, [], 'FORBIDDEN');
        }

        $address = $this->find($request, $uuid);

        DB::transaction(function () use ($address, $request): void {
            $address->update($request->validated());
            $this->ensureSingleDefault($address);
        });

        return ApiResponse::success(new AddressResource($address->refresh()), 'Adresse mise à jour.');
    }

    public function destroy(Request $request, string $uuid): JsonResponse
    {
        if (! $request->user()->addresses()->where('uuid', $uuid)->exists()) {
            return ApiResponse::error('Accès refusé.', 403, [], 'FORBIDDEN');
        }

        $address = $this->find($request, $uuid);
        $wasDefault = $address->is_default;
        $userId = (int) $address->user_id;

        DB::transaction(function () use ($address, $wasDefault, $userId): void {
            $address->delete();

            if (! $wasDefault) {
                return;
            }

            $next = Address::query()
                ->where('user_id', $userId)
                ->orderByDesc('updated_at')
                ->first();

            if ($next !== null) {
                $next->update(['is_default' => true]);
            }
        });

        return ApiResponse::message('Adresse supprimée.');
    }

    private function find(Request $request, string $uuid): Address
    {
        return $request->user()->addresses()->where('uuid', $uuid)->firstOrFail();
    }

    /** Une seule adresse par défaut par utilisateur. */
    private function ensureSingleDefault(Address $address): void
    {
        if (! $address->is_default) {
            return;
        }

        Address::where('user_id', $address->user_id)
            ->whereKeyNot($address->getKey())
            ->update(['is_default' => false]);
    }
}
