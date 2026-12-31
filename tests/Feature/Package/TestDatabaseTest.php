<?php

use Illuminate\Support\Facades\DB;

it('runs against the dedicated testing database', function () {
    expect(DB::connection()->getDatabaseName())->toEndWith('_testing');
});
