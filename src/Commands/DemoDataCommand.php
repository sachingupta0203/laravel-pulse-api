<?php

namespace Sachin\PulseApi\Commands;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Illuminate\Support\Facades\DB;
use Laravel\Pulse\Contracts\Storage;
use Laravel\Pulse\Facades\Pulse;

/**
 * Fills Pulse's tables with realistic fake data for the last 7 days, so a
 * new frontend has something to show on every card. Uses Pulse::record()
 * and Pulse::set() with past timestamps, exactly like the real recorders,
 * so the data goes through the normal aggregation code.
 */
class DemoDataCommand extends Command
{
    use ConfirmableTrait;

    protected $signature = 'pulse-api:demo-data
        {--fresh : Delete all existing Pulse data first}
        {--force : Run in production without asking}';

    protected $description = 'Fill Laravel Pulse with fake data for the last 7 days (for frontend demos)';

    private const QUERIES = [
        ['select * from `enrollments` where `course_id` = ? and `status` = ? order by `created_at` desc', 'app/Http/Controllers/CourseController.php:84', 2800],
        ['select count(*) as aggregate from `lesson_progress` where `user_id` in (?, ?, ?)', 'app/Services/ProgressService.php:41', 1600],
        ['update `courses` set `views` = `views` + 1 where `id` = ?', 'app/Listeners/TrackCourseView.php:22', 1100],
        ['select * from `quiz_attempts` inner join `quizzes` on `quizzes`.`id` = `quiz_attempts`.`quiz_id` where `quiz_attempts`.`user_id` = ?', 'app/Http/Controllers/QuizController.php:57', 3400],
    ];

    private const REQUESTS = [
        ['GET', '/courses/{course}', 'App\Http\Controllers\CourseController@show', 2300],
        ['POST', '/quizzes/{quiz}/submit', 'App\Http\Controllers\QuizController@submit', 4100],
        ['GET', '/reports/export', 'App\Http\Controllers\ReportController@export', 8900],
        ['GET', '/dashboard', 'App\Http\Controllers\DashboardController', 1250],
    ];

    private const JOBS = [
        ['App\Jobs\GenerateCertificatePdf', 6200],
        ['App\Jobs\SendWeeklyDigest', 14000],
        ['App\Jobs\TranscodeLessonVideo', 48000],
    ];

    private const OUTGOING = [
        ['POST', 'https://api.razorpay.com/v1/orders', 2900],
        ['GET', 'https://api.zoom.us/v2/meetings/{id}', 1450],
        ['POST', 'https://api.sendgrid.com/v3/mail/send', 1100],
    ];

    private const EXCEPTIONS = [
        ['Illuminate\Database\QueryException', 'app/Services/ProgressService.php:63', 3],
        ['App\Exceptions\PaymentFailedException', 'app/Http/Controllers/CheckoutController.php:118', 1],
        ['Symfony\Component\HttpKernel\Exception\NotFoundHttpException', 'app/Http/Controllers/CourseController.php:30', 8],
        ['ErrorException', 'app/Jobs/GenerateCertificatePdf.php:39', 1],
    ];

    private const CACHE_KEYS = [
        ['settings', 40, 1], ['users:*', 25, 6], ['courses:catalog', 15, 1], ['permissions:*', 12, 1], ['leaderboard', 3, 4],
    ];

    private const QUEUES = [['redis:default', 8], ['redis:emails', 3], ['database:reports', 1]];

    private const SERVERS = [
        ['web-1', 38, 5200, 8192, 61000, 100000],
        ['web-2', 65, 6900, 8192, 58000, 100000],
        ['worker-1', 22, 2900, 4096, 23000, 100000],
    ];

    public function handle(Storage $storage): int
    {
        if (! $this->confirmToProceed()) {
            return self::FAILURE;
        }

        if ($this->option('fresh')) {
            $storage->purge();
            $this->components->info('Existing Pulse data deleted.');
        }

        $userIds = $this->userIds();
        $now = CarbonImmutable::now();
        $ticks = $this->ticks($now);

        $this->components->info('Recording '.count($ticks).' time slots over the last 7 days...');
        $bar = $this->output->createProgressBar(count($ticks));

        foreach ($ticks as $i => $at) {
            mt_srand($at->getTimestamp());
            $this->recordTick($at, $userIds);

            if ($i % 25 === 0) {
                Pulse::ingest();
            }
            $bar->advance();
        }

        $this->recordServers($now);
        Pulse::ingest();
        $bar->finish();
        $this->newLine(2);

        $this->components->info('Done. Open your frontend and switch to Live API.');
        $this->components->warn('Server cards go grey after 30 s because no real pulse:check is running. That is expected.');

        return self::SUCCESS;
    }

