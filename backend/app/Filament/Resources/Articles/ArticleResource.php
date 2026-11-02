<?php

namespace App\Filament\Resources\Articles;

use App\Filament\Resources\Articles\Pages\ManageArticles;
use App\Filament\Tr;
use App\Models\Article;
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

class ArticleResource extends Resource
{
    protected static ?string $model = Article::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            F\Select::make('chapter_id')->relationship('chapter', 'slug')->required()->preload(),
            F\TextInput::make('slug')->required()->alphaDash()->unique(ignoreRecord: true),
            F\TextInput::make('position')->numeric()->required()->default(99),
            F\TextInput::make('minutes')->numeric()->required()->default(3),
            F\Select::make('tier')->options(['free' => 'Free', 'plus' => 'In-depth (paid plans)'])->required()->default('free'),
            Tr::tabs(['title' => 'text', 'summary' => 'long', 'body' => 'long', 'see_doctor' => 'long?']),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                C\TextColumn::make('title.az')->label('Title')->limit(60)->searchable(query: fn ($query, string $search) => $query->where('search_text', 'like', '%'.\App\Support\Search::normalize($search).'%')),
                C\TextColumn::make('chapter.slug')->label('Chapter')->sortable(),
                C\TextColumn::make('tier')->badge(),
                C\TextColumn::make('minutes'),
            ])
            ->filters([Fl\SelectFilter::make('chapter')->relationship('chapter', 'slug'), Fl\SelectFilter::make('tier')->options(['free' => 'Free', 'plus' => 'In-depth'])])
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
        return ['index' => ManageArticles::route('/')];
    }
}
