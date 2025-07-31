<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;
use Cviebrock\EloquentSluggable\Sluggable;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use Sluggable, SoftDeletes;

    protected $fillable = [
        'name',
        'parent_id',
        'slug',
        'description',
        'image',
        'status',
        'created_by',
        'updated_by',
    ];

    const FILE_PATH = 'category/images';


    /**
     * Return the sluggable configuration array for this model.
     *
     * @return array
     */
    public function sluggable(): array
    {
        return [
            'slug' => [
                'source' => 'name'
            ]
        ];
    }

    // ---------------- Relations ---------------->
    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }
    // ---------------- end Relations ---------------->
}
