<?php

namespace App\Models;

use App\Enums\GoverningBody;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Image\Image;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * A mandate a member currently holds on the board or the council. It is
 * descriptive only: permissions come from the member's role.
 */
#[Fillable([
    'user_id',
    'governing_body',
    'position',
    'bio',
    'job',
    'linkedin_url',
    'photo_path',
    'sort_order',
])]
class Mandate extends Model
{
    use HasFactory;

    /**
     * The disk holding photos, which are shown on the public site.
     */
    const string PHOTO_DISK = 'cdn';

    protected static function booted(): void
    {
        // A mandate joins the end of its governing body, whether new or moved there.
        static::saving(function (Mandate $mandate): void {
            if ($mandate->isDirty('governing_body') && ! $mandate->isDirty('sort_order')) {
                $mandate->sort_order = static::query()->where('governing_body', $mandate->governing_body)->max('sort_order') +
                                       1;
            }
        });

        static::updated(function (Mandate $mandate): void {
            if ($mandate->wasChanged('photo_path')) {
                static::deletePhoto($mandate->getOriginal('photo_path'));
            }
        });

        static::deleted(function (Mandate $mandate): void {
            static::deletePhoto($mandate->photo_path);
        });
    }

    protected function casts(): array
    {
        return [
            'governing_body' => GoverningBody::class,
            'sort_order' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The members of a governing body, in the order the public site shows them.
     */
    #[Scope]
    protected function ofGoverningBody(Builder $query, GoverningBody $governingBody): void
    {
        $query->where('governing_body', $governingBody)->orderBy('sort_order');
    }

    /**
     * The address of the photo, or of a placeholder when there is none.
     */
    public function photoUrl(): string
    {
        return is_null($this->photo_path)
            ? asset('media/pilot-placeholder.svg')
            : Storage::disk(static::PHOTO_DISK)->url($this->photo_path);
    }

    /**
     * @return string The path of the photo on the photo disk.
     */
    public static function storePhoto(Image $photo): string
    {
        return $photo->store('team/photos', static::PHOTO_DISK)
            ?: throw new RuntimeException('Failed to store the photo.');
    }

    protected static function deletePhoto(?string $path): void
    {
        if (is_null($path)) {
            return;
        }

        Storage::disk(static::PHOTO_DISK)->delete($path);
    }
}