    /**
     * Every minute for the last hour, every 10 minutes for 24 hours, then
     * hourly, so every period (1h, 6h, 24h, 7d) has a nicely filled graph.
     *
     * @return list<CarbonImmutable>
     */
    private function ticks(CarbonImmutable $now): array
    {
        $ticks = [];
        for ($m = 0; $m < 60; $m++) {
            $ticks[] = $now->subMinutes($m);
        }
        for ($m = 60; $m < 1440; $m += 10) {
            $ticks[] = $now->subMinutes($m);
        }
        for ($h = 24; $h < 168; $h++) {
            $ticks[] = $now->subHours($h);
        }

        return array_reverse($ticks);
    }

    /**
     * @return list<string>
     */
    private function userIds(): array
    {
        try {
            $ids = DB::table('users')->orderBy('id')->limit(8)->pluck('id')->map(fn ($id) => (string) $id)->all();
        } catch (\Throwable) {
            $ids = [];
        }

        return $ids !== [] ? $ids : array_map('strval', range(1, 8));
    }

    /**
     * @param  list<string>  $userIds
     */
    private function recordTick(CarbonImmutable $at, array $userIds): void
    {
        $chance = fn (int $percent) => mt_rand(1, 100) <= $percent;
        $around = fn (int $ms) => (int) ($ms * mt_rand(55, 115) / 100);

        foreach (self::QUERIES as [$sql, $location, $ms]) {
            if ($chance(35)) {
                Pulse::record('slow_query', json_encode([$sql, $location]), $around($ms), $at)->max()->count();
            }
        }

        foreach (self::REQUESTS as [$method, $uri, $action, $ms]) {
            if ($chance(30)) {
                Pulse::record('slow_request', json_encode([$method, $uri, $action]), $around($ms), $at)->max()->count();
                Pulse::record('slow_user_request', $userIds[array_rand($userIds)], null, $at)->count();
            }
        }

        foreach (self::JOBS as [$job, $ms]) {
            if ($chance(15)) {
                Pulse::record('slow_job', $job, $around($ms), $at)->max()->count();
            }
        }

        foreach (self::OUTGOING as [$method, $uri, $ms]) {
            if ($chance(20)) {
                Pulse::record('slow_outgoing_request', json_encode([$method, $uri]), $around($ms), $at)->max()->count();
            }
        }

        foreach (self::EXCEPTIONS as [$class, $location, $weight]) {
            if ($chance(5 * $weight)) {
                Pulse::record('exception', json_encode([$class, $location]), $at->getTimestamp(), $at)->max()->count();
            }
        }

        foreach ($userIds as $i => $id) {
            // Earlier users are busier, so the Usage card has a clear ranking.
            for ($n = mt_rand(0, max(1, 8 - $i)); $n > 0; $n--) {
                Pulse::record('user_request', $id, null, $at)->count();
            }
            if ($chance(20)) {
                Pulse::record('user_job', $id, null, $at)->count();
            }
        }

        foreach (self::CACHE_KEYS as [$key, $hits, $misses]) {
            Pulse::record('cache_hit', $key, null, $at)->count();
            for ($n = mt_rand(0, $hits); $n > 0; $n--) {
                Pulse::record('cache_hit', $key, null, $at)->count();
            }
            for ($n = mt_rand(0, $misses); $n > 0; $n--) {
                Pulse::record('cache_miss', $key, null, $at)->count();
            }
        }

        foreach (self::QUEUES as [$queue, $load]) {
            $jobs = mt_rand(0, $load);
            for ($n = 0; $n < $jobs; $n++) {
                Pulse::record('queued', $queue, null, $at)->count()->onlyBuckets();
                Pulse::record('processing', $queue, null, $at)->count()->onlyBuckets();
                Pulse::record($chance(6) ? 'failed' : 'processed', $queue, null, $at)->count()->onlyBuckets();
            }
            if ($chance(10)) {
                Pulse::record('released', $queue, null, $at)->count()->onlyBuckets();
            }
        }

        foreach (self::SERVERS as [$slug, $cpu, $mem, $memTotal]) {
            Pulse::record('cpu', $slug, max(1, min(100, $cpu + mt_rand(-15, 15))), $at)->avg()->onlyBuckets();
            Pulse::record('memory', $slug, max(100, min($memTotal, $mem + mt_rand(-600, 600))), $at)->avg()->onlyBuckets();
        }
    }

    private function recordServers(CarbonImmutable $now): void
    {
        foreach (self::SERVERS as [$slug, $cpu, $mem, $memTotal, $diskUsed, $diskTotal]) {
            Pulse::set('system', $slug, json_encode([
                'name' => $slug,
                'cpu' => $cpu,
                'memory_used' => $mem,
                'memory_total' => $memTotal,
                'storage' => [['directory' => '/', 'total' => $diskTotal, 'used' => $diskUsed]],
            ]), $now);
        }
    }
}
