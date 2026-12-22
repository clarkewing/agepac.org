<?php

use App\Enums\GoverningBody;

it('provides a label', function (GoverningBody $case, string $label) {
    app()->setLocale('fr');

    expect($case->getLabel())->toBe($label);
})->with([
    [GoverningBody::BOARD, 'Bureau'],
    [GoverningBody::COUNCIL, 'Conseil'],
]);
