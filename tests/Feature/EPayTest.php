<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use OussamaMadjmaa\SofizPay\Enums\BillPaymentLookupService;
use OussamaMadjmaa\SofizPay\SofizPay;

it('fetches Idoom through its dedicated route and preserves its response shape', function () {
    Http::fake([
        'https://epay.sofizpay.com/api/operations/fetch/idoom/' => [
            'numFact' => '',
            'montant' => '645.00',
            'ncli' => 'opaque-id-token',
            'nd' => '021000000',
        ],
    ]);
    $sofizpay = new SofizPay;
    $sofizpay->setEncryptedSK('test_encrypted_secret_key');

    $response = $sofizpay->ePay()->fetch(BillPaymentLookupService::IDOOM, ['nd' => '021000000']);

    expect($response)->toBe([
        'numFact' => '',
        'montant' => '645.00',
        'ncli' => 'opaque-id-token',
        'nd' => '021000000',
    ]);

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/operations/fetch/idoom/')
        && $request->data()['nd'] === '021000000'
        && $request->data()['encrypted_sk'] !== 'test_encrypted_secret_key');
});

it('returns undocumented Idoom no-bill responses without normalizing them', function () {
    $payload = ['message' => 'No invoice found', 'code' => 'NOT_FOUND'];
    Http::fake([
        'https://epay.sofizpay.com/api/operations/fetch/idoom/' => $payload,
    ]);
    $sofizpay = new SofizPay;
    $sofizpay->setEncryptedSK('test_encrypted_secret_key');

    expect($sofizpay->ePay()->fetch(BillPaymentLookupService::IDOOM, ['nd' => '021000000']))
        ->toBe($payload);
});

it('routes standard bill lookups to each provider endpoint', function () {
    Http::fake([
        'https://epay.sofizpay.com/api/operations/fetch/sonelgaz/' => [
            'bills' => [['bill_number' => '000000000000', 'amount' => 1500.00]],
            'customer_num' => '00000000000',
        ],
        'https://epay.sofizpay.com/api/operations/fetch/ade/' => [
            'bills' => [['bill_number' => '0000000000', 'amount' => 2500.00]],
        ],
        'https://epay.sofizpay.com/api/operations/fetch/seaal/' => [
            'bills' => [['bill_number' => '00000000', 'amount' => 1800.00]],
        ],
    ]);
    $sofizpay = new SofizPay;
    $sofizpay->setEncryptedSK('test_encrypted_secret_key');

    $epay = $sofizpay->ePay();
    $sonelgaz = $epay->fetch(BillPaymentLookupService::SONELGAZ, [
        'customer_num' => '00000000000',
        'bill_number' => '000000000000',
        'ebb' => '000',
    ]);
    $ade = $epay->fetch(BillPaymentLookupService::ADE, ['c_paiement' => '0000000000']);
    $seaal = $epay->fetch(BillPaymentLookupService::SEAAL, ['customer_num' => '00000000']);

    expect($sonelgaz)->toBe([
        'bills' => [['bill_number' => '000000000000', 'amount' => 1500]],
        'customer_num' => '00000000000',
    ]);
    expect($ade)->toBe([
        'bills' => [['bill_number' => '0000000000', 'amount' => 2500]],
    ]);
    expect($seaal)->toBe([
        'bills' => [['bill_number' => '00000000', 'amount' => 1800]],
    ]);

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/operations/fetch/sonelgaz/')
        && $request->data()['customer_num'] === '00000000000'
        && $request->data()['bill_number'] === '000000000000'
        && $request->data()['ebb'] === '000');
    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/operations/fetch/ade/')
        && $request->data()['c_paiement'] === '0000000000');
    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/operations/fetch/seaal/')
        && $request->data()['customer_num'] === '00000000');
});

it('saves bill metadata and returns the undocumented response body as an array', function () {
    Http::fake([
        'https://epay.sofizpay.com/api/operations/facture-data/' => [
            'status' => 'success',
            'reference' => 'saved-reference',
        ],
    ]);
    $sofizpay = new SofizPay;
    $sofizpay->setEncryptedSK('test_encrypted_secret_key');

    $response = $sofizpay->ePay()->saveBillPaymentData([
        'facture_number' => '000000000000',
        'bill_number' => '000000000000',
        'ebb' => '000',
        'customer_number' => '00000000000',
        'provider_specific_field' => 'preserved',
    ]);

    expect($response)->toBe([
        'status' => 'success',
        'reference' => 'saved-reference',
    ]);

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/operations/facture-data/')
        && $request->data()['bill_number'] === '000000000000'
        && $request->data()['customer_number'] === '00000000000'
        && $request->data()['provider_specific_field'] === 'preserved'
        && $request->data()['encrypted_sk'] !== 'test_encrypted_secret_key');
});

it('rejects EPay requests when the configured secret key is empty', function () {
    $sofizpay = new SofizPay;
    $sofizpay->setEncryptedSK('');

    expect(fn () => $sofizpay->ePay()->fetch(BillPaymentLookupService::IDOOM, ['nd' => '021000000']))
        ->toThrow(InvalidArgumentException::class);
});
