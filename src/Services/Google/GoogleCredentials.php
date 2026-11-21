<?php

namespace App\Services\Google;

use App\Repository\VariablesRepository;

class GoogleCredentials
{
    private string $accessTokenName = 'GoogleCredentialsAccessToken';
    private string $refreshTokenName = 'GoogleCredentialsRefreshToken';
    private string $expires = 'GoogleCredentialsExpires';

    public function __construct(private readonly VariablesRepository $variablesRepository)
    {
    }

    public function getAccessToken(): ?string
    {
        return $this->variablesRepository->findByName($this->accessTokenName)->getValue();
    }

    public function setAccessToken(string $accessToken, bool $persistImmediately = true): void
    {
        $this->variablesRepository->setByName($this->accessTokenName, $accessToken, $persistImmediately);
    }

    public function getRefreshToken(): ?string
    {
        return $this->variablesRepository->findByName($this->refreshTokenName)->getValue();
    }

    public function hasRefreshToken(): bool
    {
        $refreshToken = $this->getRefreshToken();

        return $refreshToken !== null && $refreshToken !== '';
    }

    public function setRefreshToken(string $refreshToken, bool $persistImmediately = true): void
    {
        $this->variablesRepository->setByName($this->refreshTokenName, $refreshToken, $persistImmediately);
    }

    public function getExpires(): int
    {
        $value = $this->variablesRepository->findByName($this->expires)->getValue();

        return $value !== null && $value !== '' ? (int) $value : time() - 10;
    }

    public function isExpired(int $bufferSeconds = 300): bool
    {
        return ($this->getExpires() - $bufferSeconds) <= time();
    }

    public function setExpires(int $expires, bool $persistImmediately = true): void
    {
        $this->variablesRepository->setByName($this->expires, (string) $expires, $persistImmediately);
    }

    public function persist(): void
    {
        $this->variablesRepository->flush();
    }
}
