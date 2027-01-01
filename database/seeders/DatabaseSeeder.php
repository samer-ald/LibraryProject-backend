<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    private const OLD_PLACEHOLDER = 'Sample book for testing.';

    public function run(): void
    {
        $this->seedUsers();
        $this->seedCatalog();
        $this->seedFavorites();
        $this->seedOrders();

        // creates the return reminders (every item is reminded only once)
        Artisan::call('app:send-return-reminders');
    }

    private function makeUser(string $phone, string $name, string $password, string $role, bool $verified): void
    {
        $user = User::firstOrNew(['phone' => $phone]);
        $user->name = $name;
        $user->password = $password;
        // role is set directly, never through mass assignment
        $user->role = $role;
        $user->phone_verified_at = $verified ? now() : null;
        $user->save();
    }

    private function seedUsers(): void
    {
        $this->makeUser('0900000001', 'Library Owner', 'owner123', 'owner', true);
        $this->makeUser('0900000002', 'Test Borrower', 'borrower123', 'borrower', true);
        $this->makeUser('0900000003', 'Sara Ahmad', 'borrower123', 'borrower', true);
        $this->makeUser('0900000004', 'Omar Khaled', 'borrower123', 'borrower', true);
        $this->makeUser('0900000005', 'Lina Hassan', 'borrower123', 'borrower', true);

        // not verified: used to test the OTP screen
        $this->makeUser('0900000099', 'Unverified User', 'unverified123', 'borrower', false);
    }

    private function seedCatalog(): void
    {
        // [title, author, quantity, price, description]
        $catalog = [
            'Novels' => [
                ['The Old Man and the Sea', 'Ernest Hemingway', 5, 12.50, 'A short novel about an old Cuban fisherman and his struggle with a giant marlin.'],
                ['One Hundred Years of Solitude', 'Gabriel Garcia Marquez', 3, 15.00, 'The story of seven generations of the Buendia family in the town of Macondo.'],
                ['Pride and Prejudice', 'Jane Austen', 6, 11.00, 'A classic romance about Elizabeth Bennet and Mr Darcy in Regency England.'],
                ['1984', 'George Orwell', 5, 13.00, 'A dystopian novel about a society under total surveillance.'],
                ['Crime and Punishment', 'Fyodor Dostoevsky', 4, 14.50, 'A psychological novel about a poor student in St Petersburg and the consequences of a crime.'],
                ['The Alchemist', 'Paulo Coelho', 8, 10.00, 'A shepherd boy travels from Spain to Egypt in search of a treasure and his personal legend.'],
                ['The Kite Runner', 'Khaled Hosseini', 4, 13.50, 'A story of friendship, guilt and redemption set in Afghanistan and the United States.'],
            ],
            'Science' => [
                ['A Brief History of Time', 'Stephen Hawking', 4, 18.00, 'An introduction to cosmology, black holes and the nature of time.'],
                ['Cosmos', 'Carl Sagan', 2, 20.00, 'A journey through the universe and the history of scientific discovery.'],
                ['The Selfish Gene', 'Richard Dawkins', 3, 16.00, 'Explains evolution from the point of view of genes.'],
                ['The Origin of Species', 'Charles Darwin', 3, 17.00, "Darwin's foundational work on evolution by natural selection."],
                ['Astrophysics for People in a Hurry', 'Neil deGrasse Tyson', 6, 12.00, 'A short and clear introduction to the universe for general readers.'],
            ],
            'History' => [
                ['Sapiens', 'Yuval Noah Harari', 6, 22.00, 'A brief history of humankind from the Stone Age to the present.'],
                ['Guns, Germs, and Steel', 'Jared Diamond', 3, 19.00, 'Explores why some societies developed faster than others.'],
                ['The History of the Arab Peoples', 'Albert Hourani', 2, 24.00, 'A history of the Arab world from the rise of Islam to the modern era.'],
                ['The Silk Roads', 'Peter Frankopan', 4, 21.00, 'A history of the world seen through the trade routes between East and West.'],
            ],
            'Technology' => [
                ['Clean Code', 'Robert C. Martin', 6, 30.00, 'A handbook of good practices for writing readable and maintainable code.'],
                ['The Pragmatic Programmer', 'Andrew Hunt and David Thomas', 5, 32.00, 'Practical advice for software developers on craft and career.'],
                ['Introduction to Algorithms', 'Thomas H. Cormen and others', 2, 45.00, 'A comprehensive university textbook on algorithms and data structures.'],
                ['Design Patterns', 'Erich Gamma and others', 3, 35.00, 'A catalogue of reusable object-oriented design patterns.'],
                ['Refactoring', 'Martin Fowler', 0, 34.00, 'Techniques for improving the design of existing code safely.'],
            ],
            'Philosophy' => [
                ['Meditations', 'Marcus Aurelius', 5, 9.00, 'Personal notes of the Roman emperor Marcus Aurelius on Stoic philosophy.'],
                ['The Republic', 'Plato', 4, 11.50, "Plato's dialogue about justice and the ideal state."],
                ['Thus Spoke Zarathustra', 'Friedrich Nietzsche', 3, 12.50, 'A philosophical work by Nietzsche presented through the prophet Zarathustra.'],
                ["Sophie's World", 'Jostein Gaarder', 4, 14.00, 'A novel that introduces the history of philosophy to young readers.'],
            ],
            'Children' => [
                ['The Little Prince', 'Antoine de Saint-Exupery', 7, 8.00, 'A poetic tale of a young prince who travels from planet to planet.'],
                ["Alice's Adventures in Wonderland", 'Lewis Carroll', 5, 9.50, 'A girl falls down a rabbit hole into a world of strange creatures.'],
                ["Charlotte's Web", 'E. B. White', 4, 9.00, 'The friendship between a pig named Wilbur and a spider named Charlotte.'],
            ],
            'Arabic Literature' => [
                ['الأيام', 'طه حسين', 5, 10.00, 'سيرة ذاتية لطه حسين عن طفولته وتعليمه.'],
                ['رجال في الشمس', 'غسان كنفاني', 4, 8.50, 'رواية عن ثلاثة رجال فلسطينيين يحاولون الوصول إلى الكويت.'],
                ['موسم الهجرة إلى الشمال', 'الطيب صالح', 4, 9.50, 'رواية عن عودة راوٍ سوداني إلى قريته ولقائه بمصطفى سعيد.'],
                ['مدن الملح', 'عبد الرحمن منيف', 3, 16.00, 'رواية عن تحولات مجتمع الصحراء مع اكتشاف النفط.'],
                ['عزازيل', 'يوسف زيدان', 3, 13.00, 'رواية تاريخية عن راهب مصري في القرن الخامس الميلادي.'],
                ['ثرثرة فوق النيل', 'نجيب محفوظ', 4, 9.00, 'رواية عن مجموعة من المثقفين يجتمعون في عوامة على النيل.'],
            ],
        ];

        foreach ($catalog as $categoryName => $books) {
            $category = Category::firstOrCreate(['name' => $categoryName]);

            foreach ($books as [$title, $author, $quantity, $price, $description]) {
                $book = Book::firstOrCreate(
                    ['title' => $title],
                    [
                        'category_id' => $category->id,
                        'author' => $author,
                        'quantity' => $quantity,
                        'price' => $price,
                        'description' => $description,
                    ]
                );

                // books from the first seeder get a real description (the stock is not touched)
                if ($book->description === self::OLD_PLACEHOLDER) {
                    $book->update(['description' => $description]);
                }
            }
        }
    }
    private function seedFavorites(): void
    {
        $favorites = [
            '0900000002' => ['Sapiens', 'Cosmos', 'The Little Prince'],
            '0900000003' => ['Clean Code', '1984'],
        ];

        foreach ($favorites as $phone => $titles) {
            $user = User::where('phone', $phone)->firstOrFail();

            $user->favorites()->syncWithoutDetaching(
                Book::whereIn('title', $titles)->pluck('id')->all()
            );
        }
    }

    private function seedOrders(): void
    {
        $owner = User::where('phone', '0900000001')->firstOrFail();

        // [borrower phone, location, status, payment, [[book title, quantity, return date in days from today]]]
        $orders = [
            ['0900000002', 'Damascus, Mazzeh', OrderStatus::Preparing, PaymentStatus::Unpaid, [['Sapiens', 1, 14], ['Cosmos', 1, 14]]],
            ['0900000002', 'Damascus, Kafr Sousa', OrderStatus::Sent, PaymentStatus::Paid, [['The Kite Runner', 1, 2]]],
            ['0900000002', 'Damascus, Malki', OrderStatus::Returned, PaymentStatus::Paid, [['The Little Prince', 1, -10]]],
            ['0900000003', 'Damascus, Barzeh', OrderStatus::Received, PaymentStatus::Paid, [['Clean Code', 1, 10]]],
            ['0900000003', 'Damascus, Midan', OrderStatus::Preparing, PaymentStatus::Unpaid, [['الأيام', 1, 7], ['رجال في الشمس', 1, 7]]],
            ['0900000004', 'Damascus, Jaramana', OrderStatus::Received, PaymentStatus::Unpaid, [['1984', 1, -3]]],
            ['0900000004', 'Damascus, Abu Rummaneh', OrderStatus::Sent, PaymentStatus::Unpaid, [['A Brief History of Time', 1, 5], ['The Selfish Gene', 1, 5]]],
            ['0900000005', 'Damascus, Mezzeh 86', OrderStatus::Returned, PaymentStatus::Paid, [['Meditations', 1, -20]]],
        ];

        foreach ($orders as [$phone, $location, $status, $payment, $items]) {
            $borrower = User::where('phone', $phone)->firstOrFail();

            $order = Order::firstOrCreate(
                ['user_id' => $borrower->id, 'location' => $location],
                ['status' => $status, 'payment_status' => $payment, 'payment_info' => 'Cash on delivery']
            );

            // an order that already exists is never touched again
            if (! $order->wasRecentlyCreated) {
                continue;
            }

            foreach ($items as [$title, $quantity, $days]) {
                $book = Book::where('title', $title)->firstOrFail();

                $order->items()->create([
                    'book_id' => $book->id,
                    'quantity' => $quantity,
                    'price' => $book->price,
                    'return_date' => now()->addDays($days)->toDateString(),
                ]);

                // the stock decreases when an order is sent; a returned order is back in stock
                if (in_array($status, [OrderStatus::Sent, OrderStatus::Received], true)) {
                    $book->update(['quantity' => max(0, $book->quantity - $quantity)]);
                }
            }

            $owner->notify(new NewOrderNotification($order->id, $borrower->name));
        }
    }
}
