<?php

namespace App\Filament\Widgets;

use App\Models\Conversation;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BusinessStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $members = User::where('role', 'member');
        $prices = Plan::pluck('price', 'key');
        $monthly = (clone $members)->pluck('plan')->sum(fn (string $plan) => $prices[$plan] ?? 0);
        $orders = Order::where('status', '!=', 'cancelled')->sum('total');
        $share = ($monthly + $orders) * Setting::int('revenue_share_percent') / 100;
        $money = fn (float $q) => number_format($q / 100, 2, ',', ' ').' ₼';

        return [
            Stat::make('Members', (clone $members)->count()),
            Stat::make('Paying members', (clone $members)->where('plan', '!=', 'free')->count()),
            Stat::make('Monthly subscriptions', $money($monthly))->description('At list prices, no real payments yet'),
            Stat::make('Shop orders, total', $money($orders)),
            Stat::make('Girls\' health share', $money($share)),
            Stat::make('Chats waiting for a reply', Conversation::where('status', 'waiting')->count()),
        ];
    }
}
