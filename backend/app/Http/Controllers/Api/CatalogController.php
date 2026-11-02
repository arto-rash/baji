<?php

namespace App\Http\Controllers\Api;

use App\Models\Category;
use App\Models\Clinic;
use App\Models\Consultant;
use App\Models\HelpLine;
use App\Models\Myth;
use App\Models\Page;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Setting;
use App\Models\UiString;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function plans(): JsonResponse
    {
        $lang = $this->lang(request());

        return response()->json([
            'data' => Plan::orderBy('position')->get()->map(fn (Plan $p) => [
                'key' => $p->key,
                'name' => $p->name[$lang],
                'tagline' => $p->tagline[$lang],
                'price' => $p->price,
                'chats_per_month' => $p->chats_per_month,
                'library' => $p->library,
                'gynecologist' => $p->gynecologist,
                'discount_percent' => $p->discount_percent,
                'free_delivery' => $p->free_delivery,
            ]),
            'delivery' => [
                'baku' => Setting::int('delivery_baku'),
                'regions' => Setting::int('delivery_regions'),
                'free_from' => Setting::int('delivery_free_from'),
            ],
        ]);
    }

    public function myths(Request $request): JsonResponse
    {
        $lang = $this->lang($request);

        return response()->json(['data' => Myth::orderBy('position')->get()->map(fn (Myth $m) => [
            'id' => $m->id,
            'statement' => $m->statement[$lang],
            'is_true' => $m->is_true,
            'explanation' => $m->explanation[$lang],
            'article' => $m->article_slug,
        ])]);
    }

    public function categories(Request $request): JsonResponse
    {
        $lang = $this->lang($request);

        return response()->json(['data' => Category::orderBy('position')->get()->map(fn (Category $c) => ['key' => $c->key, 'name' => $c->name[$lang]])]);
    }

    public function helpLines(Request $request): JsonResponse
    {
        $lang = $this->lang($request);

        return response()->json(['data' => HelpLine::orderBy('position')->get()->map(fn (HelpLine $h) => ['number' => $h->number, 'name' => $h->name[$lang], 'text' => $h->text[$lang]])]);
    }

    public function pages(Request $request): JsonResponse
    {
        $lang = $this->lang($request);

        return response()->json(['data' => Page::where('in_footer', true)->orderBy('id')->get()->map(fn (Page $p) => ['slug' => $p->slug, 'title' => $p->title[$lang]])]);
    }

    public function page(Request $request, string $slug): JsonResponse
    {
        $lang = $this->lang($request);
        $page = Page::where('slug', $slug)->firstOrFail();

        return response()->json(['data' => ['slug' => $page->slug, 'title' => $page->title[$lang], 'body' => $page->body[$lang], 'updated' => $page->updated_at?->toDateString()]]);
    }

    /** Text edited in /admin. The frontend lays this over its built-in copy. */
    public function ui(): JsonResponse
    {
        $edited = UiString::whereColumn('updated_at', '>', 'created_at')->get(['key', 'az', 'ru', 'en']);

        return response()->json(['data' => $edited->keyBy('key')->map->only(['az', 'ru', 'en'])]);
    }

    public function consultants(Request $request): JsonResponse
    {
        $lang = $this->lang($request);

        return response()->json(['data' => Consultant::orderBy('id')->get()->map(fn (Consultant $c) => [
            'id' => $c->id,
            'name' => $c->name,
            'kind' => $c->kind,
            'bio' => $c->bio[$lang],
            'languages' => $c->languages,
            'years' => $c->years,
        ])]);
    }

    public function clinics(Request $request): JsonResponse
    {
        $lang = $this->lang($request);

        return response()->json(['data' => Clinic::orderBy('id')->get()->map(fn (Clinic $c) => [
            'id' => $c->id,
            'name' => $c->name,
            'city' => $c->city,
            'area' => $c->area[$lang],
            'focus' => $c->focus[$lang],
        ])]);
    }

    public function products(Request $request): JsonResponse
    {
        $lang = $this->lang($request);

        return response()->json(['data' => Product::query()->leftJoin('categories', 'categories.key', '=', 'products.category')->orderBy('categories.position')->orderBy('products.id')->select('products.*')->get()->map(fn (Product $p) => $this->present($p, $lang))]);
    }

    public function product(Request $request, string $slug): JsonResponse
    {
        $product = Product::where('slug', $slug)->firstOrFail();

        return response()->json(['data' => $this->present($product, $this->lang($request))]);
    }

    private function present(Product $p, string $lang): array
    {
        return [
            'slug' => $p->slug,
            'category' => $p->category,
            'art' => $p->art,
            'image' => $p->image ? '/storage/'.$p->image : null,
            'name' => $p->name[$lang],
            'description' => $p->description[$lang],
            'price' => $p->price,
        ];
    }
}
