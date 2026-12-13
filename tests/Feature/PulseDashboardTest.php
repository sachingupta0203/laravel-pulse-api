<?php

it('leaves Pulse\'s /pulse route alone by default', function () {
    expect(collect(app('router')->getRoutes()->getRoutes())->contains(fn ($r) => $r->uri() === 'pulse'))->toBeTrue();
});
