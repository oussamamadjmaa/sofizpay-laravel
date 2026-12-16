<?php

declare(strict_types=1);

namespace OussamaMadjmaa\SofizPay\DTOs;

use OussamaMadjmaa\SofizPay\Enums\BillPaymentOperator;

/**
 * Data required to pay a bill through SofizPay.
 */
final class BillPaymentDTO
{
    public function __construct(
        public readonly float $amount,
        public readonly BillPaymentOperator $operator,
        public readonly string $bill,
        public ?string $offer = null,

        // Sonelgaz
        public readonly ?string $ebb = null,

        // ADE
        public readonly ?string $cPaiement = null,

        // AT / SEAAL
        public readonly ?string $phone = null,
        public readonly ?string $memo = null,

    ) {
        if (empty($offer)) {
            $this->offer = $this->operator === BillPaymentOperator::SEAAL
            ? 'SEAAL'
            : $this->operator->value;
        }
    }

    /**
     * Create DTO from request data.
     *
     * @param array{
     *     amount: float,
     *     operator: string|BillPaymentOperator,
     *     offer?: string,
     *     bill: string,
     *     ebb?: string,
     *     cPaiement?: string,
     *     c_paiement?: string,
     *     phone?: string,
     *     memo?: string
     * } $data
     */
    public static function fromArray(array $data): self
    {
        $operator = $data['operator'];

        if (! $operator instanceof BillPaymentOperator) {
            $operator = BillPaymentOperator::from($operator);
        }

        return new self(
            amount: $data['amount'],
            operator: $operator,
            offer: $data['offer'] ?? null,
            bill: $data['bill'],
            ebb: $data['ebb'] ?? null,
            cPaiement: $data['cPaiement'] ?? $data['c_paiement'] ?? null,
            phone: $data['phone'] ?? null,
            memo: $data['memo'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'amount' => $this->amount,
            'operator' => $this->operator->value,
            'bill' => $this->bill,
            'ebb' => $this->ebb,
            'c_paiement' => $this->cPaiement,
            'phone' => $this->phone,
            'memo' => $this->memo ?? (
                in_array($this->operator, [BillPaymentOperator::ALGERIE_TELECOM, BillPaymentOperator::SEAAL], true)
                    ? '00:'.$this->bill
                    : null
            ),
            'montant' => $this->operator === BillPaymentOperator::ALGERIE_TELECOM
                ? $this->amount
                : null,
            'offer' => $this->offer,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
