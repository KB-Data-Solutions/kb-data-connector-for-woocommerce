<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Api;

use KBDataSolutions\Sdk\Authentication\Credentials;
use KBDataSolutions\Sdk\Authentication\OAuthClientCredentialsAuthenticator;
use KBDataSolutions\Sdk\Authentication\Scope;
use KBDataSolutions\Sdk\Client;
use KBDataSolutions\Sdk\Http\DiscoveryTransportFactory;
use KBDataSolutions\Sdk\Http\Transport;
use KBDataSolutions\Sdk\Support\SystemClock;

final class ClientFactory
{
    public static function make(string $baseUri, string $clientId, string $clientSecret, string $platform, ?Transport $transport = null): Client
    {
        $transport = new BusyAwareTransport($transport ?? DiscoveryTransportFactory::create($baseUri));
        $authenticator = new OAuthClientCredentialsAuthenticator(
            $transport,
            new Credentials($clientId, $clientSecret),
            new TransientTokenCache($baseUri, $clientId, $clientSecret),
            new SystemClock(),
            [Scope::DebtorsWrite, Scope::InvoicesWrite, Scope::DebtorsRead, Scope::InvoicesRead],
        );

        return Client::create(
            clientId: $clientId,
            clientSecret: $clientSecret,
            baseUri: $baseUri,
            platform: $platform,
            transport: $transport,
            authenticator: $authenticator,
        );
    }
}
