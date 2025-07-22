<?php

namespace App\Utils;



use App\Models\V1\Tenant\EComStore;

class GlobalConstant
{
    // Const
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    public const VALIDATION_ERROR_MESSAGE = 'Validation Error';

    public const DEFAULT_TEXT_DIRECTION = 'ltr';

    public const DEFAULT_QUEUE = 'default';

    const MONTH = [
        '1' => 'Jan',
        '2' => 'Feb',
        '3' => 'Mar',
        '4' => 'Apr',
        '5' => 'May',
        '6' => 'Jun',
        '7' => 'Jul',
        '8' => 'Aug',
        '9' => 'Sep',
        '10' => 'Oct',
        '11' => 'Nov',
        '12' => 'Dec',
    ];

    // payment
    public const PAYMENT_CURRENCY_USD = 'USD';
    public const PAYMENT_MODE_TEST = 'test';
    public const PAYMENT_MODE_LIVE = 'live';
}
