<?php

namespace App\Filament\Components;

use App\Enums\GoverningBody;
use App\Models\Mandate;
use Closure;
use Filament\Forms\Components\FileUpload;
use Illuminate\Support\Facades\Image;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Dimensions;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * A FileUpload which has every photo cropped to its governing body's shape,
 * over a guide showing where the face goes on the public team page. The guides
 * are drawn by the admin theme.
 */
class MandatePhotoUpload extends FileUpload
{
    /**
     * The largest file accepted, in kilobytes. Livewire refuses more by default.
     */
    const int MAX_FILE_SIZE = 12 * 1024;

    /**
     * The longest side accepted, in pixels. Resizing takes memory in proportion
     * to a photo's area; this leaves room for those of 48 megapixel phones.
     */
    const int MAX_SIDE = 8192;

    protected GoverningBody $governingBody = GoverningBody::BOARD;

    protected function setUp(): void
    {
        parent::setUp();

        $this->disk(Mandate::PHOTO_DISK);

        $this->visibility('public');

        $this->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->maxSize(static::MAX_FILE_SIZE);

        $this->automaticallyOpenImageEditorForAspectRatio();

        $this->rule(function (): Dimensions {
            ['width' => $width, 'height' => $height] = $this->governingBody->photoSize();

            return Rule::dimensions()->minWidth($width)->minHeight($height);
        })->validationMessages([
            'dimensions' => fn (): string => $this->getTooSmallMessage(),
            'mimetypes' => fn (): string => __('admin.mandates.photo.wrong_type'),
        ]);

        $this->rule(fn (): Closure => function (string $attribute, TemporaryUploadedFile $value, Closure $fail): void {
            [$width, $height] = $value->dimensions() ?: [0, 0];

            if (max($width, $height) > static::MAX_SIDE) {
                $fail(__('admin.mandates.photo.too_large', ['side' => static::MAX_SIDE]));
            }
        });

        $this->saveUploadedFileUsing(
            fn (TemporaryUploadedFile $file): string => Mandate::storePhoto(
                Image::fromBytes($file->get())
                    ->cover(...$this->governingBody->photoSize())
                    ->toWebp()
                    ->quality(85),
            ),
        );

        $this->extraAttributes(fn (): array => [
            'class' => "mandate-photo-upload mandate-photo-upload-{$this->governingBody->value}",
        ]);

        // Open the editor if an image hasn't yet been through the cropper.
        $this->extraAlpineAttributes([
            'x-init' => <<<'JS'
                const hasExpectedRatio = $data.checkImageAspectRatio.bind($data)

                $data.checkImageAspectRatio = async (file) =>
                    /-v\d+\.[^.]+$/.test(file.name) && await hasExpectedRatio(file)
                JS,
        ]);
    }

    public function governingBody(GoverningBody $governingBody): static
    {
        $this->governingBody = $governingBody;

        return $this;
    }

    /**
     * Filament only validates new uploads, so photos already stored are checked
     * here: imported ones can be too small, as can those of a mandate moved to
     * another governing body.
     *
     * @return array<mixed>
     */
    public function getValidationRules(): array
    {
        return [
            ...parent::getValidationRules(),
            function (string $attribute, array $value, Closure $fail): void {
                ['width' => $minWidth, 'height' => $minHeight] = $this->governingBody->photoSize();

                foreach (array_filter($value, is_string(...)) as $path) {
                    [$width, $height] = $this->getDisk()->image($path)->dimensions();

                    if ($width < $minWidth || $height < $minHeight) {
                        $fail($this->getTooSmallMessage());
                    }
                }
            },
        ];
    }

    protected function getTooSmallMessage(): string
    {
        return __('admin.mandates.photo.too_small', $this->governingBody->photoSize());
    }

    public function getImageAspectRatio(): string
    {
        return implode(':', $this->governingBody->photoSize());
    }
}
