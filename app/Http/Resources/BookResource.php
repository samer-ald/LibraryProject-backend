<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'author' => $this->author,
            'quantity' => $this->quantity,
            'price' => (float) $this->price,
            'description' => $this->description,
            'category' => new CategoryResource($this->whenLoaded('category')),
        ];
    }
}
