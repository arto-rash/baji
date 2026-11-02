<?php

namespace App\Filament\Resources\Plans;

use App\Filament\Resources\Plans\Pages\ManagePlans;
use App\Filament\Tr;
use App\Models\Plan;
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

class PlanResource extends Resource
{
    protected static ?string $model = Plan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = 'Site';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            F\TextInput::make('key')->required()->alphaDash()->maxLength(16)->unique(ignoreRecord: true)->disabled(fn ($record) => $record?->key === 'free')->dehydrated(),
            F\TextInput::make('position')->numeric()->required()->default(99),
            F\TextInput::make('price')->label('Price a month (qəpik, 500 = 5 ₼)')->numeric()->required()->default(0),
            F\TextInput::make('chats_per_month')->numeric()->helperText('Leave empty for no limit.'),
            F\Select::make('library')->label('Guides')->options(['free' => 'Core guides', 'all' => 'Core and in-depth'])->required()->default('free'),
            F\TextInput::make('discount_percent')->numeric()->minValue(0)->maxValue(100)->required()->default(0),
            F\Toggle::make('gynecologist')->label('Gynecologist chats'),
            F\Toggle::make('free_delivery'),
            Tr::tabs(['name' => 'text', 'tagline' => 'text']),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                C\TextColumn::make('position')->sortable(),
                C\TextColumn::make('name.az')->label('Name'),
                C\TextColumn::make('price')->formatStateUsing(fn (int $state) => number_format($state / 100, 2, ',', '').' ₼'),
                C\TextColumn::make('chats_per_month')->placeholder('Unlimited'),
                C\TextColumn::make('library'),
                C\IconColumn::make('gynecologist')->boolean(),
                C\TextColumn::make('discount_percent')->suffix('%'),
                C\IconColumn::make('free_delivery')->boolean(),
            ])
            ->filters([])
            ->defaultSort('position')
            ->recordActions([
                Actions\EditAction::make()->slideOver(),
                Actions\DeleteAction::make()->hidden(fn ($record) => $record->key === 'free')->modalDescription('Members on this plan move to Free.'),
            ])
            ->toolbarActions([

            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePlans::route('/')];
    }
}
