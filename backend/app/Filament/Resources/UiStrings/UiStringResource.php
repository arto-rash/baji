<?php

namespace App\Filament\Resources\UiStrings;

use App\Filament\Resources\UiStrings\Pages\ManageUiStrings;
use App\Filament\Tr;
use App\Models\UiString;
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

class UiStringResource extends Resource
{
    protected static ?string $model = UiString::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLanguage;

    protected static string|UnitEnum|null $navigationGroup = 'Site';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Site text';

    protected static ?string $modelLabel = 'text';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            F\TextInput::make('key')->disabled()->dehydrated(false)->columnSpanFull(),
            F\Textarea::make('az')->label('Azərbaycan')->rows(3)->required()->columnSpanFull(),
            F\Textarea::make('ru')->label('Русский')->rows(3)->required()->columnSpanFull(),
            F\Textarea::make('en')->label('English')->rows(3)->required()->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                C\TextColumn::make('key')->searchable()->sortable(),
                C\TextColumn::make('az')->limit(70)->searchable(),
                C\TextColumn::make('en')->limit(50)->searchable(),
            ])
            ->filters([])
            ->recordActions([
                Actions\EditAction::make()->slideOver(),
                Actions\DeleteAction::make()->label('Reset')->modalDescription('Goes back to the built-in text.'),
            ])
            ->toolbarActions([

            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageUiStrings::route('/')];
    }
}
