<?php

use App\Models\Mandate;
use App\Models\User;

it('lets only those who manage governance manage mandates', function (string $ability) {
    $arguments = in_array($ability, ['viewAny', 'create', 'reorder']) ? Mandate::class : Mandate::factory()->create();

    expect(User::factory()->admin()->create()->can($ability, $arguments))->toBeTrue()
        ->and(User::factory()->create()->can($ability, $arguments))->toBeFalse();
})->with(['viewAny', 'view', 'create', 'update', 'reorder', 'delete']);
