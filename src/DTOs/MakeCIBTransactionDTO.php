<?php

declare(strict_types=1);

namespace OussamaMadjmaa\SofizPay\DTOs;

use Illuminate\Support\Str;

/**
 * Data required to create a CIB transaction.
 */
final class MakeCIBTransactionDTO
{
    public function __construct(
        public readonly float $amount,
        public readonly string $fullName,
        public readonly string $phone,
        public readonly string $email,
        public readonly ?string $returnUrl = null,
        public readonly ?string $webhookUrl = null,
        public readonly ?string $invoiceId = null,
        public readonly ?string $memo = null,
        public readonly ?string $language = null,
        public readonly string $redirect = 'no',
        public readonly bool $keepReturnUrl = false,
        public readonly ?string $account = null,
    ) {
        if (!is_null($this->memo)) {
            $this->memo = Str::of($this->memo)->limit(28)->toString();
        }
    }

    /**
     * Create DTO from request data.
     *
     * @param array{
     *     amount: float,
     *     full_name: string,
     *     phone: string,
     *     email: string,
     *     return_url: string,
     *     webhook_url: string,
     *     invoice_id: string,
     *     language: string,
     *     memo: string,
     *     redirect: string,
     *     keep_return_url: bool
     * } $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            account: $data['account'] ?? null,
            amount: $data['amount'],
            fullName: $data['full_name'],
            phone: $data['phone'],
            email: $data['email'],
            returnUrl: $data['return_url'] ?? null,
            webhookUrl: $data['webhook_url'] ?? null,
            invoiceId: $data['invoice_id'] ?? null,
            language: $data['language'] ?? null,
            memo: $data['memo'] ?? null,
            redirect: $data['redirect'] ?? 'no',
            keepReturnUrl: $data['keep_return_url'] ?? false
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'account' => $this->account,
            'amount' => $this->amount,
            'full_name' => $this->fullName,
            'phone' => $this->phone,
            'email' => $this->email,
            'return_url' => $this->returnUrl,
            'webhook_url' => $this->webhookUrl,
            'invoice_id' => $this->invoiceId,
            'language' => $this->language,
            'memo' => $this->memo,
            'redirect' => $this->redirect,
            'keep_return_url' => $this->keepReturnUrl,
        ], fn ($value) => !is_null($value));
    }
}
