<?php

namespace App\Http\Resources\V1\Tenant\Category;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
use App\Models\Tenant\Category;

class CategoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = [
            'id'          => $this->id,
            'name'        => $this->name,
            'parent_id'   => $this->parent_id,
            'slug'        => $this->slug,
            'description' => $this->description,
            'image'       => $this->image
                ? getTenantStorageFile(Category::FILE_PATH, $this->image)
                : getDefaultImage(),
            'status'      => $this->status,
            'parent'      => $this->parent ? [
                'id' => $this->parent->id,
                'name' => $this->parent->name,
                'slug' => $this->parent->slug,
            ] : [],
            'children'    => $this->children ? $this->getChildren($this->children) : null,
        ];
        return $data;
    }

    private function getChildren($children)
    {
        return $children->map(function ($child) {
            return [
                'id' => $child->id,
                'name' => $child->name,
                'slug' => $child->slug,
            ];
        });
    }
}
