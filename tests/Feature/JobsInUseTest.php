<?php

use Illuminate\Support\Facades\File;

it('has no job class that nothing dispatches or schedules', function () {
    $sources = collect(File::allFiles(app_path()))->map(fn ($file) => [$file->getPathname(), $file->getContents()])
        ->merge(collect(File::glob(base_path('routes/*.php')))->map(fn ($path) => [$path, File::get($path)]));

    $unused = [];

    foreach (File::files(app_path('Jobs')) as $job) {
        $name = $job->getFilenameWithoutExtension();

        $used = $sources->contains(fn ($source) => $source[0] !== $job->getPathname()
            && preg_match('/\b' . $name . '::(dispatch|dispatchSync|class)|new\s+' . $name . '\b/', $source[1]));

        if (! $used) {
            $unused[] = $name;
        }
    }

    expect($unused)->toBe([]);
})->group('hygiene');