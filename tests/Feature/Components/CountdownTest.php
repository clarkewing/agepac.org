<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rendering
|--------------------------------------------------------------------------
*/

it('renders the running slot with the initial duration and the done slot', function () {
    $this->freezeTime();
    $until = now()->addSeconds(42)->getTimestamp();

    $html = Blade::render(<<<'BLADE'
        <x-countdown :$until>
            Try again in :countdown.
            <x-slot:done>You can try again now.</x-slot:done>
        </x-countdown>
        BLADE, ['until' => $until]);

    expect($html)
        ->toContain("until: {$until}")
        ->toContain("locale: 'en'")
        ->toContain('Try again in <span x-text="countdown()">42 seconds</span>.')
        ->toContain('You can try again now.');
});

it('formats the initial duration in the current locale', function () {
    $this->freezeTime();
    app()->setLocale('fr');

    $html = Blade::render('<x-countdown :$until>:countdown</x-countdown>', [
        'until' => now()->addSeconds(42)->getTimestamp(),
    ]);

    expect($html)
        ->toContain("locale: 'fr'")
        ->toContain('>42 secondes</span>');
});

it('shows no time left once the moment has passed', function () {
    $this->freezeTime();

    $html = Blade::render('<x-countdown :$until>:countdown</x-countdown>', [
        'until' => now()->subSeconds(10)->getTimestamp(),
    ]);

    expect($html)->toContain('>0 seconds</span>');
});

it('renders no done slot when none is given', function () {
    $html = Blade::render('<x-countdown :$until>:countdown</x-countdown>', [
        'until' => now()->addMinute()->getTimestamp(),
    ]);

    expect($html)->not->toContain('x-show="remaining === 0"');
});

it('passes attributes through to its root element', function () {
    $html = Blade::render('<x-countdown :$until class="block" wire:key="resend-1">:countdown</x-countdown>', [
        'until' => now()->addMinute()->getTimestamp(),
    ]);

    expect($html)->toMatch('/<span[^>]*class="block"[^>]*wire:key="resend-1"/');
});

/*
|--------------------------------------------------------------------------
| Behavior
|--------------------------------------------------------------------------
*/

it('reveals the done slot once the countdown reaches zero', function () {
    countdownPage(seconds: 3);

    $page = visit('/countdown')
        ->assertSee('3 seconds')
        ->assertDontSee('You can try again now.');

    $page->script('secondsElapsed = 1');

    $page->assertSee('2 seconds') // Automatically waits for the text to appear
        ->assertDontSee('You can try again now.');

    $page->script('secondsElapsed = 3');

    $page->assertSee('You can try again now.')
        ->assertDontSee('seconds')
        ->assertNoJavaScriptErrors();
});

it('switches from minutes to seconds as it counts down', function () {
    countdownPage(seconds: 62);

    $page = visit('/countdown')
        ->assertSee('2 minutes');

    $page->script('secondsElapsed = 3');

    $page->assertSee('59 seconds') // Automatically waits for the text to appear
        ->assertNoJavaScriptErrors();
});

it('formats the live duration in the current locale', function () {
    countdownPage(seconds: 62, locale: 'fr');

    $page = visit('/countdown')
        ->assertSee('2 minutes');

    $page->script('secondsElapsed = 3');

    $page->assertSee('59 secondes') // Automatically waits for the text to appear
        ->assertNoJavaScriptErrors();
});

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

/**
 * Serve a page with a countdown on it, inside the auth layout so Alpine and
 * the countdown component's script are loaded.
 *
 * The browser's clock stands still until a test sets `secondsElapsed`, so that
 * a slow page load can't use up the countdown before the first assertion.
 */
function countdownPage(int $seconds, string $locale = 'en'): void
{
    $now = now()->getTimestamp();

    Route::get('/countdown', function () use ($now, $seconds, $locale): string {
        app()->setLocale($locale);

        return Blade::render(<<<'BLADE'
            <x-layouts::auth>
                <script>
                    window.secondsElapsed = 0;
                    Date.now = () => ({{ $now }} + window.secondsElapsed) * 1000;
                </script>

                <x-countdown :$until>
                    Try again in :countdown.
                    <x-slot:done>You can try again now.</x-slot:done>
                </x-countdown>
            </x-layouts::auth>
            BLADE, ['now' => $now, 'until' => $now + $seconds]);
    })->middleware('web');
}
