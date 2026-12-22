<?php

namespace App\Console\Commands;

use App\Models\Member;
use App\Models\PaymentVoucher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class SecureDocuments extends Command
{
    protected $signature = 'sepu:secure-documents';
    protected $description = 'Move member and voucher documents from the public disk to the private disk';

    // Moves every stored member and voucher document to private storage and reports how many files moved.
    public function handle(): int
    {
        $moved = 0;

        Member::whereNotNull('documents')->chunkById(100, function ($members) use (&$moved) {
            foreach ($members as $member) {
                $member->documents = $this->moveAll($member->documentList(), $moved);
                $member->saveQuietly();
            }
        });

        PaymentVoucher::whereNotNull('supporting_documents')->chunkById(100, function ($vouchers) use (&$moved) {
            foreach ($vouchers as $voucher) {
                $voucher->supporting_documents = $this->moveAll($voucher->supporting_documents ?? [], $moved);
                $voucher->saveQuietly();
            }
        });

        $this->info("Moved {$moved} file(s) to private storage.");

        return self::SUCCESS;
    }

    // Moves each document still on the public disk to the private disk and marks it as private.
    private function moveAll(array $documents, int &$moved): array
    {
        return array_map(function ($doc) use (&$moved) {
            $path = $doc['path'] ?? null;

            if ($path && Storage::disk('public')->exists($path)) {
                Storage::disk('local')->writeStream($path, Storage::disk('public')->readStream($path));
                Storage::disk('public')->delete($path);
                $moved++;
            }

            $doc['disk'] = 'local';
            unset($doc['url']);

            return $doc;
        }, $documents);
    }
}