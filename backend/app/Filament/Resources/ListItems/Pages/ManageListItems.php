<?php

namespace App\Filament\Resources\ListItems\Pages;

use App\Filament\Resources\ListItems\ListItemResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageListItems extends ManageRecords
{
    protected static string $resource = ListItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
