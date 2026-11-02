<?php

namespace App\Http\Controllers\Api;

use App\Models\Order;
use App\Models\OrderItem;
use App\Support\Plans;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function quote(Request $request): JsonResponse
    {
        $data = $request->validate($this->lineRules());
        $quote = Plans::quote($this->viewer($request), $data['items'], $data['zone']);

        return response()->json(['data' => $this->totals($quote)]);
    }

    public function index(Request $request): JsonResponse
    {
        $lang = $this->lang($request);
        $orders = $request->user()->orders()->with('items')->latest()->get();

        return response()->json(['data' => $orders->map(fn (Order $o) => $this->present($o, $lang))]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate($this->lineRules() + [
            'recipient' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'string', 'regex:/^[+0-9 ()-]{7,24}$/'],
            'address' => ['required', 'string', 'min:5', 'max:255'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $quote = Plans::quote($user, $data['items'], $data['zone']);

        $order = DB::transaction(function () use ($user, $data, $quote) {
            $order = $user->orders()->create([
                'recipient' => $data['recipient'],
                'phone' => $data['phone'],
                'zone' => $data['zone'],
                'address' => $data['address'],
                'note' => $data['note'] ?? null,
            ] + $this->totals($quote));

            foreach ($quote['items'] as $item) {
                $order->items()->create([
                    'product_id' => $item['product']->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['product']->price,
                    'product_name' => $item['product']->name,
                ]);
            }

            return $order;
        });

        return response()->json(['data' => $this->present($order, $this->lang($request))], 201);
    }

    private function lineRules(): array
    {
        return [
            'zone' => ['required', 'in:baku,regions'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.slug' => ['required', 'string', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
        ];
    }

    private function totals(array $quote): array
    {
        return array_intersect_key($quote, array_flip(['subtotal', 'discount', 'delivery', 'total']));
    }

    private function present(Order $o, string $lang): array
    {
        return [
            'id' => $o->id,
            'status' => $o->status,
            'zone' => $o->zone,
            'address' => $o->address,
            'subtotal' => $o->subtotal,
            'discount' => $o->discount,
            'delivery' => $o->delivery,
            'total' => $o->total,
            'placed_at' => $o->created_at->toIso8601String(),
            'items' => $o->items()->get()->map(fn (OrderItem $i) => [
                'name' => $i->product_name[$lang] ?? '',
                'quantity' => $i->quantity,
                'unit_price' => $i->unit_price,
            ]),
        ];
    }
}
