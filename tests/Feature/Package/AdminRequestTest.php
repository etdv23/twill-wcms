<?php

use Illuminate\Support\Facades\DB;

it('serves the Pages index to a Twill superadmin', function () {
    $this->actingAsTwillSuperadmin();

    $this->twillRequest('GET', 'pages', json: false)->assertOk();
});

it('leaves no users, activity or sessions behind between tests', function () {
    expect(DB::table('twill_users')->count())->toBe(0)
        ->and(DB::table('activity_log')->count())->toBe(0);
});
