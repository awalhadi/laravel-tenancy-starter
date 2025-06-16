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
    public const WOOCOMMERCE_QUEUE = EComStore::STORE_TYPE_WOOCOMMERCE;
    public const SHOPIFY_QUEUE = EComStore::STORE_TYPE_SHOPIFY;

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
}
