<?php

namespace App\Filament\Resources\Conversations;

use App\Filament\Resources\Conversations\Pages\ManageConversations;
use App\Filament\Tr;
use App\Models\Conversation;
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

class ConversationResource extends Resource
{
    protected static ?string $model = Conversation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxStack;

    protected static string|UnitEnum|null $navigationGroup = 'People';

    protected static ?int $navigationSort = 3;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            I\TextEntry::make('subject')->columnSpanFull(),
            I\TextEntry::make('user.nickname')->label('Member'),
            I\TextEntry::make('consultant.name'),
            I\RepeatableEntry::make('messages')->schema([
                I\TextEntry::make('sender.nickname')->label('From'),
                I\TextEntry::make('body')->label('Message'),
            ])->columnSpanFull(),
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            F\TextInput::make('subject')->required()->maxLength(140)->columnSpanFull(),
            F\Select::make('status')->options(['waiting' => 'Waiting', 'answered' => 'Answered', 'closed' => 'Closed'])->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                C\TextColumn::make('subject')->limit(60)->searchable(),
                C\TextColumn::make('user.nickname')->label('Member'),
                C\TextColumn::make('consultant.name'),
                C\IconColumn::make('anonymous')->boolean(),
                C\TextColumn::make('status')->badge(),
                C\TextColumn::make('last_message_at')->dateTime()->sortable(),
            ])
            ->filters([])
            ->defaultSort('last_message_at', 'desc')
            ->recordActions([
                Actions\ViewAction::make()->slideOver(),
                Actions\EditAction::make()->slideOver(),
                Actions\DeleteAction::make(),
            ])
            ->toolbarActions([
                Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageConversations::route('/')];
    }
}
