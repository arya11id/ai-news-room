<?php

namespace App\Http\Controllers;

use App\Domain\Social\AccountDirectory;
use App\Services\SystemHealth;
use App\Services\IntegrationDiagnostics;
use Illuminate\Support\Arr;
use Inertia\Inertia;

final class IntegrationController
{
    public function __construct(private IntegrationDiagnostics $tests) {}

    public function callback(string $platform)
    {
        return response()->json($this->tests->run($platform, null))->header('Cache-Control', 'private, no-store');
    }

    public function connection(string $platform, int $account)
    {
        return response()->json($this->tests->run($platform, $account))->header('Cache-Control', 'private, no-store');
    }

    public function download(AccountDirectory $directory, SystemHealth $health)
    {
        $report = $directory->integrations($health->dashboard());
        $platforms = [];
        foreach ($report['platforms'] as $key => $platform) {
            $platforms[$key] = Arr::only($platform, ['configuration', 'connected', 'callback', 'review']);
            $platforms[$key]['accounts'] = array_map(fn ($account) => Arr::only($account,
                ['id', 'status', 'tokenStatus', 'verified']), $platform['accounts']);
        }

        return response()->json([
            'time' => now()->timestamp, 'gate' => 'G2 open', 'reviewSource' => 'local',
            'autoPublish' => $report['autoPublish'], 'platforms' => $platforms,
            'services' => array_map(fn ($item) => Arr::only($item, ['state', 'time']), $report['services']),
            'history' => $this->tests->history(),
        ], 200, [], JSON_PRETTY_PRINT)->header('Cache-Control', 'private, no-store')
            ->header('Content-Disposition', 'attachment; filename="integration-g2.json"');
    }

    public function __invoke(AccountDirectory $directory, SystemHealth $health)
    {
        return Inertia::render('Integrations', [
            'history' => fn () => $this->tests->history(),
            'report' => fn () => $directory->integrations($health->dashboard()),
        ])->toResponse(request())->header('Cache-Control', 'private, no-store');
    }
}
