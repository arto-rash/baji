<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Chapter;
use App\Support\Search;
use Illuminate\Database\Seeder;

/** Loads database/content/*.json. Safe to re-run after a content edit. */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        foreach (glob(database_path('content/*.json')) as $file) {
            $data = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);

            $chapter = Chapter::updateOrCreate(['slug' => $data['slug']], [
                'position' => $data['order'],
                'audience' => $data['audience'],
                'title' => $data['title'],
                'intro' => $data['intro'],
            ]);

            foreach ($data['articles'] as $i => $article) {
                $text = implode(' ', [...array_values($article['title']), ...array_values($article['summary']), ...array_values($article['body'])]);

                Article::updateOrCreate(['slug' => $article['slug']], [
                    'chapter_id' => $chapter->id,
                    'position' => $i + 1,
                    'minutes' => $article['minutes'],
                    'tier' => $article['tier'],
                    'title' => $article['title'],
                    'summary' => $article['summary'],
                    'body' => $article['body'],
                    'see_doctor' => $article['see_doctor'],
                    'search_text' => Search::normalize($text),
                ]);
            }
        }
    }
}
