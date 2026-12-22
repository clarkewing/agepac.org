<?php

namespace App\Filament\Resources\Mandates\Actions;

use App\Models\Mandate;
use Filament\Actions\DeleteAction;

/**
 * Takes a member out of their governing body, leaving their account alone.
 */
class RemoveAction extends DeleteAction
{
    public static function getDefaultName(): ?string
    {
        return 'remove';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('admin.mandates.actions.remove.label'))
            ->modalHeading(fn (Mandate $record): string => __('admin.mandates.actions.remove.modal.heading', ['name' => $record->user->name]))
            ->modalDescription(__('admin.mandates.actions.remove.modal.description'))
            ->modalSubmitActionLabel(__('admin.mandates.actions.remove.label'))
            ->successNotificationTitle(__('admin.mandates.actions.remove.success'));
    }
}
