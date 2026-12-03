<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Review;
use Illuminate\Database\Seeder;

/**
 * Sample reviews so the site doesn't look empty while testing locally.
 * Not part of the default `db:seed` run — do not run this against
 * production, it seeds fictional customer testimonials.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $reviews = [
            [
                'book' => "Cercle d'influence",
                'author_name' => 'Marie L.',
                'rating' => 5,
                'body' => "Un thriller politique d'une précision rare. On sent le vécu derrière chaque scène de couloir.",
                'status' => 'en_attente',
            ],
            [
                'book' => 'Le regard du vide',
                'author_name' => 'Paul R.',
                'rating' => 4,
                'body' => "Le protocole scientifique est fascinant. La fin m'a laissé songeur pendant des jours.",
                'status' => 'publie',
            ],
            [
                'book' => 'Loire',
                'author_name' => 'Anne D.',
                'rating' => 5,
                'body' => 'La voix du fleuve est une trouvaille magnifique. Un roman qui coule, littéralement.',
                'status' => 'publie',
            ],
        ];

        foreach ($reviews as $r) {
            $book = Book::where('title', $r['book'])->first();
            if (! $book) {
                continue;
            }
            Review::firstOrCreate([
                'book_id' => $book->id,
                'author_name' => $r['author_name'],
            ], [
                'rating' => $r['rating'],
                'body' => $r['body'],
                'status' => $r['status'],
            ]);
        }
    }
}
