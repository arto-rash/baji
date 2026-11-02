<?php

namespace App\Filament\Resources\Myths;

use App\Filament\Resources\Myths\Pages\ManageMyths;
use App\Filament\Tr;
use App\Models\Article;
use App\Models\Myth;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components as F;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns as C;
use Filament\Tables\Table;
use UnitEnum;

class MythResource extends Resource
{
    protected static ?string $model = Myth::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Myth or fact';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            F\TextInput::make('position')->numeric()->required()->default(99),
            F\Toggle::make('is_true')->label('This statement is a fact')->inline(false),
            F\Select::make('article_slug')->label('Article to link')->options(fn () => Article::orderBy('slug')->pluck('slug', 'slug'))->searchable()->columnSpanFull(),
            Tr::tabs(['statement' => 'long', 'explanation' => 'long']),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                C\TextColumn::make('position')->sortable(),
                C\TextColumn::make('statement.az')->label('Statement')->limit(70),
                C\IconColumn::make('is_true')->label('Fact')->boolean(),
            ])
            ->defaultSort('position')
            ->recordActions([Actions\EditAction::make()->slideOver(), Actions\DeleteAction::make()])
            ->toolbarActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMyths::route('/')];
    }
}
