<?php

namespace Tests\Feature\Jobs;

use Fishinglog\Jobs\SyncNasJob;
use Fishinglog\Services\NasSyncService;
use Illuminate\Support\Facades\Log;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

class SyncNasJobTest extends TestCase
{
    #[Test]
    public function handle_delegates_to_nas_sync_service_and_logs_success(): void
    {
        $expectedResult = [
            'status' => 'success',
            'pushed' => 4,
            'pulled' => 2,
        ];

        $syncService = Mockery::mock(NasSyncService::class);
        $syncService->shouldReceive('sync')
            ->once()
            ->with(true)
            ->andReturn($expectedResult);

        Log::shouldReceive('info')
            ->once()
            ->with('Starting background NAS Sync Job', ['forceBaseline' => true]);
        Log::shouldReceive('info')
            ->once()
            ->with('Background NAS Sync Job completed successfully', $expectedResult);

        $job = new SyncNasJob(forceBaseline: true);

        $this->assertSame(3, $job->tries);
        $this->assertSame(300, $job->timeout);
        $this->assertSame([10, 30, 60], $job->backoff);
        $this->assertSame($expectedResult, $job->handle($syncService));
    }

    #[Test]
    public function handle_logs_error_and_rethrows_when_sync_fails(): void
    {
        $syncService = Mockery::mock(NasSyncService::class);
        $syncService->shouldReceive('sync')
            ->once()
            ->with(false)
            ->andThrow(new RuntimeException('NAS unreachable'));

        Log::shouldReceive('info')
            ->once()
            ->with('Starting background NAS Sync Job', ['forceBaseline' => false]);
        Log::shouldReceive('error')
            ->once()
            ->with('Background NAS Sync Job failed', Mockery::on(function (array $context): bool {
                return ($context['error'] ?? null) === 'NAS unreachable'
                    && isset($context['trace']);
            }));

        $job = new SyncNasJob();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('NAS unreachable');

        $job->handle($syncService);
    }
}
