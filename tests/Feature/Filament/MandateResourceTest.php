<?php

use App\Enums\ClassCourse;
use App\Enums\GoverningBody;
use App\Filament\Resources\Mandates\Actions\RemoveAction;
use App\Filament\Resources\Mandates\MandateResource;
use App\Filament\Resources\Mandates\Pages\CreateMandate;
use App\Filament\Resources\Mandates\Pages\EditMandate;
use App\Filament\Resources\Mandates\Pages\ListMandates;
use App\Models\Mandate;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    pest()->browser()->withHost(
        uri(MandateResource::getUrl())->host()
    );

    Storage::fake(Mandate::PHOTO_DISK);

    $this->actingAs(User::factory()->admin()->create());
});

describe('list', function () {
    it('lists the board and the council in separate tabs', function () {
        $board = Mandate::factory()->create();
        $council = Mandate::factory()->council()->create();

        Livewire::test(ListMandates::class)
            ->assertCanSeeTableRecords([$board])
            ->assertCanNotSeeTableRecords([$council])
            ->set('activeTab', GoverningBody::COUNCIL->value)
            ->assertCanSeeTableRecords([$council])
            ->assertCanNotSeeTableRecords([$board]);
    });

    it('finds mandates by member name', function () {
        $zoe = Mandate::factory()
            ->for(User::factory()->state(['first_name' => 'Zoé', 'last_name' => 'Kouvelas']))
            ->create();
        $louis = Mandate::factory()
            ->for(User::factory()->state(['first_name' => 'Louis', 'last_name' => 'Geig']))
            ->create();

        Livewire::test(ListMandates::class)
            ->searchTable('Kouvelas')
            ->assertCanSeeTableRecords([$zoe])
            ->assertCanNotSeeTableRecords([$louis]);
    });

    it('reorders mandates', function () {
        [$first, $second] = Mandate::factory()->count(2)->create();

        Livewire::test(ListMandates::class)
            ->assertCanSeeTableRecords([$first, $second], inOrder: true)
            ->call('reorderTable', [$second->getKey(), $first->getKey()])
            ->assertCanSeeTableRecords([$second, $first], inOrder: true);
    });

    it('starts a new mandate in the governing body being viewed', function () {
        Livewire::test(ListMandates::class)
            ->set('activeTab', GoverningBody::COUNCIL->value)
            ->assertActionHasUrl(CreateAction::class, MandateResource::getUrl('create', ['governing_body' => 'council']));

        Livewire::withQueryParams(['governing_body' => 'council'])
            ->test(CreateMandate::class)
            ->assertFormSet(['governing_body' => GoverningBody::COUNCIL]);
    });
});

describe('form', function () {
    it('creates a board mandate', function () {
        Livewire::test(CreateMandate::class)
            ->fillForm([
                'user_id' => ($member = User::factory()->create())->getKey(),
                'position' => 'Trésorier',
                'job' => 'OPL Air France',
                'linkedin_url' => 'https://www.linkedin.com/in/tresorier',
                'bio' => 'Un vrai couteau suisse.',
                'photo_path' => UploadedFile::fake()->image('photo.jpg', 2000, 1500),
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(MandateResource::getUrl(parameters: ['tab' => 'board']));

        expect($mandate = Mandate::sole())
            ->user->toBe($member)
            ->governing_body->toBe(GoverningBody::BOARD)
            ->position->toBe('Trésorier')
            ->job->toBe('OPL Air France')
            ->linkedin_url->toBe('https://www.linkedin.com/in/tresorier')
            ->bio->toBe('Un vrai couteau suisse.');

        Storage::disk(Mandate::PHOTO_DISK)
            ->assertExists($mandate->photo_path);
    });

    it('asks for board details only on the board', function () {
        Livewire::test(CreateMandate::class)
            ->assertFormFieldVisible('job')
            ->assertFormFieldVisible('linkedin_url')
            ->assertFormFieldVisible('bio')
            ->fillForm(['governing_body' => GoverningBody::COUNCIL])
            ->assertFormFieldHidden('job')
            ->assertFormFieldHidden('linkedin_url')
            ->assertFormFieldHidden('bio');
    });

    it('requires a bio only on the board', function () {
        Livewire::test(CreateMandate::class)
            ->call('create')
            ->assertHasFormErrors(['bio' => 'required'])
            ->fillForm(['governing_body' => GoverningBody::COUNCIL])
            ->call('create')
            ->assertHasNoFormErrors(['bio']);
    });

    it('offers members by name and class', function () {
        $member = User::factory()->create([
            'first_name' => 'Zoé',
            'last_name' => 'Kouvelas',
            'class_course' => ClassCourse::EPL_U,
            'class_year' => 2022,
        ]);

        Livewire::test(CreateMandate::class)
            ->assertFormFieldExists('user_id', fn (Select $field): bool => $field->getSearchResults('Kouvelas') === [
                $member->getKey() => 'Zoé Kouvelas · EPL/U 2022',
            ]);
    });

    it('does not offer members awaiting approval', function () {
        User::factory()->pendingApproval()->create(['last_name' => 'Kouvelas']);

        Livewire::test(CreateMandate::class)
            ->assertFormFieldExists('user_id', fn (Select $field): bool => empty($field->getSearchResults('Kouvelas')));
    });

    it('rejects links which do not lead to linkedin', function (string $url) {
        Livewire::test(CreateMandate::class)
            ->fillForm(['linkedin_url' => $url])
            ->call('create')
            ->assertHasFormErrors(['linkedin_url' => 'regex']);
    })->with([
        'another site' => 'https://example.com/linkedin.com/',
        'a lookalike' => 'https://notlinkedin.com/in/hugo',
        'a script' => 'javascript:alert(1)',
    ]);

    it('keeps the photo when editing other details', function () {
        Storage::disk(Mandate::PHOTO_DISK)->put(
            'photo.jpg',
            UploadedFile::fake()->image('photo.jpg', 1600, 1200)->getContent(),
        );

        $mandate = Mandate::factory()->create(['photo_path' => 'photo.jpg']);

        Livewire::test(EditMandate::class, ['record' => $mandate->getKey()])
            ->fillForm(['position' => 'Présidente'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect(MandateResource::getUrl(parameters: ['tab' => 'board']));

        expect($mandate->refresh())
            ->position->toBe('Présidente')
            ->photo_path->toBe('photo.jpg');
    });
});

it('names the member being edited', function () {
    $mandate = Mandate::factory()
        ->for(User::factory()->state(['first_name' => 'Zoé', 'last_name' => 'Kouvelas']))
        ->create();

    Livewire::test(EditMandate::class, ['record' => $mandate->getKey()])
        ->assertSee('Edit Zoé Kouvelas');
});

it('leaves members to the users in the global search', function () {
    $mandate = Mandate::factory()->create();

    $results = Filament::getGlobalSearchProvider()->getResults($mandate->user->last_name);

    expect($results->getCategories()->keys()->all())->toBe(['users']);
});

it('removes a member without deleting their account', function () {
    $mandate = Mandate::factory()->create();

    Livewire::test(EditMandate::class, ['record' => $mandate->getKey()])
        ->mountAction(RemoveAction::class)
        ->assertMountedActionModalSee("Remove {$mandate->user->name} from governance?")
        ->callMountedAction()
        ->assertNotified(__('admin.mandates.actions.remove.success'));

    expect($mandate->exists())->toBeFalse()
        ->and($mandate->user->exists())->toBeTrue();
});
