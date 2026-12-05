<?php

namespace App\Platform\Modules\Marketplace;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class YapeGitHubRelease
{
    public const SLUG = 'payment-gateway-manager';

    public const MODULE = 'PaymentGatewayManager';

    private const REPOSITORY = 'AnonymousWebHacker/module-n8n-yape';

    public function latest(bool $fresh = false): ?array
    {
        if ($fresh) {
            return $this->fetch();
        }

        return Cache::remember('module-n8n-yape.github-release', 300, fn () => $this->fetch() ?? []) ?: null;
    }

    private function fetch(): ?array
    {
        try {
            $response = Http::acceptJson()->withoutRedirecting()->connectTimeout(2)->timeout(4)
                ->get('https://api.github.com/repos/'.self::REPOSITORY.'/releases/latest');
        } catch (ConnectionException) {
            return null;
        }

        $tag = $response->json('tag_name');
        if (! $response->successful() || ! is_string($tag) || ! preg_match('/\Av?(\d+\.\d+\.\d+)\z/', $tag, $matches)
            || $response->json('draft') !== false || $response->json('prerelease') !== false) {
            return null;
        }

        $url = 'https://github.com/'.self::REPOSITORY.'/releases/download/'.$tag.'/PaymentGatewayManager.zip';
        $asset = collect($response->json('assets'))->firstWhere('name', 'PaymentGatewayManager.zip');
        $digest = $asset['digest'] ?? null;
        $size = $asset['size'] ?? null;
        if (($asset['state'] ?? null) !== 'uploaded' || ($asset['browser_download_url'] ?? null) !== $url
            || ! is_string($digest) || ! preg_match('/\Asha256:([a-f0-9]{64})\z/', $digest, $hash)
            || ! is_int($size) || $size < 1 || $size > config('invoiceshelf.marketplace.max_zip_compressed_bytes')) {
            return null;
        }

        return ['version' => $matches[1], 'download_url' => $url, 'sha256' => $hash[1], 'bytes' => $size];
    }

    public function download(array $artifact, string $path): void
    {
        $request = Http::withoutRedirecting()->connectTimeout(5)->timeout(30);
        $redirect = $request->head($artifact['download_url'])->header('Location');
        if (! preg_match('~\Ahttps://release-assets\.githubusercontent\.com/~', $redirect)) {
            throw new RuntimeException('GitHub returned an unexpected release download location.');
        }

        $response = $request->withOptions(['progress' => static function ($total, $downloaded) use ($artifact): void {
            if ($total > $artifact['bytes'] || $downloaded > $artifact['bytes']) {
                throw new RuntimeException('GitHub artifact exceeds the expected size.');
            }
        }])->sink($path)->get($redirect);

        if (! $response->successful()) {
            throw new RuntimeException('GitHub release download failed.');
        }
    }
}
