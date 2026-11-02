<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\Pages\Pages\ManagePages;
use App\Filament\Tr;
use App\Models\Page;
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

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocument;

    protected static string|UnitEnum|null $navigationGroup = 'Site';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            F\TextInput::make('slug')->required()->alphaDash()->unique(ignoreRecord: true)->helperText('The page opens at /p/slug.'),
            F\Toggle::make('in_footer')->label('Show in footer')->default(true),
            Tr::tabs(['title' => 'text', 'body' => 'long']),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                C\TextColumn::make('title.az')->label('Title'),
                C\TextColumn::make('slug'),
                C\IconColumn::make('in_footer')->boolean(),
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
        return ['index' => ManagePages::route('/')];
    }
}
