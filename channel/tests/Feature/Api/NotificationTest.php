<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('api notifications are exposed for the authenticated customer', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/v1/me/notifications')
        ->assertOk()
        ->assertJsonPath('data.0.status', 'Jatuh Tempo')
        ->assertJsonStructure([
            'data' => [
                ['id', 'loan_id', 'status', 'title', 'message', 'read_at', 'created_at'],
            ],
        ]);
});
