<?php

use App\Models\PaymentVoucher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Scenario;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
});

it('keeps an uploaded member document on the private disk', function () {
    $member = Scenario::member();

    $this->actingAs(Scenario::user('admin'))
        ->post(route('members.upload-documents', $member), ['documents' => [UploadedFile::fake()->create('id.pdf', 100, 'application/pdf')]])
        ->assertSessionHasNoErrors();

    $document = $member->fresh()->documentList()[0];

    Storage::disk('local')->assertExists($document['path']);
    Storage::disk('public')->assertMissing($document['path']);
})->group('documents');

it('lets staff open a member document but not an unrelated member', function () {
    $member = Scenario::member();
    Storage::disk('local')->put('members/documents/id.pdf', 'pdf');
    $member->forceFill(['documents' => [['name' => 'id.pdf', 'path' => 'members/documents/id.pdf']]])->save();

    $this->actingAs(Scenario::user('admin'))->get(route('members.documents.show', [$member, 0]))->assertOk();
    $this->actingAs(Scenario::user('member'))->get(route('members.documents.show', [$member, 0]))->assertForbidden();
})->group('documents');

it('serves a voucher document only to people who can view vouchers', function () {
    Storage::disk('local')->put('vouchers/documents/invoice.pdf', 'pdf');
    $voucher = PaymentVoucher::create([
        'voucher_number' => 'PV-DOC-1',
        'voucher_type' => 'operational_expense',
        'payee_name' => 'Stationers',
        'amount' => 100,
        'purpose' => 'Stationery',
        'status' => 'pending',
        'created_by' => Scenario::user('accountant')->id,
        'supporting_documents' => [['name' => 'invoice.pdf', 'path' => 'vouchers/documents/invoice.pdf']],
    ]);

    $this->actingAs(Scenario::user('accountant'))->get(route('vouchers.documents.show', [$voucher, 0]))->assertOk();
    $this->actingAs(Scenario::user('member'))->get(route('vouchers.documents.show', [$voucher, 0]))->assertForbidden();
})->group('documents');

it('moves documents from the public disk to the private disk', function () {
    Storage::disk('public')->put('members/documents/a.pdf', 'pdf');
    $member = Scenario::member();
    $member->forceFill(['documents' => [['name' => 'a.pdf', 'path' => 'members/documents/a.pdf']]])->save();

    $this->artisan('sepu:secure-documents')->assertSuccessful();

    Storage::disk('local')->assertExists('members/documents/a.pdf');
    Storage::disk('public')->assertMissing('members/documents/a.pdf');
    expect($member->fresh()->documentList()[0]['disk'])->toBe('local');
})->group('documents');