<?php

namespace App\Filament\Resources\Mandates\Tables;

use App\Filament\Resources\Mandates\Actions\RemoveAction;
use App\Models\Mandate;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MandatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('photo_path')
                    ->label(__('fields.photo.label'))
                    ->disk(Mandate::PHOTO_DISK)
                    ->visibility('public')
                    ->checkFileExistence(false)
                    ->defaultImageUrl(asset('media/pilot-placeholder.svg'))
                    ->circular()
                    ->width('1%'),
                TextColumn::make('user.name')
                    ->label(__('fields.name.label'))
                    ->description(fn (Mandate $record): ?string => $record->user->shortClass())
                    ->searchable(['first_name', 'last_name']),
                TextColumn::make('position')
                    ->label(__('fields.position.label'))
                    ->searchable()
                    ->wrap(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->paginated(false)
            ->recordActions([
                EditAction::make(),
                RemoveAction::make(),
            ]);
    }
}
