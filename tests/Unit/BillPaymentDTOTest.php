<?php

use OussamaMadjmaa\SofizPay\DTOs\BillPaymentDTO;
use OussamaMadjmaa\SofizPay\Enums\BillPaymentOperator;

it('serialises the operator to its scalar value and includes the offer', function () {
    $dto = new BillPaymentDTO(
        amount: 3200,
        operator: BillPaymentOperator::SONELGAZ,
        bill: '123456789012',
        customerId: '00458712',
    );

    expect($dto->toArray())->toBe([
        'amount' => (float) 3200,
        'operator' => 'sonelgaz',
        'bill' => '123456789012',
        'customerId' => '00458712',
        'offer' => 'sonelgaz',
    ]);
});

it('sets offer from the operator automatically', function () {
    $dto = new BillPaymentDTO(
        amount: 1000,
        operator: BillPaymentOperator::ADE,
        bill: '000111222',
    );

    expect($dto->offer)->toBe('ade');
});

it('includes the Algérie Télécom settlement fields', function () {
    $dto = new BillPaymentDTO(
        amount: 645,
        operator: BillPaymentOperator::ALGERIE_TELECOM,
        bill: '021000000',
        phone: '021000000',
    );

    expect($dto->toArray())->toBe([
        'amount' => 645.0,
        'operator' => 'AT',
        'bill' => '021000000',
        'phone' => '021000000',
        'bill_number' => '021000000',
        'memo' => '00:021000000',
        'montant' => 645.0,
        'offer' => 'AT',
    ]);
});

it('includes the ADE and SEAAL payment fields when supplied', function () {
    $ade = new BillPaymentDTO(
        amount: 2500,
        operator: BillPaymentOperator::ADE,
        bill: '0000000000',
        customerId: '0000000000',
        cPaiement: '0000000000',
    );
    $seaal = new BillPaymentDTO(
        amount: 1800,
        operator: BillPaymentOperator::SEAAL,
        bill: '00000000',
        phone: '00000000',
    );

    expect($ade->toArray())->toMatchArray([
        'c_paiement' => '0000000000',
    ]);
    expect($seaal->toArray())->toMatchArray([
        'operator' => 'seaal',
        'offer' => 'SEAAL',
        'phone' => '00000000',
        'memo' => '00:00000000',
    ]);
});

it('accepts the documented c_paiement key in input arrays', function () {
    $dto = BillPaymentDTO::fromArray([
        'amount' => 2500,
        'operator' => 'ade',
        'bill' => '0000000000',
        'c_paiement' => '0000000000',
    ]);

    expect($dto->toArray()['c_paiement'])->toBe('0000000000');
});
