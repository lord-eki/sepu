<?php

use Illuminate\Support\Facades\Route;
use Tests\Support\Scenario;

it('serves the contact page', function () {
    $this->get('/contact')->assertOk();
})->group('routes');

it('shows the change password page to a signed-in user', function () {
    $this->actingAs(Scenario::user('member'))->get('/change-password')->assertOk();
})->group('routes');

it('keeps one set of chart of accounts routes', function () {
    expect(Route::has('chart-of-accounts.index'))->toBeTrue()
        ->and(Route::has('finance.coa.index'))->toBeFalse();
})->group('routes');
