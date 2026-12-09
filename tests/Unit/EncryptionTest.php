<?php

use OussamaMadjmaa\SofizPay\Helpers\Encryption;

it('encrypts a plain SofizPay secret key using RSA-2048', function () {
    $encrypted = Encryption::encryptSofizPaySk('S'.str_repeat('a', 55));

    expect(strlen((string) base64_decode($encrypted, strict: true)))->toBe(256);
});

it('does not encrypt an already encrypted RSA-2048 secret a second time', function () {
    $encrypted = base64_encode(random_bytes(256));

    expect(Encryption::encryptSofizPaySkIfNeeded($encrypted))->toBe($encrypted);
});
