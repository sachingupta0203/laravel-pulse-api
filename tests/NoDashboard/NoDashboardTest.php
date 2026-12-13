<?php

it('removes the /pulse dashboard route but keeps the API', function () {
    $this->allowPulse();

    $this->get('/pulse')->assertNotFound();
    $this->getJson('/api/pulse/v1/cache')->assertOk();
});
