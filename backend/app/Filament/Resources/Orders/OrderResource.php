<?php

namespace App\Filament\Resources\Orders;

use App\Filament\Resources\Orders\Pages\ManageOrders;
use App\Filament\Tr;
use App\Models\Order;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components as F;
use Filament\Infolists\Components as I;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns as C;
use Filament\Tables\Filters as Fl;
use Filament\Tables\Table;
use UnitEnum;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|UnitEnum|null $navigationGroup = 'Shop';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            F\Select::make('status')->options(['placed' => 'Placed', 'shipped' => 'Shipped', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'])->required(),
            F\TextInput::make('recipient')->required(),
            F\TextInput::make('phone')->required(),
            F\Select::make('zone')->options(['baku' => 'Baku', 'regions' => 'Regions'])->required(),
            F\Textarea::make('address')->required()->columnSpanFull(),
            F\Textarea::make('note')->columnSpanFull(),
            F\Placeholder::make('items')->content(fn ($record) => $record?->items->map(fn ($i) => ($i->product_name['az'] ?? '?').' × '.$i->quantity)->implode(', ') ?? '')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                C\TextColumn::make('id')->label('#')->sortable(),
                C\TextColumn::make('recipient')->searchable(),
                C\TextColumn::make('phone'),
                C\TextColumn::make('zone'),
                C\TextColumn::make('total')->formatStateUsing(fn (int $state) => number_format($state / 100, 2, ',', '').' ₼'),
                C\TextColumn::make('status')->badge(),
                C\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([Fl\SelectFilter::make('status')->options(['placed' => 'Placed', 'shipped' => 'Shipped', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'])])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Actions\EditAction::make()->slideOver(),
                Actions\DeleteAction::make(),
            ])
            ->toolbarActions([
                Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageOrders::route('/')];
    }
}
