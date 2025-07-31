<?php

namespace App\Utils;



use App\Models\V1\Tenant\EComStore;

class GlobalConstant
{
    // Const
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_DRAFT = 'draft';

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


    // subscription
    public const DEFAULT_CURRENCY = 'USD';
    public const DEFAULT_DURATION_TYPE = 'monthly';
    public const DEFAULT_DURATION_INTERVAL = 1;

    // plan
    public const PLAN_FEATURE_TYPE_TEXT = 'text';
    public const PLAN_FEATURE_TYPE_NUMBER = 'number';
    public const PLAN_FEATURE_TYPE_BOOLEAN = 'boolean';
    public const PLAN_FEATURE_TYPE_DATETIME = 'datetime';
    public const PLAN_FEATURE_TYPE_LIMIT = 'limit';
}
