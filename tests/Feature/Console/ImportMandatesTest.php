<?php

use App\Enums\ClassCourse;
use App\Enums\GoverningBody;
use App\Models\Mandate;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(Mandate::PHOTO_DISK);

    config()->set('public-site.board', [[
        'name' => 'Hugo Bao',
        'title' => 'Président',
        'promotion' => 'CP ATPL 2019',
        'job' => 'OPL Transavia France',
        'linkedin' => 'https://www.linkedin.com/in/hugo',
        'bio' => 'Très investi.',
    ]]);

    config()->set('public-site.council', [[
        'name' => 'Pierre Petaux',
        'title' => 'Ancien Président 2008&#8209;2010',
    ]]);
});

function hugoBao(array $attributes = []): User
{
    return memberNamed('Hugo', 'Bao', ['class_course' => ClassCourse::PREPA_ATPL, 'class_year' => 2019, ...$attributes]);
}

function memberNamed(string $firstName, string $lastName, array $attributes = []): User
{
    return User::factory()->create(['first_name' => $firstName, 'last_name' => $lastName, ...$attributes]);
}

it('imports the board and council with their photos', function () {
    $president = hugoBao();
    $formerPresident = memberNamed('Pierre', 'Pétaux');

    $this->artisan('mandates:import')
        ->expectsOutputToContain('2 mandates imported.')
        ->assertSuccessful();

    expect(Mandate::firstWhere('governing_body', GoverningBody::BOARD))
        ->user->toBe($president)
        ->position->toBe('Président')
        ->job->toBe('OPL Transavia France')
        ->linkedin_url->toBe('https://www.linkedin.com/in/hugo')
        ->bio->toBe('Très investi.')
        ->and(Mandate::firstWhere('governing_body', GoverningBody::COUNCIL))
        ->user->toBe($formerPresident)
        ->position->toBe("Ancien Président 2008\u{2011}2010")
        ->job->toBeNull()
        ->photo_path->toBeNull();

    expect(Storage::disk(Mandate::PHOTO_DISK)->get(Mandate::firstWhere('governing_body', GoverningBody::BOARD)->photo_path))
        ->toBe(file_get_contents(public_path('media/leadership/hugo-bao.jpg')));
});

it('writes nothing on a dry run', function () {
    hugoBao();
    memberNamed('Pierre', 'Petaux');

    $this->artisan('mandates:import', ['--dry-run' => true])
        ->expectsOutputToContain('hugo-bao.jpg')
        ->expectsOutputToContain('Dry run: nothing was written.')
        ->assertSuccessful();

    expect(Mandate::count())->toBe(0)
        ->and(Storage::disk(Mandate::PHOTO_DISK)->allFiles())->toBe([]);
});

it('refuses to import twice', function () {
    Mandate::factory()->create();

    $this->artisan('mandates:import')
        ->expectsOutputToContain('Mandates already exist')
        ->assertFailed();

    expect(Mandate::count())->toBe(1);
});

describe('matching', function () {
    it('writes nothing while someone is not matched', function () {
        hugoBao();

        $this->artisan('mandates:import')
            ->expectsOutputToContain('NOT FOUND')
            ->expectsOutputToContain('1 of 2 people are not matched')
            ->assertFailed();

        expect(Mandate::count())->toBe(0);
    });

    it('tells members sharing a name apart by class', function () {
        memberNamed('Pierre', 'Petaux');
        hugoBao(['class_course' => ClassCourse::EPL_S]);
        $president = hugoBao();

        $this->artisan('mandates:import')
            ->assertSuccessful();

        expect(Mandate::firstWhere('governing_body', GoverningBody::BOARD)->user)->toBe($president);
    });

    it('does not mistake a namesake from another class for the person', function () {
        hugoBao(['class_year' => 1999]);
        memberNamed('Pierre', 'Petaux');

        $this->artisan('mandates:import')
            ->expectsOutputToContain('OTHER CLASS')
            ->assertFailed();

        expect(Mandate::count())->toBe(0);
    });

    it('reports members it cannot tell apart', function () {
        hugoBao();
        memberNamed('Pierre', 'Petaux');
        memberNamed('Pierre', 'Petaux');

        $this->artisan('mandates:import')
            ->expectsOutputToContain('AMBIGUOUS')
            ->assertFailed();
    });

    it('accepts matches made by hand', function () {
        hugoBao();
        $formerPresident = memberNamed('Pierre-Yves', 'Petaux');

        $this->artisan('mandates:import', ['--member' => ["Pierre Petaux={$formerPresident->username}"]])
            ->assertSuccessful();

        expect(Mandate::firstWhere('governing_body', GoverningBody::COUNCIL)->user)->toBe($formerPresident);
    });

    it('refuses a match for someone who is not on the page', function () {
        hugoBao();
        $namesake = memberNamed('Pierre', 'Petaux');

        $this->artisan('mandates:import', ['--member' => ["Pierre Petau={$namesake->username}"]])
            ->expectsOutputToContain('Not on the team page: Pierre Petau.')
            ->assertFailed();

        expect(Mandate::count())->toBe(0);
    });
});
