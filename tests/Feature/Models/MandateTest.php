<?php

use App\Enums\GoverningBody;
use App\Models\Mandate;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Facades\Storage;

describe('sorting', function () {
    it('joins the end of its governing body', function () {
        Mandate::factory()->create(['sort_order' => 4]);
        Mandate::factory()->council()->create(['sort_order' => 9]);

        expect(Mandate::factory()->create()->sort_order)->toBe(5);
    });

    it('joins the end of the governing body it is moved to', function () {
        $mandate = Mandate::factory()->create();
        Mandate::factory()->council()->create(['sort_order' => 9]);

        $mandate->update(['governing_body' => GoverningBody::COUNCIL]);

        expect($mandate->sort_order)->toBe(10);
    });

    it('keeps its place when other details change', function () {
        $mandate = Mandate::factory()->create(['sort_order' => 1]);
        Mandate::factory()->create(['sort_order' => 2]);

        $mandate->update(['position' => 'Trésorier']);

        expect($mandate->sort_order)->toBe(1);
    });
});

it('lists the members of a governing body in order', function () {
    $second = Mandate::factory()->create(['sort_order' => 2]);
    $first = Mandate::factory()->create(['sort_order' => 1]);
    Mandate::factory()->council()->create();

    expect(Mandate::ofGoverningBody(GoverningBody::BOARD)->pluck('id')->all())
        ->toBe([$first->id, $second->id]);
});

describe('photos', function () {
    beforeEach(fn () => Storage::fake(Mandate::PHOTO_DISK));

    it('stores photos on the photo disk', function () {
        $photo = Image::fromUpload(UploadedFile::fake()->image('photo.jpg'));

        $path = Mandate::storePhoto($photo);

        expect($path)->toStartWith('team/photos/');
        Storage::disk(Mandate::PHOTO_DISK)
            ->assertExists($path, $photo->toBytes());
    });

    it('fails when a photo cannot be stored', function () {
        Storage::shouldReceive('disk->put')->andReturnFalse();

        Mandate::storePhoto(
            Image::fromUpload(UploadedFile::fake()->image('photo.jpg')),
        );
    })->throws(RuntimeException::class, 'Failed to store the photo.');

    it('deletes its previous photo when it is replaced', function () {
        Storage::disk(Mandate::PHOTO_DISK)->put('old.jpg', 'old');
        Storage::disk(Mandate::PHOTO_DISK)->put('new.jpg', 'new');

        Mandate::factory()->create(['photo_path' => 'old.jpg'])
            ->update(['photo_path' => 'new.jpg']);

        Storage::disk(Mandate::PHOTO_DISK)
            ->assertMissing('old.jpg')
            ->assertExists('new.jpg');
    });

    it('keeps its photo when other details change', function () {
        Storage::disk(Mandate::PHOTO_DISK)->put('photo.jpg', 'photo');

        Mandate::factory()->create(['photo_path' => 'photo.jpg'])
            ->update(['position' => 'Trésorier']);

        Storage::disk(Mandate::PHOTO_DISK)
            ->assertExists('photo.jpg');
    });

    it('deletes its photo when it is deleted', function () {
        Storage::disk(Mandate::PHOTO_DISK)->put('photo.jpg', 'photo');

        Mandate::factory()->create(['photo_path' => 'photo.jpg'])
            ->delete();

        Storage::disk(Mandate::PHOTO_DISK)
            ->assertMissing('photo.jpg');
    });

    it('is deleted along with its photo when the member is deleted', function () {
        Storage::disk(Mandate::PHOTO_DISK)->put('photo.jpg', 'photo');

        $user = User::factory()->create();
        Mandate::factory()->for($user)->create(['photo_path' => 'photo.jpg']);

        $user->delete();

        expect(Mandate::count())->toBe(0);
        Storage::disk(Mandate::PHOTO_DISK)
            ->assertMissing('photo.jpg');
    });
});
