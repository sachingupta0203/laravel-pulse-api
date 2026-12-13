<?php

it('registers no routes when disabled', function () {
    $this->allowPulse();

    $this->getJson('/api/pulse/v1/cache')->assertNotFound();
});
