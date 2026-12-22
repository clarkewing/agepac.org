<?php

use App\Enums\GoverningBody;
use App\Filament\Components\MandatePhotoUpload;
use App\Filament\Resources\Mandates\MandateResource;
use App\Filament\Resources\Mandates\Pages\CreateMandate;
use App\Filament\Resources\Mandates\Pages\EditMandate;
use App\Models\Mandate;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Livewire;
use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Api\PendingAwaitablePage;

beforeEach(function () {
    pest()->browser()->withHost(
        uri(MandateResource::getUrl())->host()
    );

    Storage::fake(Mandate::PHOTO_DISK);
    Storage::fake(FileUploadConfiguration::disk());

    $this->actingAs(User::factory()->admin()->create());
});

function editUrl(Mandate $mandate): string
{
    return MandateResource::getUrl('edit', ['record' => $mandate], isAbsolute: false);
}

// TODO: Introduce a macro instead of this once `pest()->browser()->extend()` becomes available.
function attachPhoto(PendingAwaitablePage $page, UploadedFile $photo): AwaitableWebpage
{
    return $page
        // The field loads after the page, and a photo attached before then is lost.
        ->assertVisible('.mandate-photo-upload .filepond--drop-label label')
        ->attach('.mandate-photo-upload input[type=file]', $photo->getRealPath());
}

/*
|--------------------------------------------------------------------------
| Validation and storage
|--------------------------------------------------------------------------
*/

it('stores photos as webp at the size of their governing body', function (GoverningBody $governingBody) {
    ['width' => $width, 'height' => $height] = $governingBody->photoSize();

    $mandate = Mandate::factory()->create(['governing_body' => $governingBody]);

    Livewire::test(EditMandate::class, ['record' => $mandate->getKey()])
        ->fillForm([
            'bio' => 'Un vrai couteau suisse.',
            'photo_path' => UploadedFile::fake()->image('photo.png', $width * 2, $height * 2),
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Storage::disk(Mandate::PHOTO_DISK)->image($mandate->refresh()->photo_path))
        ->dimensions()->toBe([$width, $height])
        ->mimeType()->toBe('image/webp');
})->with([
    [GoverningBody::BOARD],
    [GoverningBody::COUNCIL],
]);

it('rejects photos smaller than their governing body needs', function (GoverningBody $governingBody, int $width, int $height) {
    Livewire::test(CreateMandate::class)
        ->fillForm(['governing_body' => $governingBody])
        ->fillForm(['photo_path' => UploadedFile::fake()->image('photo.jpg', $width, $height)])
        ->call('create')
        ->assertHasFormErrors([
            'photo_path' => __('admin.mandates.photo.too_small', $governingBody->photoSize()),
        ]);
})->with([
    'board, too narrow' => [GoverningBody::BOARD, 1599, 1200],
    'board, too short' => [GoverningBody::BOARD, 1600, 1199],
    'council' => [GoverningBody::COUNCIL, 399, 399],
]);

it('rejects photos too large to process', function () {
    Livewire::test(CreateMandate::class)
        ->fillForm(['photo_path' => UploadedFile::fake()->image('photo.jpg', 8193, 1200)])
        ->call('create')
        ->assertHasFormErrors([
            'photo_path' => __('admin.mandates.photo.too_large', ['side' => MandatePhotoUpload::MAX_SIDE]),
        ]);
});

it('rejects files which are not photos', function () {
    Livewire::test(CreateMandate::class)
        ->fillForm(['photo_path' => UploadedFile::fake()->create('photo.pdf', 100, 'application/pdf')])
        ->call('create')
        ->assertHasFormErrors([
            'photo_path' => __('admin.mandates.photo.wrong_type'),
        ]);
});

it('requires a stored photo which is too small to be replaced', function () {
    Storage::disk(Mandate::PHOTO_DISK)
        ->put('photo.jpg', UploadedFile::fake()->image('photo.jpg', 400, 400)->getContent());

    $mandate = Mandate::factory()->council()->create(['photo_path' => 'photo.jpg']);

    Livewire::test(EditMandate::class, ['record' => $mandate->getKey()])
        ->fillForm(['governing_body' => GoverningBody::BOARD])
        ->call('save')
        ->assertHasFormErrors([
            'photo_path' => __('admin.mandates.photo.too_small', GoverningBody::BOARD->photoSize()),
        ]);
});

/*
|--------------------------------------------------------------------------
| Cropping
|--------------------------------------------------------------------------
*/

describe('cropping', function () {
    it('opens the cropper for every photo', function (int $width, int $height) {
        $mandate = Mandate::factory()->create();

        attachPhoto(visit(editUrl($mandate)), UploadedFile::fake()->image('photo.jpg', $width, $height))
            ->assertVisible('.cropper-crop-box')
            ->assertNoJavaScriptErrors();
    })->with([
        '4:3 aspect ratio' => [2000, 1500],
        'portrait' => [1600, 2000],
    ]);

    it('draws the guide of the governing body over the photo', function (GoverningBody $governingBody) {
        $mandate = Mandate::factory()->create(['governing_body' => $governingBody]);

        $guide = attachPhoto(visit(editUrl($mandate)), UploadedFile::fake()->image('photo.jpg', 2000, 1500))
            ->assertVisible('.cropper-crop-box')
            ->script("getComputedStyle(document.querySelector('.cropper-crop-box'), '::after').backgroundImage");

        expect($guide)->toMatch("~/{$governingBody->value}[^/]*\.svg~");
    })->with(GoverningBody::cases());

    it('saves the cropped photo', function () {
        $mandate = Mandate::factory()->create();

        attachPhoto(visit(editUrl($mandate)), UploadedFile::fake()->image('photo.jpg', 1600, 2000))
            ->assertVisible('.cropper-crop-box')
            ->click('.fi-fo-file-upload-editor-control-panel-footer button:has-text("Save")')
            ->assertSee('Upload complete')
            ->assertMissing('.cropper-crop-box')
            ->click('Save changes')
            ->assertPathIs('/admin/governance')
            ->assertNoJavaScriptErrors();

        expect(Storage::disk(Mandate::PHOTO_DISK)->image($mandate->refresh()->photo_path)->dimensions())
            ->toBe([1600, 1200]);
    });

    it('refuses files too heavy to upload', function () {
        $photo = UploadedFile::fake()->image('photo.jpg', 2000, 1500);
        file_put_contents($photo->getRealPath(), str_repeat("\0", 12 * 1024 * 1024), FILE_APPEND);

        attachPhoto(visit(editUrl(Mandate::factory()->create())), $photo)
            ->assertSee('File is too large')
            ->assertMissing('.cropper-crop-box')
            ->assertNoJavaScriptErrors();
    });
});
