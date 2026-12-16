<?php

declare(strict_types=1);

namespace OussamaMadjmaa\SofizPay;

use OussamaMadjmaa\SofizPay\Client\HttpClient;
use OussamaMadjmaa\SofizPay\Endpoints\CIBTransaction;
use OussamaMadjmaa\SofizPay\Endpoints\EPay;
use OussamaMadjmaa\SofizPay\Endpoints\ServiceOperation;

/**
 * Entry point for SofizPay CIB transactions, EPay, and service operations.
 */
final class SofizPay
{
    protected HttpClient $httpClient;

    public function __construct(protected ?string $encryptedSK = null, protected ?bool $sandbox = null)
    {
        $this->encryptedSK = $encryptedSK ?? ((string) config('sofizpay.encrypted_sk', ''));
        $this->sandbox = $sandbox ?? ((bool) config('sofizpay.sandbox', true));

        $this->httpClient = new HttpClient($this->sandbox);
    }

    public function cibTransaction(): CIBTransaction
    {
        return new CIBTransaction($this->httpClient);
    }

    public function serviceOperation(): ServiceOperation
    {
        return new ServiceOperation($this->httpClient, $this->encryptedSK);
    }

    public function ePay(): EPay
    {
        return new EPay($this->httpClient, $this->encryptedSK);
    }

    public function isSandbox(): bool
    {
        return $this->sandbox;
    }

    public function setEncryptedSK(string $encryptedSK): self
    {
        $this->encryptedSK = $encryptedSK;

        return $this;
    }

    public function setSandbox(bool $sandbox): self
    {
        $this->sandbox = $sandbox;
        $this->httpClient = new HttpClient($sandbox);

        return $this;
    }
}
