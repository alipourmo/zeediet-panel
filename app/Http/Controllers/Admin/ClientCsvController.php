<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Services\AuditLogger;
use App\Services\MobileNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientCsvController extends Controller
{
    private const COLUMNS = ['first_name', 'last_name', 'mobile', 'national_code', 'birth_date', 'gender', 'referral_source', 'status'];

    public function form(): View
    {
        return view('admin.clients.import');
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, self::COLUMNS, ',', '"', '');
            fclose($out);
        }, 'clients-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function export(AuditLogger $audit): StreamedResponse
    {
        $audit->record('clients.csv_exported', null, [], []);
        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $columns = ['file_number', ...self::COLUMNS, 'registration_date'];
            fputcsv($out, $columns, ',', '"', '');
            foreach (Client::query()->orderBy('id')->cursor() as $client) {
                $row = [];
                foreach ($columns as $column) {
                    $value = $client->{$column};
                    $value = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : (string) $value;
                    // Prevent spreadsheet formula evaluation on opening the CSV.
                    $row[] = preg_match('/^[\s]*[=+@\-\t\r]/u', $value) ? "'".$value : $value;
                }
                fputcsv($out, $row, ',', '"', '');
            }
            fclose($out);
        }, 'clients-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->validate(['csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);
        $handle = fopen($request->file('csv')->getRealPath(), 'r');
        if (! $handle) {
            throw ValidationException::withMessages(['csv' => 'خواندن فایل ممکن نیست.']);
        }
        $errors = [];
        $imported = 0;
        $seen = [];
        try {
            $header = fgetcsv($handle, 0, ',', '"', '');
            if (! $header) {
                throw ValidationException::withMessages(['csv' => 'فایل CSV خالی است.']);
            }
            $header = array_map(fn ($value) => trim((string) $value), $header);
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
            if (count($header) !== count(array_unique($header)) || array_diff(['first_name', 'last_name', 'mobile'], $header)) {
                throw ValidationException::withMessages(['csv' => 'ستون‌های first_name، last_name و mobile الزامی هستند.']);
            }
            $line = 2;
            $count = 0;
            while (($values = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                $currentLine = $line;
                $line += 1 + substr_count(implode('', $values), "\n");
                if ($values === [null]) {
                    continue;
                }
                if (++$count > 5000) {
                    $errors[] = ['line' => $currentLine, 'message' => 'از این ردیف به بعد به دلیل سقف ۵۰۰۰ ردیف پردازش نشد.'];
                    break;
                }
                if (count($values) !== count($header) || ! mb_check_encoding(implode('', $values), 'UTF-8')) {
                    $errors[] = ['line' => $currentLine, 'message' => 'ساختار یا کدگذاری ردیف نامعتبر است.'];
                    continue;
                }
                $data = array_intersect_key(array_combine($header, array_map(fn ($v) => trim((string) $v), $values)), array_flip(self::COLUMNS));
                $data = array_map(fn ($v) => $v === '' ? null : $v, $data);
                $data['mobile'] = MobileNumber::normalize(ltrim((string) ($data['mobile'] ?? ''), "'"));
                $data['national_code'] = isset($data['national_code']) ? MobileNumber::digits(ltrim($data['national_code'], "'")) : null;
                $data['status'] ??= 'active';
                $validator = Validator::make($data, [
                    'first_name' => ['required', 'string', 'max:100'],
                    'last_name' => ['required', 'string', 'max:100'],
                    'mobile' => ['required', 'regex:/^\+?[0-9]{8,15}$/', Rule::unique('clients', 'mobile')],
                    'national_code' => ['nullable', 'regex:/^[0-9]{10}$/'],
                    'birth_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
                    'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
                    'referral_source' => ['nullable', 'string', 'max:100'],
                    'status' => ['required', Rule::in(['active', 'inactive', 'archived'])],
                ]);
                if (isset($seen[$data['mobile']])) {
                    $errors[] = ['line' => $currentLine, 'message' => 'موبایل در همین فایل تکراری است.'];
                    continue;
                }
                if ($validator->fails()) {
                    $messages = [];
                    foreach ($validator->failed() as $field => $rules) {
                        $messages[] = isset($rules['Unique'])
                            ? 'موبایل قبلاً ثبت شده است'
                            : $field.' نامعتبر است';
                    }
                    $errors[] = ['line' => $currentLine, 'message' => implode('، ', $messages)];
                    continue;
                }
                try {
                    DB::transaction(function () use ($data, $request, $audit): void {
                        $client = Client::create([
                            ...$data,
                            'file_number' => 'TMP'.Str::upper(Str::random(12)),
                            'registration_date' => now()->toDateString(),
                            'created_by' => $request->user()->id,
                        ]);
                        $client->forceFill(['file_number' => 'ZD'.str_pad((string) $client->id, 8, '0', STR_PAD_LEFT)])->save();
                        $audit->record('clients.created', $client, [], ['client_id' => $client->id, 'source' => 'csv']);
                    });
                    $seen[$data['mobile']] = true;
                    $imported++;
                } catch (\Illuminate\Database\QueryException $exception) {
                    $errors[] = ['line' => $currentLine, 'message' => 'ثبت ردیف در پایگاه داده انجام نشد. احتمال تکراری بودن موبایل وجود دارد.'];
                    \Illuminate\Support\Facades\Log::warning('CSV client row failed', ['line' => $currentLine, 'code' => $exception->getCode()]);
                }
            }
        } finally {
            fclose($handle);
        }
        if ($errors) {
            \Illuminate\Support\Facades\Log::warning('Client CSV import completed with errors', [
                'user_id' => $request->user()->id,
                'imported' => $imported,
                'errors' => $errors,
            ]);
        }
        return redirect()->route('admin.clients.import')
            ->with('import_report', ['imported' => $imported, 'errors' => $errors]);
    }
}
