<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Cis\Models\Customer;
use App\Modules\Cis\Models\CustomerDocument;
use App\Services\AuditLogger;
use App\Services\ChannelDocumentClient;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\HeaderUtils;

class DocumentFileController extends Controller
{
    public function show(
        Request $request,
        Customer $customer,
        CustomerDocument $document,
        ChannelDocumentClient $client,
        AuditLogger $audit,
    ): Response {
        abort_unless((int) $document->customer_id === (int) $customer->id, 404);

        $channelUserId = (int) $customer->channel_user_id;
        $path = (string) $document->path;

        abort_if($channelUserId <= 0 || $path === '', 404);

        $download = $request->boolean('download');
        $upstream = $client->fetch($channelUserId, $path);

        $audit->log(
            $download ? 'document.downloaded' : 'document.viewed',
            CustomerDocument::class,
            (int) $document->id,
            [
                'customer_id' => (int) $customer->id,
                'channel_user_id' => $channelUserId,
                'type' => $document->type,
                'name' => $document->name,
                'mime' => $document->mime,
            ],
        );

        $filename = $document->name !== '' ? $document->name : basename($path);
        $mime = $document->mime ?: ($upstream->header('Content-Type') ?: 'application/octet-stream');

        return response($upstream->body(), 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => HeaderUtils::makeDisposition(
                $download ? HeaderUtils::DISPOSITION_ATTACHMENT : HeaderUtils::DISPOSITION_INLINE,
                $filename,
                'document',
            ),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
