<?php

it('returns a successful response', function () {
    $response = $this->get('/');

    $response->assertRedirect(route('billing.report', absolute: false));
});
