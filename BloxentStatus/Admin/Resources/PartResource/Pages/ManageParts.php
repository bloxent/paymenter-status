<?php

namespace Paymenter\Extensions\Others\BloxentStatus\Admin\Resources\PartResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Paymenter\Extensions\Others\BloxentStatus\Admin\Resources\PartResource;

class ManageParts extends ManageRecords
{
    protected static string $resource = PartResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New')];
    }
}
