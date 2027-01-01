<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedUsers();
        $this->seedCatalog();
        $this->seedDemoData();
    }

    private function seedUsers(): void
    {
        // حساب المالك التجريبي
        $owner = User::firstOrNew(['phone' => '0900000001']);
        $owner->name = 'Library Owner';
        $owner->password = 'owner123';
        $owner->role = 'owner';
        $owner->phone_verified_at = now();
        $owner->save();

        // حساب المستعير التجريبي
        $borrower = User::firstOrNew(['phone' => '0900000002']);
        $borrower->name = 'Test Borrower';
        $borrower->password = 'borrower123';
        $borrower->role = 'borrower';
        $borrower->phone_verified_at = now();
        $borrower->save();
    }

    private function seedCatalog(): void
    {
        $catalog = [
            'Novels' => [
                ['title' => 'The Old Man and the Sea', 'author' => 'Ernest Hemingway', 'quantity' => 5, 'price' => 12.50],
                ['title' => 'One Hundred Years of Solitude', 'author' => 'Gabriel Garcia Marquez', 'quantity' => 3, 'price' => 15.00],
            ],
            'Science' => [
                ['title' => 'A Brief History of Time', 'author' => 'Stephen Hawking', 'quantity' => 4, 'price' => 18.00],
                ['title' => 'Cosmos', 'author' => 'Carl Sagan', 'quantity' => 2, 'price' => 20.00],
            ],
            'History' => [
                ['title' => 'Sapiens', 'author' => 'Yuval Noah Harari', 'quantity' => 6, 'price' => 22.00],
            ],
        ];

        foreach ($catalog as $categoryName => $books) {
            $category = Category::firstOrCreate(['name' => $categoryName]);

            foreach ($books as $book) {
                Book::firstOrCreate(
                    ['title' => $book['title']],
                    $book + [
                        'category_id' => $category->id,
                        'description' => 'Sample book for testing.',
                    ]
                );
            }
        }
    }

    private function seedDemoData(): void
    {
        $faker = fake();

        // 15 تصنيفاً إضافياً
        $categoryNames = [
            'Demo - Art',
            'Demo - Biography',
            'Demo - Business',
            'Demo - Children',
            'Demo - Comics',
            'Demo - Education',
            'Demo - Health',
            'Demo - Literature',
            'Demo - Philosophy',
            'Demo - Poetry',
            'Demo - Psychology',
            'Demo - Religion',
            'Demo - Technology',
            'Demo - Travel',
            'Demo - Young Adult',
        ];

        $categories = [];

        foreach ($categoryNames as $name) {
            $categories[] = Category::firstOrCreate(['name' => $name]);
        }

        // 50 مستعيراً إضافياً. كلمة المرور لكل الحسابات التجريبية: password123
        for ($i = 0; $i < 50; $i++) {
            do {
                $phone = '09' . $faker->numberBetween(10000000, 99999999);
            } while (User::where('phone', $phone)->exists());

            $borrower = new User();
            $borrower->name = $faker->name();
            $borrower->phone = $phone;
            $borrower->password = 'password123';
            $borrower->role = 'borrower';
            $borrower->phone_verified_at = now();
            $borrower->save();
        }

        // 200 كتاب إضافي
        $books = [];

        for ($i = 0; $i < 200; $i++) {
            $book = Book::create([
                'category_id' => $faker->randomElement($categories)->id,
                'title' => $faker->unique()->sentence(3),
                'author' => $faker->name(),
                'quantity' => $faker->numberBetween(15, 40),
                'price' => $faker->randomFloat(2, 5, 100),
                'description' => $faker->paragraph(3),
            ]);

            $books[] = $book;
        }

        // مفضلات ظاهرة عند الدخول بحساب المستعير التجريبي
        $demoBorrower = User::where('phone', '0900000002')->first();

        if ($demoBorrower) {
            $favoriteIds = array_map(
                fn(Book $book) => $book->id,
                array_slice($books, 0, 8)
            );

            $demoBorrower->favorites()->syncWithoutDetaching($favoriteIds);
        }

        // وزّع الطلبات على المستعيرين، مع ضمان وجود طلبات لحساب التجربة
        $borrowers = User::where('role', 'borrower')->get();

        for ($i = 0; $i < 100; $i++) {
            $status = $faker->randomElement(OrderStatus::cases());

            $borrower = ($i < 10 && $demoBorrower)
                ? $demoBorrower
                : $faker->randomElement($borrowers->all());

            $order = Order::create([
                'user_id' => $borrower->id,
                'status' => $status,
                'payment_status' => $faker->randomElement(PaymentStatus::cases()),
                'location' => $faker->address(),
                'payment_info' => 'Cash on delivery',
            ]);

            $selectedBooks = $faker->randomElements(
                $books,
                $faker->numberBetween(1, 4)
            );

            foreach ($selectedBooks as $book) {
                $isSentOrReceived = in_array(
                    $status,
                    [OrderStatus::Sent, OrderStatus::Received],
                    true
                );

                // لا ننشئ طلباً نشطاً لكتاب نفد مخزونه
                if ($isSentOrReceived && $book->quantity < 1) {
                    continue;
                }

                $maxQuantity = min(2, max(1, (int) $book->quantity));
                $quantity = $faker->numberBetween(1, $maxQuantity);

                $returnDate = $status === OrderStatus::Returned
                    ? now()->subDays($faker->numberBetween(1, 20))->toDateString()
                    : now()->addDays($faker->numberBetween(3, 30))->toDateString();

                OrderItem::create([
                    'order_id' => $order->id,
                    'book_id' => $book->id,
                    'quantity' => $quantity,
                    'price' => $book->price,
                    'return_date' => $returnDate,
                ]);

                // الطلبات المرسلة أو المستلمة تنقص مخزون الكتب
                if ($isSentOrReceived) {
                    $book->decrement('quantity', $quantity);
                }
            }
        }
    }
}
