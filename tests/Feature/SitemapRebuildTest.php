<?php

namespace Tests\Feature;

use App\Jobs\RebuildSitemap;
use App\Services\SitemapRebuild;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class SitemapRebuildTest extends TestCase
{
    use RefreshDatabase;

    public function test_rebuild_is_queued_once_and_reports_success(): void
    {
        Queue::fake();
        $rebuild = app(SitemapRebuild::class);
        $this->assertTrue($rebuild->enqueue());
        $this->assertFalse($rebuild->enqueue());
        $this->assertSame('queued', $rebuild->status()['state']);
        Queue::assertPushedOn('sitemap', RebuildSitemap::class);

        $job = Queue::pushed(RebuildSitemap::class)->first();
        Artisan::shouldReceive('call')->once()->with('sitemap:generate')->andReturn(0);
        $job->handle($rebuild);
        $this->assertSame('completed', $rebuild->status()['state']);
        $this->assertTrue($rebuild->enqueue());
    }

    public function test_failed_generation_reports_guard_error_and_allows_retry(): void
    {
        Queue::fake();
        $rebuild = app(SitemapRebuild::class);
        $rebuild->enqueue();
        $job = Queue::pushed(RebuildSitemap::class)->first();
        Artisan::shouldReceive('call')->once()->andReturn(1);
        Artisan::shouldReceive('output')->once()->andReturn('sitemap.xml не перезаписан: адресов стало меньше половины.');

        try {
            $job->handle($rebuild);
            $this->fail('Ошибка команды не была передана обработчику очереди.');
        } catch (RuntimeException $exception) {
            $job->failed($exception);
        }

        $this->assertSame('failed', $rebuild->status()['state']);
        $this->assertStringContainsString('не перезаписан', $rebuild->status()['message']);
        $this->assertTrue($rebuild->enqueue());
    }

    public function test_expired_queued_job_does_not_run(): void
    {
        Queue::fake();
        $rebuild = app(SitemapRebuild::class);
        $rebuild->enqueue();
        $job = Queue::pushed(RebuildSitemap::class)->first();
        $this->travel(31)->minutes();
        $this->assertSame('failed', $rebuild->status()['state']);
        Artisan::shouldReceive('call')->never();
        $job->handle($rebuild);
    }

    public function test_sitemap_command_does_not_run_while_another_generation_holds_the_lock(): void
    {
        $lock = Cache::lock('sitemap:generate:running', 960);
        $this->assertTrue($lock->get());
        $this->artisan('sitemap:generate')->assertFailed();
        $lock->release();
    }
}
