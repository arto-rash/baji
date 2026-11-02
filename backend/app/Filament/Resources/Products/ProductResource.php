<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\ManageProducts;
use App\Filament\Tr;
use App\Models\Product;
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

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|UnitEnum|null $navigationGroup = 'Shop';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            F\TextInput::make('slug')->required()->alphaDash()->unique(ignoreRecord: true),
            F\Select::make('category')->options(fn () => \App\Models\Category::orderBy('position')->pluck('key', 'key'))->required(),
            F\TextInput::make('price')->label('Price (qəpik, 450 = 4,50 ₼)')->numeric()->required(),
            F\Select::make('art')->label('Drawn icon, used when there is no photo')->options(array_combine($a = ['pad', 'night', 'liner', 'drop', 'cup', 'box', 'moon', 'sun', 'bottle', 'leaf'], $a))->required()->default('drop'),
            F\FileUpload::make('image')->label('Photo')->image()->disk('public')->directory('products')->maxSize(4096)->columnSpanFull(),
            Tr::tabs(['name' => 'text', 'description' => 'long']),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                C\ImageColumn::make('image')->disk('public')->label(''),
                C\TextColumn::make('name.az')->label('Name')->searchable(),
                C\TextColumn::make('category')->sortable(),
                C\TextColumn::make('price')->formatStateUsing(fn (int $state) => number_format($state / 100, 2, ',', '').' ₼')->sortable(),
            ])
            ->filters([])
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
        return ['index' => ManageProducts::route('/')];
    }
}
