<?php

namespace App\Support;

use App\Models\Plan;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class Plans
{
    public static function for(?User $user): Plan
    {
        return Plan::where('key', $user?->plan ?? 'free')->first() ?? Plan::where('key', 'free')->firstOrFail();
    }

    public static function canReadPlus(?User $user): bool
    {
        return self::for($user)->library === 'all';
    }

    public static function chatsUsed(User $user): int
    {
        return $user->conversations()->where('created_at', '>=', now()->startOfMonth())->count();
    }

    public static function chatsLeft(User $user): ?int
    {
        $limit = self::for($user)->chats_per_month;

        return $limit === null ? null : max(0, $limit - self::chatsUsed($user));
    }

    /** @param array<int, array{slug: string, quantity: int}> $lines */
    public static function quote(?User $user, array $lines, string $zone): array
    {
        $products = \App\Models\Product::whereIn('slug', array_column($lines, 'slug'))->get()->keyBy('slug');
        $items = [];
        $subtotal = 0;

        foreach ($lines as $line) {
            $product = $products[$line['slug']] ?? null;
            if (! $product) {
                throw ValidationException::withMessages(['items' => 'unknown_product']);
            }
            $subtotal += $product->price * $line['quantity'];
            $items[] = ['product' => $product, 'quantity' => $line['quantity']];
        }

        $plan = self::for($user);
        $discount = (int) round($subtotal * $plan->discount_percent / 100);
        $after = $subtotal - $discount;
        $delivery = ($plan->free_delivery || $after >= Setting::int('delivery_free_from'))
            ? 0
            : Setting::int("delivery_$zone");

        return compact('items', 'subtotal', 'discount', 'delivery') + ['total' => $after + $delivery];
    }
}
