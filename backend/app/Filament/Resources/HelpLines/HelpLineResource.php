<?php

namespace App\Filament\Resources\HelpLines;

use App\Filament\Resources\HelpLines\Pages\ManageHelpLines;
use App\Filament\Tr;
use App\Models\HelpLine;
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

class HelpLineResource extends Resource
{
    protected static ?string $model = HelpLine::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static string|UnitEnum|null $navigationGroup = 'Site';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            F\TextInput::make('number')->required(),
            F\TextInput::make('position')->numeric()->required()->default(99),
            Tr::tabs(['name' => 'text', 'text' => 'long']),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                C\TextColumn::make('position')->sortable(),
                C\TextColumn::make('number'),
                C\TextColumn::make('name.az')->label('Name'),
            ])
            ->filters([])
            ->defaultSort('position')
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
        return ['index' => ManageHelpLines::route('/')];
    }
}
