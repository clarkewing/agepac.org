<?php

use App\Models\User;
use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Support\Uri;

test('admin panel is on squawk subdomain', function () {
    $uri = Uri::route('filament.admin.pages.dashboard');

    expect($uri->host())->toStartWith('squawk.');
});

test('guests are redirected to the login page', function () {
    $this->get(route('filament.admin.pages.dashboard'))
        ->assertRedirect(route('login'));
});

test('users without an admin role cannot access the admin panel', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('filament.admin.pages.dashboard'))
        ->assertForbidden();
});

test('admins can access the admin panel', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('filament.admin.pages.dashboard'))
        ->assertSuccessful();
});

test('the panel follows the session locale', function () {
    $this->actingAs(User::factory()->admin()->create());

    // Default locale: EN
    $this->get(route('filament.admin.pages.dashboard'))
        ->assertSuccessful()
        ->assertSee('Welcome')
        ->assertDontSee('Bonjour');

    $this->withSession(['locale' => 'fr'])
        ->get(route('filament.admin.pages.dashboard'))
        ->assertSuccessful()
        ->assertSee('Bonjour')
        ->assertDontSeeText('Welcome');
});

it('groups the navigation in the session locale', function (string $locale, array $navigation) {
    $this->actingAs(User::factory()->admin()->create());

    $response = $this->withSession(['locale' => $locale])
        ->get(route('filament.admin.pages.dashboard'));

    $groups = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR)
        ->querySelectorAll('.fi-sidebar-nav .fi-sidebar-group');

    expect(collect($groups)->mapWithKeys(fn (Element $group): array => [
        $group->getAttribute('data-group-label') => collect($group->querySelectorAll('.fi-sidebar-item-label'))
            ->map(fn (Element $label): string => trim($label->textContent))
            ->all(),
    ])->all())->toBe($navigation);
})->with([
    'english' => ['en', [
        '' => ['Dashboard'],
        'Content' => ['Pages', 'Navigation'],
        'Association' => ['Users', 'Governance'],
    ]],
    'french' => ['fr', [
        '' => ['Tableau de bord'],
        'Contenu' => ['Pages', 'Navigation'],
        'Association' => ['Utilisateurs', 'Gouvernance'],
    ]],
]);

test('the sidebar links to the admin panel for admins', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('settings.appearance'))
        ->assertSee(route('filament.admin.pages.dashboard'));
});

test('the sidebar does not link to the admin panel for other users', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('settings.appearance'))
        ->assertDontSee(route('filament.admin.pages.dashboard'));
});
