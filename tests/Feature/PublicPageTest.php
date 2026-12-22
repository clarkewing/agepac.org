<?php

use App\Enums\ClassCourse;
use App\Models\Mandate;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake(Mandate::PHOTO_DISK));

describe('team page', function () {
    it('shows the board with their details', function () {
        $mandate = Mandate::factory()
            ->for(User::factory()->state(['class_course' => ClassCourse::EPL_S, 'class_year' => 2022]))
            ->create([
                'position' => 'Trésorier',
                'bio' => 'Très investi.',
                'job' => 'OPL Air France',
                'linkedin_url' => 'https://www.linkedin.com/in/tresorier',
                'photo_path' => 'team/photos/tresorier.webp',
            ]);

        $this->get(route('public.association.team'))
            ->assertOk()
            ->assertSeeInOrder([
                Storage::disk(Mandate::PHOTO_DISK)->url('team/photos/tresorier.webp'),
                $mandate->user->name,
                'Trésorier',
                'EPL/S 2022',
                'OPL Air France',
                'Très investi.',
                'https://www.linkedin.com/in/tresorier',
            ]);
    });

    it('shows the council after the board, each in order', function () {
        Mandate::factory()->council()->create(['position' => 'Ancien Président']);
        Mandate::factory()->create(['position' => 'Trésorier', 'sort_order' => 2]);
        Mandate::factory()->create(['position' => 'Président', 'sort_order' => 1]);

        $this->get(route('public.association.team'))
            ->assertSeeInOrder(['Notre Bureau', 'Président', 'Trésorier', 'Notre Conseil', 'Ancien Président']);
    });

    it('shows a placeholder for members without a photo', function () {
        Mandate::factory()->create();
        Mandate::factory()->council()->create();

        $content = $this->get(route('public.association.team'))->getContent();

        expect(substr_count($content, 'media/pilot-placeholder.svg'))->toBe(2);
    });

    it('escapes what admins write', function () {
        Mandate::factory()->create(['position' => '<b>Président</b>']);
        Mandate::factory()->council()->create(['position' => '<b>Ancien Président</b>']);

        $this->get(route('public.association.team'))
            ->assertSee(['<b>Président</b>', '<b>Ancien Président</b>'])
            ->assertDontSeeHtml(['<b>Président</b>', '<b>Ancien Président</b>']);
    });
});

describe('about page', function () {
    it('shows only the board in the link to the team', function () {
        $board = Mandate::factory()->create(['photo_path' => 'team/photos/board.webp']);
        Mandate::factory()->council()->create(['photo_path' => 'team/photos/council.webp']);

        $this->get(route('public.association.about'))
            ->assertOk()
            ->assertSeeInOrder(['Rencontrez notre équipe', 'team/photos/board.webp', $board->user->name])
            ->assertDontSee('team/photos/council.webp');
    });
});
