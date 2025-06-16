<?php

namespace App\Models;

use App\Utils\GlobalConstant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class State extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', GlobalConstant::STATUS_ACTIVE)
            ->orderBy('name');
    }

    public function scopeInactive($query)
    {
        return $query->where('status', GlobalConstant::STATUS_INACTIVE)
            ->orderBy('name');
    }

}
