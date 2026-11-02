<?php

namespace App\Filament\Resources\Consultants;

use App\Filament\Resources\Consultants\Pages\ManageConsultants;
use App\Filament\Tr;
use App\Models\Consultant;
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

class ConsultantResource extends Resource
{
    protected static ?string $model = Consultant::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'People';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            F\Select::make('user_id')->label('Login account')->relationship('user', 'email')->searchable()->preload()->required()->unique(ignoreRecord: true),
            F\TextInput::make('name')->required(),
            F\Select::make('kind')->options(['advisor' => 'Health advisor', 'psychologist' => 'Psychologist', 'midwife' => 'Midwife', 'gynecologist' => 'Gynecologist'])->required(),
            F\TextInput::make('years')->numeric()->required()->default(5),
            F\CheckboxList::make('languages')->options(['az' => 'AZ', 'ru' => 'RU', 'en' => 'EN'])->columns(3)->required(),
            Tr::tabs(['bio' => 'long']),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                C\TextColumn::make('name')->searchable(),
                C\TextColumn::make('kind')->badge(),
                C\TextColumn::make('years'),
                C\TextColumn::make('user.email')->label('Login'),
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
        return ['index' => ManageConsultants::route('/')];
    }
}
