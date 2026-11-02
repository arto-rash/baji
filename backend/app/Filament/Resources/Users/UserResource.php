<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Tr;
use App\Models\User;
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

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'People';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            F\FileUpload::make('avatar')->label('Profile photo')->image()->avatar()->disk('public')->directory('avatars')->maxSize(2048),
            F\TextInput::make('nickname')->required()->maxLength(40),
            F\TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
            F\TextInput::make('password')->password()->revealable()->minLength(8)->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn ($state) => filled($state))->helperText('Leave empty to keep the current one.'),
            F\Select::make('role')->options(['member' => 'Member', 'consultant' => 'Consultant', 'admin' => 'Admin'])->required()->default('member'),
            F\Select::make('plan')->options(fn () => \App\Models\Plan::orderBy('position')->pluck('key', 'key'))->required()->default('free'),
            F\DatePicker::make('plan_renews_at'),
            F\Select::make('age_group')->options(['under_14' => 'Under 14', '14_17' => '14–17', 'adult' => '18+'])->required()->default('adult'),
            F\Select::make('reader')->options(['self' => 'Self', 'parent' => 'Parent', 'partner' => 'Partner', 'other' => 'Other'])->required()->default('self'),
            F\Select::make('locale')->options(['az' => 'AZ', 'ru' => 'RU', 'en' => 'EN'])->required()->default('az'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                C\TextColumn::make('nickname')->searchable(),
                C\TextColumn::make('email')->searchable(),
                C\TextColumn::make('role')->badge(),
                C\TextColumn::make('plan')->badge(),
                C\TextColumn::make('age_group'),
                C\TextColumn::make('created_at')->date()->sortable(),
            ])
            ->filters([Fl\SelectFilter::make('role')->options(['member' => 'Member', 'consultant' => 'Consultant', 'admin' => 'Admin']), Fl\SelectFilter::make('plan')->options(fn () => \App\Models\Plan::pluck('key', 'key')->all())])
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
        return ['index' => ManageUsers::route('/')];
    }
}
