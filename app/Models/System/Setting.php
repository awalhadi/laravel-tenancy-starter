<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    const BANNER_UPLOAD = 'banner';
    const SETTINGS_FILE_PATH = 'settings';
    

    const SETTING_KEYS = [
        'general-settings',
        'formatting-settings',
    ];

    protected $fillable = ['key', 'value'];

    protected $casts = [
        'value' => 'object'
    ];
}
