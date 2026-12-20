<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\CreateOrderDTO;
use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && ! $this->user()->isOwner();
    }

    public function rules(): array
    {
        return [
            'location' => ['required', 'string', 'max:255'],
            'payment_info' => [
                'required',
                'string',
                'max:255',
                // blocks anything that looks like a card number (13-19 digits)
                'not_regex:/\b(?:\d[ -]?){13,19}\b/',
            ],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.book_id' => ['required', 'integer', 'distinct', 'exists:books,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10'],
            'items.*.return_date' => ['required', 'date_format:Y-m-d', 'after:today'],
        ];
    }

    public function toDto(): CreateOrderDTO
    {
        $data = $this->validated();

        return new CreateOrderDTO(
            userId: $this->user()->id,
            location: $data['location'],
            paymentInfo: $data['payment_info'],
            items: array_map(
                fn (array $item): array => [
                    'book_id' => (int) $item['book_id'],
                    'quantity' => (int) $item['quantity'],
                    'return_date' => $item['return_date'],
                ],
                $data['items'],
            ),
        );
    }
}
