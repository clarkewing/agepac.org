<?php

namespace App\Filament\Resources\Mandates\Schemas;

use App\Enums\GoverningBody;
use App\Filament\Components\MandatePhotoUpload;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class MandateForm
{
    public static function configure(Schema $schema): Schema
    {
        $isIn = fn (GoverningBody $governingBody): callable => fn (Get $get): bool => $get->enum('governing_body', GoverningBody::class, isNullable: true) === $governingBody;

        return $schema
            ->columns(['lg' => 2])
            ->components([
                Section::make(__('admin.mandates.sections.position'))
                    ->components([
                        ToggleButtons::make('governing_body')
                            ->label(__('fields.governing-body.label'))
                            ->options(GoverningBody::class)
                            ->default(fn (): GoverningBody => GoverningBody::tryFrom((string) request()->query('governing_body')) ?? GoverningBody::BOARD)
                            ->grouped()
                            ->live()
                            ->required(),
                        Select::make('user_id')
                            ->label(__('fields.member.label'))
                            ->relationship('user', 'last_name', fn (Builder $query): Builder => $query->approved())
                            ->getOptionLabelFromRecordUsing(fn (User $record): string => implode(' · ', array_filter([$record->name, $record->shortClass()])))
                            ->searchable(['first_name', 'last_name'])
                            ->helperText(__('admin.mandates.help.member'))
                            ->required(),
                        TextInput::make('position')
                            ->label(__('fields.position.label'))
                            ->helperText(__('admin.mandates.help.position'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('job')
                            ->label(__('fields.job.label'))
                            ->placeholder(__('fields.job.placeholder'))
                            ->visible($isIn(GoverningBody::BOARD))
                            ->maxLength(255),
                        TextInput::make('linkedin_url')
                            ->label(__('fields.linkedin-url.label'))
                            ->placeholder('https://www.linkedin.com/in/…')
                            ->visible($isIn(GoverningBody::BOARD))
                            ->url()
                            ->regex('~^https://([a-z]+\.)?linkedin\.com/~i')
                            ->maxLength(255),
                        Textarea::make('bio')
                            ->label(__('fields.bio.label'))
                            ->visible($isIn(GoverningBody::BOARD))
                            ->required()
                            ->rows(5)
                            ->maxLength(1000),
                    ]),
                Section::make(__('fields.photo.label'))
                    ->components(array_map(
                        fn (GoverningBody $governingBody): MandatePhotoUpload => MandatePhotoUpload::make("{$governingBody->value}_photo")
                            ->statePath('photo_path')
                            ->key("{$governingBody->value}_photo")
                            ->governingBody($governingBody)
                            ->label(__('fields.photo.label'))
                            ->hiddenLabel()
                            ->helperText(__("admin.mandates.photo.guide.{$governingBody->value}"))
                            ->visible($isIn($governingBody)),
                        GoverningBody::cases(),
                    )),
            ]);
    }
}
