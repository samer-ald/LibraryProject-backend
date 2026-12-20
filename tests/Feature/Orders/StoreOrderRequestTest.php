<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Http\Requests\StoreOrderRequest;
use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreOrderRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(array $override = []): array
    {
        $book = Book::factory()->create();

        return array_merge([
            'location' => 'Damascus',
            'payment_info' => 'Cash on delivery',
            'items' => [
                ['book_id' => $book->id, 'quantity' => 1, 'return_date' => now()->addDays(5)->toDateString()],
            ],
        ], $override);
    }

    private function validate(array $data): \Illuminate\Validation\Validator
    {
        return Validator::make($data, (new StoreOrderRequest())->rules());
    }

    public function test_valid_payload_passes(): void
    {
        $this->assertFalse($this->validate($this->validPayload())->fails());
    }

    public function test_items_are_required(): void
    {
        $this->assertTrue($this->validate($this->validPayload(['items' => []]))->fails());
    }

    public function test_return_date_must_be_in_the_future(): void
    {
        $payload = $this->validPayload();
        $payload['items'][0]['return_date'] = now()->toDateString();

        $this->assertTrue($this->validate($payload)->fails());
    }

    public function test_unknown_book_is_rejected(): void
    {
        $payload = $this->validPayload();
        $payload['items'][0]['book_id'] = 99999;

        $this->assertTrue($this->validate($payload)->fails());
    }

    public function test_duplicate_books_are_rejected(): void
    {
        $payload = $this->validPayload();
        $payload['items'][] = $payload['items'][0];

        $this->assertTrue($this->validate($payload)->fails());
    }

    public function test_quantity_must_be_positive(): void
    {
        $payload = $this->validPayload();
        $payload['items'][0]['quantity'] = 0;

        $this->assertTrue($this->validate($payload)->fails());
    }

    public function test_card_numbers_are_rejected_in_payment_info(): void
    {
        $payload = $this->validPayload(['payment_info' => 'card 4111 1111 1111 1111']);

        $this->assertTrue($this->validate($payload)->fails());
    }

    public function test_location_is_required(): void
    {
        $payload = $this->validPayload();
        unset($payload['location']);

        $this->assertTrue($this->validate($payload)->fails());
    }
}
