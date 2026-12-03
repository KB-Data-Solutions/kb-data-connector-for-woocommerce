<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Api;

use DateTimeImmutable;
use KBDataSolutions\Sdk\Authentication\AccessToken;
use KBDataSolutions\Sdk\Authentication\Scope;
use KBDataSolutions\Sdk\Authentication\TokenCache;
use MinoxWooCommerce\Security\CredentialCipher;

final readonly class TransientTokenCache implements TokenCache
{
    private const string PREFIX = 'minox_wc_token_';

    private string $key;

    public function __construct(string $baseUri, string $clientId, string $clientSecret)
    {
        $this->key = self::PREFIX.substr(hash('sha256', $baseUri.'|'.$clientId.'|'.$clientSecret), 0, 32);
    }

    public function get(): ?AccessToken
    {
        $stored = get_transient($this->key);

        if (!is_array($stored) || !is_string($stored['token'] ?? null) || !is_int($stored['expires_at'] ?? null) || !is_array($stored['scopes'] ?? null)) {
            return null;
        }

        $token = CredentialCipher::decrypt($stored['token']);

        if ($token === '') {
            return null;
        }

        $scopes = [];

        foreach ($stored['scopes'] as $value) {
            $scope = is_string($value) ? Scope::tryFrom($value) : null;

            if ($scope !== null) {
                $scopes[] = $scope;
            }
        }

        return new AccessToken($token, new DateTimeImmutable('@'.$stored['expires_at']), $scopes);
    }

    public function set(AccessToken $token): void
    {
        $lifetime = $token->expiresAt->getTimestamp() - time();

        if ($lifetime <= 0) {
            return;
        }

        set_transient($this->key, [
            'token' => CredentialCipher::encrypt($token->token),
            'expires_at' => $token->expiresAt->getTimestamp(),
            'scopes' => array_map(static fn (Scope $scope): string => $scope->value, $token->scopes),
        ], $lifetime);
    }

    public function clear(): void
    {
        delete_transient($this->key);
    }
}
