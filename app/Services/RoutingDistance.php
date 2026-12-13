<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/** Internal routing boundary. No external transport until provider approval. */
class RoutingDistance
{
    public function metres(array $origin, array $destination): int
    {
        try {
            $metres = $this->routeMetres($origin, $destination);
        } catch (ConnectionException $exception) {
            throw new ServiceUnavailableHttpException(null, 'Dịch vụ định tuyến hết thời gian chờ.', $exception);
        }
        if ($metres === null || $metres < 0) {
            throw new ServiceUnavailableHttpException(null, 'Chưa xác định được đường đi.');
        }

        return $metres;
    }

    protected function routeMetres(array $origin, array $destination): ?int
    {
        return null;
    }
}
