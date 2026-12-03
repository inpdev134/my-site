<?php

namespace App\Filament\Resources\ContentLists\Pages;

use App\Filament\Resources\ContentLists\ContentListResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageContentLists extends ManageRecords
{
    protected static string $resource = ContentListResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
