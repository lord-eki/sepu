<?php

use App\Support\PhoneNumber;

it('turns Kenyan numbers into +254 format', function (string $input, string $expected) {
    expect(PhoneNumber::normalise($input))->toBe($expected);
})->with([
    'local with zero' => ['0712345678', '+254712345678'],
    'local 01 prefix' => ['0112345678', '+254112345678'],
    'international plus' => ['+254712345678', '+254712345678'],
    'international without plus' => ['254712345678', '+254712345678'],
    'no prefix' => ['712345678', '+254712345678'],
    'spaces and dashes' => ['0712 345-678', '+254712345678'],
])->group('notifications');

it('rejects numbers that are not Kenyan mobiles', function (?string $input) {
    expect(PhoneNumber::normalise($input))->toBeNull();
})->with([null, '', 'abc', '07123', '0212345678', '+1555123456'])->group('notifications');
