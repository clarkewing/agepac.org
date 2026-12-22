<?php

namespace App\Filament\Resources\Mandates;

use App\Filament\Resources\Mandates\Pages\CreateMandate;
use App\Filament\Resources\Mandates\Pages\EditMandate;
use App\Filament\Resources\Mandates\Pages\ListMandates;
use App\Filament\Resources\Mandates\Schemas\MandateForm;
use App\Filament\Resources\Mandates\Tables\MandatesTable;
use App\Models\Mandate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class MandateResource extends Resource
{
    protected static ?string $model = Mandate::class;

    protected static ?string $slug = 'governance';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'position';

    // Results would show the same names as the users'.
    protected static bool $isGloballySearchable = false;

    public static function getModelLabel(): string
    {
        return __('admin.mandates.label');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.mandates.title');
    }

    public static function getBreadcrumb(): string
    {
        return __('admin.mandates.title');
    }

    /**
     * @param  Mandate|null  $record
     */
    public static function getRecordTitle(?Model $record): string
    {
        return $record?->user->name ?? static::getModelLabel();
    }

    public static function getNavigationGroup(): string
    {
        return __('admin.groups.association');
    }

    public static function form(Schema $schema): Schema
    {
        return MandateForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MandatesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMandates::route('/'),
            'create' => CreateMandate::route('/create'),
            'edit' => EditMandate::route('/{record}/edit'),
        ];
    }
}
