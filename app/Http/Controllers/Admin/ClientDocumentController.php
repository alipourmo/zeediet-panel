<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientDocument;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientDocumentController extends Controller
{
    public function store(Client $client, Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(['lab', 'document'])],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);
        $file = $data['file'];
        $disk = Storage::disk('local');
        $path = $disk->putFile('client-documents/'.$client->id, $file);
        abort_if($path === false, 500, 'ذخیره فایل انجام نشد.');

        try {
            DB::transaction(function () use ($client, $request, $data, $file, $path, $audit): void {
                $document = $client->documents()->create([
                    'uploaded_by' => $request->user()->id,
                    'category' => $data['category'],
                    'original_name' => Str::limit(preg_replace('/[\x00-\x1F\x7F]/u', '', basename(str_replace('\\', '/', $file->getClientOriginalName()))), 240, ''),
                    'path' => $path,
                    'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                    'size' => $file->getSize(),
                ]);
                $audit->record('clients.document_uploaded', $document, [], ['client_id' => $client->id, 'category' => $data['category']]);
            });
        } catch (\Throwable $exception) {
            $disk->delete($path);
            throw $exception;
        }

        return redirect()->route('admin.clients.show', ['client' => $client, 'tab' => $data['category'] === 'lab' ? 'labs' : 'documents'])
            ->with('status', 'فایل ذخیره شد.');
    }

    public function download(Client $client, ClientDocument $document): StreamedResponse
    {
        abort_unless($document->client_id === $client->id, 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($document->path), 404);

        return $disk->download($document->path, $document->original_name, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
