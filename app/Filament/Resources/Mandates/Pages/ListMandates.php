<?php

namespace App\Filament\Resources\Mandates\Pages;

use App\Enums\GoverningBody;
use App\Filament\Resources\Mandates\MandateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListMandates extends ListRecords
{
    protected static string $resource = MandateResource::class;

    public function getTitle(): string
    {
        return __('admin.mandates.title');
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return collect(GoverningBody::cases())
            ->mapWithKeys(fn (GoverningBody $governingBody): array => [
                $governingBody->value => Tab::make($governingBody->getLabel())
                    ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('governing_body', $governingBody)),
            ])
            ->all();
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('admin.mandates.create.title'))
                ->url(fn (): string => MandateResource::getUrl('create', ['governing_body' => $this->activeTab])),
        ];
    }
}
