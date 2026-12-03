<?php

use App\Services\Sms\AfricasTalkingGateway;
use App\Services\Sms\LogSmsGateway;
use Illuminate\Support\Facades\Http;
use Tests\Support\SmsFakes;

beforeEach(function () {
    config(['sms.africastalking.username' => 'sacco', 'sms.africastalking.api_key' => 'secret', 'sms.africastalking.sandbox' => false]);
});

it('reports a message accepted by Africa\'s Talking and keeps its reference', function () {
    Http::fake(['*' => Http::response(SmsFakes::africasTalking(101, 'Success', 'ATXid_123'), 201)]);

    $result = (new AfricasTalkingGateway())->send('+254712345678', 'Hello');

    expect($result->status)->toBe('sent')->and($result->reference)->toBe('ATXid_123');

    Http::assertSent(fn ($request) => $request->hasHeader('apiKey', 'secret')
        && $request['username'] === 'sacco'
        && $request['to'] === '+254712345678'
        && $request['message'] === 'Hello');
})->group('notifications');

it('uses the sandbox address when sandbox is on', function () {
    config(['sms.africastalking.sandbox' => true]);
    Http::fake(['*' => Http::response(SmsFakes::africasTalking(101, 'Success', 'ATXid_1'), 201)]);

    (new AfricasTalkingGateway())->send('+254712345678', 'Hello');

    Http::assertSent(fn ($request) => str_contains($request->url(), 'api.sandbox.africastalking.com'));
})->group('notifications');

it('treats a recipient rejection as a failure that is not retried', function () {
    Http::fake(['*' => Http::response(SmsFakes::africasTalking(403, 'InvalidPhoneNumber'), 201)]);

    $result = (new AfricasTalkingGateway())->send('+254712345678', 'Hello');

    expect($result->status)->toBe('failed')->and($result->retryable)->toBeFalse()->and($result->error)->toBe('InvalidPhoneNumber');
})->group('notifications');

it('treats a server error as a failure worth retrying', function () {
    Http::fake(['*' => Http::response('down', 503)]);

    $result = (new AfricasTalkingGateway())->send('+254712345678', 'Hello');

    expect($result->status)->toBe('failed')->and($result->retryable)->toBeTrue();
})->group('notifications');

it('treats bad credentials as a failure that is not retried', function () {
    Http::fake(['*' => Http::response('The supplied authentication is invalid', 401)]);

    $result = (new AfricasTalkingGateway())->send('+254712345678', 'Hello');

    expect($result->status)->toBe('failed')->and($result->retryable)->toBeFalse();
})->group('notifications');

it('skips instead of calling out when credentials are missing', function () {
    config(['sms.africastalking.api_key' => null]);
    Http::fake();

    $result = (new AfricasTalkingGateway())->send('+254712345678', 'Hello');

    expect($result->status)->toBe('skipped');

    Http::assertNothingSent();
})->group('notifications');

it('never claims a message was sent when no gateway is configured', function () {
    $result = (new LogSmsGateway())->send('+254712345678', 'Hello');

    expect($result->status)->toBe('skipped')->and($result->error)->toBe('No SMS gateway is configured.');
})->group('notifications');