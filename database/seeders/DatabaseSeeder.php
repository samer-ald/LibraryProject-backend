<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedUsers();
        $this->seedCatalog();
    }

    private function seedUsers(): void
    {
        // owner: role is set directly, never through mass assignment
        $owner = User::firstOrNew(['phone' => '0900000001']);
        $owner->name = 'Library Owner';
        $owner->password = 'owner123';
        $owner->role = 'owner';
        $owner->phone_verified_at = now();
        $owner->save();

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
}
