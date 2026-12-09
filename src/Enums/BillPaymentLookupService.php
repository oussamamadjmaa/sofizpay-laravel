<?php

declare(strict_types=1);

namespace OussamaMadjmaa\SofizPay\Enums;

enum BillPaymentLookupService: string
{
    case SONELGAZ = 'sonelgaz';
    case IDOOM = 'idoom';
    case ADE = 'ade';
    case SEAAL = 'seaal';
}
