<?php

use App\Exceptions\DeliveryFailed;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use App\Services\EmailService;
use App\Services\Notifications\NotificationDelivery;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Scenario;
use Tests\Support\SmsFakes;

beforeEach(function () {
    $this->user = Scenario::user('member');
    config(['sms.driver' => 'log', 'mail.default' => 'log']);
});

function pendingNotification($user, string $channel): Notification
{
    return Notification::create([
        'user_id' => $user->id,
        'title' => 'Loan reminder',
        'message' => 'Your instalment is due.',
        'type' => 'loan',
        'channel' => $channel,
        'status' => 'pending',
        'is_read' => false,
        'metadata' => [],
    ]);
}

function useAfricasTalking(): void
{
    config(['sms.driver' => 'africastalking', 'sms.africastalking.username' => 'sacco', 'sms.africastalking.api_key' => 'secret']);
}

it('completes an in-app notification as soon as it is saved', function () {
    Queue::fake();

    $notification = app(NotificationService::class)->create($this->user->id, 'Hello', 'In-app message', 'general', 'system');

    expect($notification->status)->toBe('sent')->and($notification->sent_at)->not->toBeNull();

    Queue::assertNothingPushed();
})->group('notifications');

it('queues delivery for text and email notifications and leaves them pending', function (string $channel) {
    Queue::fake();

    $notification = app(NotificationService::class)->create($this->user->id, 'Hello', 'Message', 'general', $channel);

    expect($notification->status)->toBe('pending');

    Queue::assertPushed(SendNotificationJob::class, fn ($job) => $job->notificationId === $notification->id);
})->with(['sms', 'email'])->group('notifications');

it('records a text as skipped, not sent, while no gateway is configured', function () {
    $notification = pendingNotification($this->user, 'sms');

    $status = app(NotificationDelivery::class)->deliver($notification);

    $notification->refresh();

    expect($status)->toBe('skipped')
        ->and($notification->status)->toBe('skipped')
        ->and($notification->sent_at)->toBeNull()
        ->and($notification->metadata['error'])->toBe('No SMS gateway is configured.');
})->group('notifications');

it('sends a text through Africa\'s Talking and keeps the provider reference', function () {
    useAfricasTalking();
    Http::fake(['*' => Http::response(SmsFakes::africasTalking(101, 'Success', 'ATXid_77'), 201)]);
    $notification = pendingNotification($this->user, 'sms');

    app(NotificationDelivery::class)->deliver($notification);

    $notification->refresh();

    expect($notification->status)->toBe('sent')
        ->and($notification->sent_at)->not->toBeNull()
        ->and($notification->metadata['provider_reference'])->toBe('ATXid_77');
})->group('notifications');

it('fails a text for a user with no valid phone number', function () {
    useAfricasTalking();
    Http::fake();
    $this->user->forceFill(['phone' => '12'])->save();
    $notification = pendingNotification($this->user, 'sms');

    app(NotificationDelivery::class)->deliver($notification);

    expect($notification->fresh()->status)->toBe('failed')->and($notification->fresh()->metadata['error'])->toContain('valid phone');

    Http::assertNothingSent();
})->group('notifications');

it('records a permanent gateway failure without retrying', function () {
    useAfricasTalking();
    Http::fake(['*' => Http::response(SmsFakes::africasTalking(403, 'InvalidPhoneNumber'), 201)]);
    $notification = pendingNotification($this->user, 'sms');

    app(NotificationDelivery::class)->deliver($notification);

    expect($notification->fresh()->status)->toBe('failed')->and($notification->fresh()->metadata['error'])->toBe('InvalidPhoneNumber');
})->group('notifications');

it('throws on a temporary failure so the queue retries, then fails the notification after the last attempt', function () {
    useAfricasTalking();
    Http::fake(['*' => Http::response('down', 503)]);
    $notification = pendingNotification($this->user, 'sms');

    expect(fn () => app(NotificationDelivery::class)->deliver($notification))->toThrow(DeliveryFailed::class);

    expect($notification->fresh()->status)->toBe('pending');

    (new SendNotificationJob($notification->id))->failed(new DeliveryFailed('Africa\'s Talking is unavailable (HTTP 503).'));

    expect($notification->fresh()->status)->toBe('failed')->and($notification->fresh()->metadata['error'])->toContain('unavailable');
})->group('notifications');

it('does not send a notification that was already sent', function () {
    useAfricasTalking();
    Http::fake();
    $notification = pendingNotification($this->user, 'sms');
    $notification->update(['status' => 'sent']);

    app(NotificationDelivery::class)->deliver($notification);

    Http::assertNothingSent();
})->group('notifications');

it('skips an email while the mailer only writes to the log', function () {
    $notification = pendingNotification($this->user, 'email');

    app(NotificationDelivery::class)->deliver($notification);

    expect($notification->fresh()->status)->toBe('skipped')->and($notification->fresh()->metadata['error'])->toBe('No mail server is configured.');
})->group('notifications');

it('sends an email once a real mailer is configured', function () {
    config(['mail.default' => 'smtp']);
    $this->mock(EmailService::class, fn ($mock) => $mock->shouldReceive('send')->once()->with($this->user->email, 'Loan reminder', 'Your instalment is due.')->andReturn(true));
    $notification = pendingNotification($this->user, 'email');

    app(NotificationDelivery::class)->deliver($notification);

    expect($notification->fresh()->status)->toBe('sent');
})->group('notifications');

it('delivers through the queued job', function () {
    $notification = pendingNotification($this->user, 'sms');

    SendNotificationJob::dispatchSync($notification->id);

    expect($notification->fresh()->status)->toBe('skipped');
})->group('notifications');
