<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Api;

use KBDataSolutions\Sdk\Exception\RateLimitException;
use KBDataSolutions\Sdk\Http\Transport;
use KBDataSolutions\Sdk\Http\TransportRequest;
use KBDataSolutions\Sdk\Http\TransportResponse;

final readonly class BusyAwareTransport implements Transport
{
    private const string TOKEN_PATH = '/oauth/token';
    private const int DEFAULT_WAIT_SECONDS = 60;

    public function __construct(private Transport $transport)
    {
    }

    public function send(TransportRequest $request): TransportResponse
    {
        $response = $this->transport->send($request);

        if ($request->path !== self::TOKEN_PATH || ($response->statusCode !== 429 && $response->statusCode < 500)) {
            return $response;
        }

        $retryAfter = (int) ($response->header('Retry-After') ?? 0);

        throw new RateLimitException(
            sprintf('KB Data could not hand out access right now (HTTP %d).', $response->statusCode),
            $retryAfter > 0 ? $retryAfter : self::DEFAULT_WAIT_SECONDS,
            $response->requestId(),
        );
    }
}
