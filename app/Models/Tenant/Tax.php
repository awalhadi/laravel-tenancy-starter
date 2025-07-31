<?php

namespace App\Models\Tenant;

use App\Utils\GlobalConstant;
use Illuminate\Database\Eloquent\Model;

class Tax extends Model
{

    protected $fillable = [
        'name',
        'slug',
        'type',
        'rate',
        'rate_type',
        'expired_at',
        'status'
    ];

    // =========== constants =============================>
    const RATE_FIXED = 'fixed';
    const RATE_PERCENTAGE = 'percentage';
    const TYPE_TAX = 'tax';
    const TYPE_VAT = 'vat';
    const TYPE_GST = 'gst';
    const TYPE_OTHER = 'other';
    const TYPES = [
        self::TYPE_TAX,
        self::TYPE_VAT,
        self::TYPE_GST,
        self::TYPE_OTHER
    ];

    const RATE_TYPES = [
        self::RATE_FIXED,
        self::RATE_PERCENTAGE
    ];

    const STATUSES = [
        GlobalConstant::STATUS_ACTIVE,
        GlobalConstant::STATUS_INACTIVE,
        GlobalConstant::STATUS_DRAFT
    ];
}
