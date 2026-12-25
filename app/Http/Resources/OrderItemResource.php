<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'book' => $this->whenLoaded('book', fn() => [
                'id' => $this->book->id,
                'title' => $this->book->title,
                'author' => $this->book->author,
            ]),
            'quantity' => $this->quantity,
            'price' => (float) $this->price,
            'return_date' => $this->return_date->toDateString(),
        ];
    }
}
