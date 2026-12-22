<?php

namespace App\Filament\Resources\Mandates\Pages;

use App\Filament\Resources\Mandates\MandateResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreateMandate extends CreateRecord
{
    protected static string $resource = MandateResource::class;

    public function getTitle(): string
    {
        return __('admin.mandates.create.title');
    }

    public function getBreadcrumb(): string
    {
        return __('admin.mandates.create.submit');
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()
            ->label(__('admin.mandates.create.submit'));
    }

    protected function getCreateAnotherFormAction(): Action
    {
        return parent::getCreateAnotherFormAction()
            ->label(__('admin.mandates.create.create_another'));
    }

    protected function getCreatedNotificationTitle(): string
    {
        return __('admin.mandates.create.success');
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl(parameters: ['tab' => $this->getRecord()->governing_body->value]);
    }
}
