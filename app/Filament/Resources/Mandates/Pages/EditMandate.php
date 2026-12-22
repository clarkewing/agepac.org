<?php

namespace App\Filament\Resources\Mandates\Pages;

use App\Filament\Resources\Mandates\Actions\RemoveAction;
use App\Filament\Resources\Mandates\MandateResource;
use Filament\Resources\Pages\EditRecord;

class EditMandate extends EditRecord
{
    protected static string $resource = MandateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            RemoveAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl(parameters: ['tab' => $this->getRecord()->governing_body->value]);
    }
}
