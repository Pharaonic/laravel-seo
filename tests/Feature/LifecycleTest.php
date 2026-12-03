<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\SEO\Tests\Feature;

use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Queue\Events\JobProcessing;
use Mockery;
use Pharaonic\Laravel\SEO\Tests\Fixtures\NoopJob;
use Pharaonic\Laravel\SEO\Tests\TestCase;

class LifecycleTest extends TestCase
{
    public function test_a_job_on_the_sync_queue_keeps_the_tags_of_the_request(): void
    {
        config()->set('queue.default', 'sync');

        seo()->title->set('Set by the controller');

        $this->app->make(Dispatcher::class)->dispatch(new NoopJob);

        $this->assertSame('Set by the controller', seo()->title->get());
    }

    public function test_a_job_run_by_a_worker_starts_with_fresh_tags(): void
    {
        seo()->title->set('Previous job');

        $this->app->make('events')->dispatch(new JobProcessing('redis', Mockery::mock(Job::class)));

        $this->assertNull(seo()->title->get());
    }
}
