<?php

use Sachin\PulseApi\Support\Key;

it('decodes JSON array keys', function () {
    expect(Key::decode('["select 1","a.php:1"]', 2))->toBe(['select 1', 'a.php:1']);
});

it('pads missing parts with null', function () {
    expect(Key::decode('["GET","/x"]', 3))->toBe(['GET', '/x', null]);
});

it('treats a non-JSON key as the first part instead of throwing', function () {
    expect(Key::decode('not json', 2))->toBe(['not json', null])
        ->and(Key::decode('{"a":1}', 2))->toBe(['{"a":1}', null]);
});
