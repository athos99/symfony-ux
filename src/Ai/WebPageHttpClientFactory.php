<?php

declare(strict_types=1);

namespace App\Ai;

use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\NoPrivateNetworkHttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class WebPageHttpClientFactory
{
    private const int MAX_DOWNLOAD_BYTES = 1_048_576;

    public function __invoke(HttpClientInterface $client): NoPrivateNetworkHttpClient
    {
        return new NoPrivateNetworkHttpClient($client)->withOptions([
            'no_proxy' => '*',
            'max_redirects' => 3,
            'timeout' => 5,
            'max_duration' => 10,
            'headers' => ['Accept-Encoding' => 'identity'],
            'on_progress' => static function (int $downloaded, int $downloadSize): void {
                if (max($downloaded, $downloadSize) > self::MAX_DOWNLOAD_BYTES) {
                    throw new TransportException('La page web dépasse la limite de téléchargement de 1 Mio.');
                }
            },
        ]);
    }
}
