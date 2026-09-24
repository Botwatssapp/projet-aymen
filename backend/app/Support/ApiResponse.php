<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Pagination\CursorPaginator;

/**
 * Enveloppe JSON unique pour toute l'API AUROUS.
 *
 * Succès : {success: true, data: mixed, message: string|null}
 * Erreur  : {success: false, message: string, errors: array}
 */
final class ApiResponse
{
    public static function success(
        mixed $data = null,
        ?string $message = null,
        int $status = 200,
        array $extra = [],
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'data' => self::resolveData($data),
            'message' => $message,
            ...$extra,
        ], $status);
    }

    public static function created(mixed $data = null, ?string $message = null): JsonResponse
    {
        return self::success($data, $message, 201);
    }

    public static function message(string $message, int $status = 200): JsonResponse
    {
        return self::success(null, $message, $status);
    }

    public static function noContent(): JsonResponse
    {
        return response()->json(null, 204);
    }

    public static function error(
        string $message,
        int $status = 400,
        array $errors = [],
        ?string $code = null,
    ): JsonResponse {
        $body = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== []) {
            $body['errors'] = $errors;
        }

        if ($code !== null) {
            $body['code'] = $code;
        }

        return response()->json($body, $status);
    }

    /**
     * Réponse paginée : les métadonnées de pagination sont sorties de "data"
     * afin que le front consomme toujours une liste simple.
     *
     * @param  class-string<JsonResource>|null  $resource
     */
    public static function paginated(
        AbstractPaginator|CursorPaginator $paginator,
        ?string $resource = null,
        ?string $message = null,
    ): JsonResponse {
        $items = $paginator->getCollection();

        $data = $resource !== null
            ? $resource::collection($items)->resolve()
            : $items->toArray();

        $extra = ['meta' => self::paginationMeta($paginator)];

        return self::success($data, $message, 200, $extra);
    }

    private static function paginationMeta(AbstractPaginator|CursorPaginator $paginator): array
    {
        if ($paginator instanceof CursorPaginator) {
            return [
                'per_page' => $paginator->perPage(),
                'next_cursor' => $paginator->nextCursor()?->encode(),
                'prev_cursor' => $paginator->previousCursor()?->encode(),
                'has_more' => $paginator->hasMorePages(),
            ];
        }

        $meta = [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
            'has_more' => $paginator->hasMorePages(),
        ];

        if (method_exists($paginator, 'total')) {
            $meta['total'] = $paginator->total();
            $meta['last_page'] = $paginator->lastPage();
        }

        return $meta;
    }

    private static function resolveData(mixed $data): mixed
    {
        return match (true) {
            $data instanceof JsonResource => $data->resolve(),
            $data instanceof Arrayable => $data->toArray(),
            default => $data,
        };
    }
}
