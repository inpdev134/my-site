<?php

namespace App\Filament\Resources\Steps\Pages;

use App\Filament\Resources\Steps\StepResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageSteps extends ManageRecords
{
    protected static string $resource = StepResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
