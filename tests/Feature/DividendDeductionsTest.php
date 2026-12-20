<?php

use App\Services\Dividends\DividendDeductions;

it('takes tax, the processing fee and the excise duty from a healthy dividend', function () {
    $result = DividendDeductions::calculate(1000, 5, 300, 60);

    expect($result)->toBe([
        'tax' => 50.0,
        'processing_fee' => 300.0,
        'excise_duty' => 60.0,
        'net_payable' => 590.0,
        'uncollected_deductions' => 0.0,
    ]);
})->group('dividends');

it('collects only what a small dividend can cover and reports the shortfall', function () {
    $result = DividendDeductions::calculate(200, 5, 300, 60);

    expect($result['tax'])->toBe(10.0)
        ->and($result['processing_fee'])->toBe(190.0)
        ->and($result['excise_duty'])->toBe(0.0)
        ->and($result['net_payable'])->toBe(0.0)
        ->and($result['uncollected_deductions'])->toBe(170.0);
})->group('dividends');

it('never lets the parts add up to more than the gross', function (float $gross) {
    $r = DividendDeductions::calculate($gross, 5, 300, 60);

    expect(round($r['tax'] + $r['processing_fee'] + $r['excise_duty'] + $r['net_payable'], 2))->toBe($gross);
})->with([0.0, 50.0, 310.0, 369.0, 1000.0, 123456.78])->group('dividends');
