<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\SEO\Tests\Feature;

use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Queue\Events\JobProcessing;
use Mockery;
use Pharaonic\Laravel\SEO\Classes\Manager;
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

    public function test_the_cards_render_the_values_of_their_own_manager(): void
    {
        seo()->title->set('Shared');
        seo()->images->add('/shared.png');

        $seo = new Manager;
        $seo->title->set('Own');
        $seo->description->set('Own description');
        $seo->images->add('/own.png');
        $seo->alternates->add('ar', '/ar');

        $tags = $seo->toArray();

        $this->assertSame('Own', $tags['og:title']);
        $this->assertSame('Own description', $tags['og:description']);
        $this->assertSame(['/own.png'], $tags['og:image']);
        $this->assertSame(['ar'], $tags['og:locale:alternate']);
        $this->assertSame('Own', $tags['twitter:title']);
        $this->assertSame('/own.png', $tags['twitter:image']);
        $this->assertSame('Shared', seo()->toArray()['og:title']);
    }
}
