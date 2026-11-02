<?php

namespace App\Filament\Resources\HelpLines\Pages;

use App\Filament\Resources\HelpLines\HelpLineResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageHelpLines extends ManageRecords
{
    protected static string $resource = HelpLineResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->slideOver()];
    }
}
