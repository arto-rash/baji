<?php

namespace App\Filament\Resources\Myths\Pages;

use App\Filament\Resources\Myths\MythResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMyths extends ManageRecords
{
    protected static string $resource = MythResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->slideOver()];
    }
}
