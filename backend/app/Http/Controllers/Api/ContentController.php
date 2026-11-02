<?php

namespace App\Http\Controllers\Api;

use App\Models\Article;
use App\Models\Chapter;
use App\Support\Plans;
use App\Support\Search;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    public function chapters(Request $request): JsonResponse
    {
        $lang = $this->lang($request);

        $chapters = Chapter::withCount('articles')->orderBy('position')->get()
            ->map(fn (Chapter $c) => [
                'slug' => $c->slug,
                'title' => $c->title[$lang],
                'intro' => $c->intro[$lang],
                'audience' => $c->audience,
                'count' => $c->articles_count,
            ]);

        return response()->json(['data' => $chapters]);
    }

    public function chapter(Request $request, string $slug): JsonResponse
    {
        $lang = $this->lang($request);
        $chapter = Chapter::where('slug', $slug)->with('articles')->firstOrFail();

        return response()->json(['data' => [
            'slug' => $chapter->slug,
            'title' => $chapter->title[$lang],
            'intro' => $chapter->intro[$lang],
            'audience' => $chapter->audience,
            'articles' => $chapter->articles->map(fn (Article $a) => $this->card($a, $lang)),
        ]]);
    }

    public function article(Request $request, string $slug): JsonResponse
    {
        $lang = $this->lang($request);
        $user = $this->viewer($request);
        $article = Article::where('slug', $slug)->with('chapter.articles')->firstOrFail();
        $chapter = $article->chapter;

        $paywalled = $article->tier === 'plus' && ! Plans::canReadPlus($user);
        $siblings = $chapter->articles->where('id', '!=', $article->id)->take(3)->values();

        return response()->json(['data' => $this->card($article, $lang) + [
            'chapter' => ['slug' => $chapter->slug, 'title' => $chapter->title[$lang]],
            'paywalled' => $paywalled,
            'body' => $paywalled ? null : $article->body[$lang],
            'see_doctor' => $paywalled ? null : $article->see_doctor[$lang],
            'related' => $siblings->map(fn (Article $a) => $this->card($a, $lang)),
        ]]);
    }

    public function search(Request $request): JsonResponse
    {
        $lang = $this->lang($request);
        $words = Search::keywords((string) $request->query('q', ''));

        if (! $words) {
            return response()->json(['data' => []]);
        }

        $results = Article::with('chapter')
            ->where(function ($q) use ($words) {
                foreach ($words as $word) {
                    $q->orWhere('search_text', 'like', '%'.addcslashes($word, '%_\\').'%');
                }
            })
            ->get()
            ->map(function (Article $a) use ($words) {
                $title = Search::normalize(implode(' ', $a->title));
                $a->score = array_sum(array_map(
                    fn (string $w) => (str_contains($a->search_text, $w) ? 1 : 0) + (str_contains($title, $w) ? 3 : 0),
                    $words,
                ));

                return $a;
            })
            ->sortByDesc('score')
            ->take(8)
            ->values()
            ->map(fn (Article $a) => $this->card($a, $lang) + ['chapter_title' => $a->chapter->title[$lang]]);

        return response()->json(['data' => $results]);
    }

    private function card(Article $a, string $lang): array
    {
        return [
            'slug' => $a->slug,
            'title' => $a->title[$lang],
            'summary' => $a->summary[$lang],
            'minutes' => $a->minutes,
            'tier' => $a->tier,
        ];
    }
}
