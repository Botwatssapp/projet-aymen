<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Returns\Services\ReturnDeliveryWindowEligibility;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

final class StorefrontPolicyController
{
    public function __invoke(ReturnDeliveryWindowEligibility $window): JsonResponse
    {
        $days = $window->windowDays();

        return ApiResponse::success([
            'returns' => [
                'operational_window_days' => $days,
                'operational_window_description' => sprintf(
                    'Demande de retour via le compte client : %d jours calendaires après la date de livraison enregistrée.',
                    $days
                ),
                'legal_notice' => 'LEGAL_APPROVAL_REQUIRED',
                'legal_notice_hint' => 'Les textes légaux publics (garantie commerciale, délais affichés) sont distincts de cette fenêtre opérationnelle et nécessitent validation juridique.',
            ],
        ]);
    }
}