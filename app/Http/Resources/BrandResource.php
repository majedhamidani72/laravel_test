<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BrandResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [

            'data' => [
                'id' => $this->id,
                'name' => $this->name,
                'desplay_name' => $this->desplay_name,
                'products' => ProductResource::collection($this->whenLoaded('products')->load('images')),
            ],
        ];
    }
}
