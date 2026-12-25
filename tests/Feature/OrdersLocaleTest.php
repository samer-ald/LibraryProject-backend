<?php

namespace Tests\Feature;

use Tests\TestCase;

class OrdersLocaleTest extends TestCase
{
    public function test_orders_messages_exist_in_arabic_and_english(): void
    {
        app()->setLocale('ar');
        $this->assertSame(
            'الكمية المتوفرة من "Cosmos" غير كافية.',
            __('orders.insufficient_stock', ['title' => 'Cosmos'])
        );
    }

    public function test_arabic_orders_file_has_same_keys_as_english(): void
    {
        $en = require base_path('lang/en/orders.php');
        $ar = require base_path('lang/ar/orders.php');

        $this->assertSame(array_keys($en), array_keys($ar));
        $this->assertSame(array_keys($en['notifications']), array_keys($ar['notifications']));
    }
}
