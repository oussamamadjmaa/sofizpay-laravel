# Service operations

Resolve the service-operation endpoint with `app(SofizPay::class)->serviceOperation()`.

## Phone recharge

```php
use OussamaMadjmaa\SofizPay\DTOs\PhoneRechargeDTO;

$response = $serviceOperation->performPhoneRecharge(
    new PhoneRechargeDTO(phone: '0555123456', amount: 500, offer: 'prepaid'),
);
```

The operator is inferred from the first two digits: `05` for Ooredoo, `06` for Mobilis, and `07` for Djezzy.

## Internet recharge

```php
use OussamaMadjmaa\SofizPay\DTOs\InternetRechargeDTO;

$response = $serviceOperation->performInternetRecharge(
    new InternetRechargeDTO(phone: '021123456', amount: 2000),
);
```

The operator defaults to `idoom`. Without an explicit offer, a nine-character phone value produces `IDOOM ADSL {amount}`; any other length produces `IDOOM 4G {amount}`.

## Game recharge

The catalog contains more products than the built-in enum cases. Pass the operator
code and offer returned by the product search directly; `GameRechargeDTO` accepts
either a `GameRechargeOperator` case or a catalog operator string.

```php
use OussamaMadjmaa\SofizPay\DTOs\GameRechargeDTO;
use OussamaMadjmaa\SofizPay\Enums\GameRechargeOperator;

$response = $serviceOperation->performGameRecharge(
    new GameRechargeDTO(1000, GameRechargeOperator::FREEFIRE, 'player-1234', '110'),
);
```

```php
use UnexpectedValueException;

$products = $serviceOperation->getProducts(search: 'PUBG');

if ($products->products === []) {
    throw new UnexpectedValueException('No matching game products were returned.');
}

$package = $products->products[0];

if (! isset($package['operator'], $package['offer'], $package['price'])) {
    throw new UnexpectedValueException('The selected product is missing recharge details.');
}

$response = $serviceOperation->performGameRecharge(
    new GameRechargeDTO((float) $package['price'], $package['operator'], 'player-1234', $package['offer']),
);
```

Products without a search term may contain only a `name`. Search results can also
include `price`, `operator`, and `offer`.

## Bill payment

```php
use OussamaMadjmaa\SofizPay\DTOs\BillPaymentDTO;
use OussamaMadjmaa\SofizPay\Enums\BillPaymentOperator;
use OussamaMadjmaa\SofizPay\Enums\BillPaymentLookupService;
use OussamaMadjmaa\SofizPay\SofizPay;
use UnexpectedValueException;

$sofizPay = app(SofizPay::class);
$ePay = $sofizPay->ePay();
$bills = $ePay->fetch(
    BillPaymentLookupService::SONELGAZ,
    ['customer_num' => '00000000000'],
);

if (! isset($bills['bills'][0]) || ! is_array($bills['bills'][0])) {
    throw new UnexpectedValueException('No outstanding bills were returned.');
}

$bill = $bills['bills'][0];

if (! isset($bill['value'], $bill['bill_number'], $bill['customer_num'])
    || ! is_numeric($bill['amount'] ?? null)) {
    throw new UnexpectedValueException('The bill response is missing required payment details.');
}

$ePay->saveBillPaymentData([
    'facture_number' => $bill['value'],
    'bill_number' => $bill['bill_number'],
    'ebb' => $bill['ebb'] ?? null,
    'customer_number' => $bill['customer_num'],
]);

$response = $sofizPay->serviceOperation()->performBillPayment(new BillPaymentDTO(
    amount: (float) $bill['amount'],
    operator: BillPaymentOperator::SONELGAZ,
    bill: (string) $bill['bill_number'],
    customerId: (string) $bill['customer_num'],
    ebb: $bill['ebb'] ?? null,
));
```

The available enum cases are `BillPaymentOperator::ADE`,
`BillPaymentOperator::SONELGAZ`, `BillPaymentOperator::ALGERIE_TELECOM` (API code
`AT`), and `BillPaymentOperator::SEAAL`.

EPay lookup routes are not the same thing as settlement operator codes. For
Algérie Télécom / Idoom, the documented lookup endpoint is
`/operations/fetch/idoom/` (not
`/operations/fetch/AT/`):

```php
use OussamaMadjmaa\SofizPay\Enums\BillPaymentLookupService;
use OussamaMadjmaa\SofizPay\SofizPay;

$idoomBill = app(SofizPay::class)->ePay()->fetch(
    BillPaymentLookupService::IDOOM,
    ['nd' => '021000000'],
);
```

`ePay()` returns a separate endpoint client for bill lookup and metadata.
`fetch(BillPaymentLookupService $service, array $data)` uses the enum to select a
lookup route while keeping each provider's request fields in an array. It
returns the decoded JSON body as an array without normalizing fields. This
preserves provider-specific response differences, including Idoom's `numFact`,
string `montant`, `ncli`, and `nd`, and undocumented no-bill/error variants.

`saveBillPaymentData(array $data)` accepts provider-specific metadata fields and
returns the raw JSON body as an array. Both are kept flexible because the docs
provide only a Sonelgaz request example and no response schema. A plain secret
key is RSA-OAEP/SHA-256 encrypted for EPay requests; an already encrypted
2048-bit RSA key is sent as-is.

Lookup request arrays use provider-specific API keys: Sonelgaz
(`customer_num`, `bill_number`, `ebb`), Idoom (`nd`), ADE (`c_paiement`), and
SEAAL (`customer_num`). The settlement DTO supports Sonelgaz (`ebb`,
`customerId`), ADE (`cPaiement`),
Algérie Télécom (`phone`, `bill`, `bill_number`, `memo`, `montant`) and SEAAL
(`phone`, `bill`, `memo`). The telecom/SEAAL memo defaults to `00:{bill}` if omitted.

Service-operation convenience methods return `PerformServiceOperationResponse`,
which provides `status`, `message`, `operationId`, `transactionId`, and
`transactionStatus`.

## Details, history, and products

```php
$details = $serviceOperation->details($response->operationId);
$history = $serviceOperation->history(limit: 10, offset: 0);
$products = $serviceOperation->getProducts(search: 'PUBG');
```

`details()` returns `ServiceOperationDetailsResponse`. `history()` returns `ServiceOperationHistoryResponse`, containing `operations` and `pagination`. `getProducts()` returns `ProductsResponse` with `status`, `count`, and `products`.

For request shapes not covered by a DTO, `perform(array $data)` submits the supplied data and automatically adds `encrypted_sk` unless it is already present.
