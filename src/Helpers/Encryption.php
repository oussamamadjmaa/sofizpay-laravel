<?php

declare(strict_types=1);

namespace OussamaMadjmaa\SofizPay\Helpers;

use phpseclib3\Crypt\PublicKeyLoader;
use phpseclib3\Crypt\RSA;

final class Encryption
{
    private const SOFIZ_PUBLIC_KEY_PEM = <<<'PEM'
    -----BEGIN PUBLIC KEY-----
    MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAv9toBr7vZ4XIkVzlzdGR
    vNVaKw7A9Z3/Vnq3bK8fLaaUTmoweL3CEKSbz1lxYUjzuRzY/nmDuCpPS/7t0i5c
    kWRifPaPgIoiUFr1fGLzjN+cttxtvbPQof2Zuxllbq5ox+XyZpc1eo8PjwhRobCB
    djDZ1iSV1VkhOWanrnNXeXFzUnRYHQUZmQ8FWOFQ8D9vUZanmq/ZJ6nJ4SZoj2lV
    dKrLBbh/MWtn9MmyrPrywoJYCnc7c+ylJIWnAhNv4jTafB5bqDTd6oSElV9lQqPf
    diO93j+Q/uBoAZQZ2EqWY0E4Ooz4Dd9dHl7EiNiAh19G9VTcBFN/QfXOdyCGajwC
    WwIDAQAB
    -----END PUBLIC KEY-----
    PEM;

    public static function encryptSofizPaySk(
        string $secretKey,
    ): string {
        $publicKey = PublicKeyLoader::load(self::SOFIZ_PUBLIC_KEY_PEM)
            ->withPadding(RSA::ENCRYPTION_OAEP)
            ->withHash('sha256')
            ->withMGFHash('sha256');

        $encrypted = $publicKey->encrypt(trim($secretKey));

        return base64_encode($encrypted);
    }

    public static function encryptSofizPaySkIfNeeded(string $secretKey): string
    {
        $decoded = base64_decode($secretKey, strict: true);

        if ($decoded !== false && strlen($decoded) === 256) {
            return $secretKey;
        }

        return self::encryptSofizPaySk($secretKey);
    }
}
