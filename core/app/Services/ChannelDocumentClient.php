<?php

namespace App\Services;

use App\Support\HmacSigner;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Fetches customer document files stored by the channel application.
 */
class ChannelDocumentClient
{
    public function fetch(int $customerChannelUserId, string $path): Response
    {
        $requestPath = '/api/internal/v1/customers/'.$customerChannelUserId.'/documents/file?'.http_build_query(['path' => $path]);

        $headers = array_merge(
            ['Accept' => '*/*'],
            HmacSigner::headers(
                'GET',
                $requestPath,
                '',
                (string) config('services.channel.service_token'),
                (string) config('services.channel.hmac_secret'),
            ),
        );

        $response = Http::withHeaders($headers)
            ->timeout((int) config('services.channel.timeout', 10))
            ->get((string) config('services.channel.base_url').$requestPath);

        if ($response->status() === 404) {
            abort(404, 'File dokumen tidak ditemukan di channel.');
        }

        if ($response->failed()) {
            abort(502, 'Gagal mengambil file dokumen dari channel.');
        }

        return $response;
    }
}
