# Changelog

All notable changes to this project are documented here.

## [2.0.1] - 2026-12-09

### Documentation

- Updated the README with EPay bill lookup usage and clarified which endpoint
  APIs use DTOs/typed responses versus provider-specific arrays.

## [2.0.0] - 2026-12-09

### Breaking changes

- `BillPaymentOperator::ALGERIE_TELECOM` now has the backed value `AT` instead
  of `algerie_telecom`. Update code that reads or depends on the previous value.

### Added

- Added the EPay client, accessible through `SofizPay::ePay()`, for provider
  bill lookups and bill-payment metadata.
- Added `BillPaymentLookupService` and a single `EPay::fetch()` method for
  Sonelgaz, Idoom, ADE, and SEAAL. Requests and decoded responses use arrays,
  preserving provider-specific fields and response shapes.
- Added RSA-OAEP/SHA-256 encryption of plain secret keys for EPay requests,
  while preserving already-encrypted RSA-2048 keys.
- Added SEAAL as a bill-payment operator and provider-specific settlement fields
  for ADE, Algérie Télécom, and SEAAL.
- Added support for game catalog operators not represented by built-in enum
  cases, and for optional operator/offer fields in product search results.
- Added API integration documentation, sandbox examples, and focused coverage
  for EPay, bill payments, game products, and encryption.

### Changed

- Bill-payment serialization now emits provider-specific fields, including
  `c_paiement`, `bill_number`, `montant`, and provider-specific `offer` and
  `memo` values.
- Product search sandbox responses now include catalog details when a search
  term is supplied.

### Developer experience

- Added Laravel Pint and a `composer lint` script.
