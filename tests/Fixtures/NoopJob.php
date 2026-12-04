<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\SEO\Tests\Fixtures;

use Illuminate\Contracts\Queue\ShouldQueue;

class NoopJob implements ShouldQueue
{
    public function handle(): void
    {
        //
    }
}
