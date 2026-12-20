<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AssessmentApproval;
use App\Models\BodyAssessment;
use App\Models\Client;
use App\Models\Device;
use App\Services\AuditLogger;
use App\Services\BodyAssessmentPdfImporter;
use App\Services\MobileNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BodyAssessmentController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $request->validate(['status' => ['nullable', Rule::in(['', ...BodyAssessment::STATUSES])]]);
        $assessments = BodyAssessment::with(['client', 'device', 'operator', 'approver'])
            ->when(in_array($status, BodyAssessment::STATUSES, true), fn (Builder $query) => $query->where('status', $status))
            ->orderByDesc('assessment_date')->paginate(20)->withQueryString();

        return view('admin.assessments.index', compact('assessments', 'status'));
    }

    public function create(Request $request): View
    {
        $devices = Device::where('is_active', true)->where('device_type', 'body_analysis')->orderBy('name')->get();
        $clientId = $request->session()->getOldInput('client_id');
        $initialClient = $clientId ? Client::where('status', 'active')->find($clientId) : null;
        return view('admin.assessments.create', compact('devices', 'initialClient'));
    }

    public function previewPdf(Request $request, BodyAssessmentPdfImporter $importer): RedirectResponse
    {
        $maxKilobytes = (int) ceil(config('body_assessment_pdf.max_bytes', 10 * 1024 * 1024) / 1024);
        $data = $request->validate([
            'report_pdf' => ['required', 'file', 'mimes:pdf', 'max:'.$maxKilobytes],
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'device_id' => ['nullable', 'integer', 'exists:devices,id'],
        ]);
        Client::whereKey($data['client_id'])->where('status', 'active')->firstOrFail();
        if (! empty($data['device_id'])) {
            Device::whereKey($data['device_id'])->where('is_active', true)->where('device_type', 'body_analysis')->firstOrFail();
        }

        try {
            $result = $importer->extract($request->file('report_pdf'));
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['report_pdf' => $exception->getMessage()])->withInput($request->except('report_pdf'));
        }

        if ($result['mapped_count'] === 0) {
            return back()->withErrors(['report_pdf' => 'شاخص قابل‌شناسایی در گزارش پیدا نشد؛ مقادیر را از فرم دستی وارد کنید.'])->withInput($request->except('report_pdf'));
        }

        $input = array_replace($request->except('report_pdf'), $result['input']);
        $input['client_id'] = $data['client_id'];
        $input['device_id'] = $data['device_id'] ?? null;

        return redirect()->route('admin.assessments.create')
            ->withInput($input)
            ->with('pdf_import_summary', [
                'method' => $result['method'],
                'mapped_count' => $result['mapped_count'],
            ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->merge($this->normalizeMeasurementInput($request->all()));
        $data = $request->validate($this->rules());
        if ($request->input('pdf_import_review') === '1') {
            $request->validate(['pdf_review_confirmed' => ['accepted']]);
        }
        $client = Client::whereKey($data['client_id'])->where('status', 'active')->firstOrFail();
        $device = null;
        if (! empty($data['device_id'])) {
            $device = Device::whereKey($data['device_id'])->where('is_active', true)->where('device_type', 'body_analysis')->firstOrFail();
        }
        $measurements = $this->buildMeasurements($data);

        $assessment = DB::transaction(function () use ($data, $client, $device, $measurements, $request, $audit): BodyAssessment {
            $assessment = BodyAssessment::create([
                'client_id' => $client->id,
                'device_id' => $device?->id,
                'operator_id' => $request->user()->id,
                'assessment_date' => str_replace('T', ' ', $data['assessment_date']).':00',
                'height_cm' => $data['height_cm'] ?? null,
                'body_score' => $data['body_score'] ?? null,
                'target_weight_kg' => $data['target_weight_kg'] ?? null,
                'weight_control_kg' => $data['weight_control_kg'] ?? null,
                'fat_control_kg' => $data['fat_control_kg'] ?? null,
                'muscle_control_kg' => $data['muscle_control_kg'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'pending_review',
            ]);
            $assessment->measurements()->createMany($measurements);
            $audit->record('assessments.submitted', $assessment, [], ['client_id' => $client->id, 'measurement_count' => count($measurements)]);

            return $assessment;
        });

        return redirect()->route('admin.assessments.show', $assessment)->with('status', 'آنالیز ثبت و برای بررسی متخصص ارسال شد.');
    }

    public function show(BodyAssessment $assessment, Request $request): View
    {
        $this->authorizeView($assessment, $request);
        $assessment->load(['client', 'device', 'operator', 'approver', 'measurements', 'approvals.approver']);
        $groupedMeasurements = $assessment->measurements->groupBy('measurement_group');

        return view('admin.assessments.show', [
            'assessment' => $assessment,
            'groupedMeasurements' => $groupedMeasurements,
            'groups' => config('body_metrics.groups'),
            'canReview' => $request->user()->hasPermissionTo('assessments.approve') && $assessment->status === 'pending_review',
        ]);
    }

    public function review(BodyAssessment $assessment, Request $request, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeView($assessment, $request);
        $data = $request->validate([
            'action' => ['required', Rule::in(['approved', 'rejected'])],
            'comment' => ['nullable', 'string', 'max:3000'],
        ]);
        if ($data['action'] === 'rejected' && trim((string) ($data['comment'] ?? '')) === '') {
            return back()->withErrors(['comment' => 'برای رد گزارش، توضیح اصلاحی الزامی است.'])->withInput();
        }

        DB::transaction(function () use ($assessment, $request, $data, $audit): void {
            $locked = BodyAssessment::whereKey($assessment->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'pending_review', 422, 'این گزارش قبلاً بررسی شده است.');
            $locked->update([
                'status' => $data['action'],
                'nutritionist_id' => $request->user()->id,
                'approved_by' => $data['action'] === 'approved' ? $request->user()->id : null,
                'approved_at' => $data['action'] === 'approved' ? now() : null,
            ]);
            AssessmentApproval::create([
                'assessment_id' => $locked->id,
                'approver_id' => $request->user()->id,
                'action' => $data['action'],
                'comment' => $data['comment'] ?? null,
            ]);
            $audit->record('assessments.'.$data['action'], $locked, ['status' => 'pending_review'], ['status' => $data['action']]);
        });

        return redirect()->route('admin.assessments.show', $assessment)->with('status', $data['action'] === 'approved' ? 'آنالیز تأیید شد.' : 'آنالیز رد شد و توضیح اصلاحی ثبت شد.');
    }

    private function authorizeView(BodyAssessment $assessment, Request $request): void
    {
        $user = $request->user();
        abort_unless(! $user->hasRole('client') || $user->hasRole('admin') || $user->hasPermissionTo('dashboard.view'), 403);
        $canViewAll = $user->hasPermissionTo('assessments.view');
        $canViewOwn = $user->hasPermissionTo('assessments.create') && $assessment->operator_id === $user->id;
        abort_unless($canViewAll || $canViewOwn, 403);
    }

    private function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'device_id' => ['nullable', 'integer', 'exists:devices,id'],
            'assessment_date' => ['required', 'date_format:Y-m-d\TH:i'],
            'height_cm' => ['nullable', 'regex:/^[0-9]{1,3}(?:\.[0-9]{1,2})?$/', 'gt:0'],
            'body_score' => ['nullable', 'regex:/^[0-9]{1,3}(?:\.[0-9]{1,2})?$/'],
            'target_weight_kg' => ['nullable', 'regex:/^[0-9]{1,3}(?:\.[0-9]{1,2})?$/', 'gt:0'],
            'weight_control_kg' => ['nullable', 'regex:/^-?[0-9]{1,3}(?:\.[0-9]{1,2})?$/'],
            'fat_control_kg' => ['nullable', 'regex:/^-?[0-9]{1,3}(?:\.[0-9]{1,2})?$/'],
            'muscle_control_kg' => ['nullable', 'regex:/^-?[0-9]{1,3}(?:\.[0-9]{1,2})?$/'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'measurements' => ['nullable', 'array'],
            'measurements.*' => ['nullable', 'regex:/^[0-9]{1,8}(?:\.[0-9]{1,4})?$/'],
            'text_measurements' => ['nullable', 'array'],
            'text_measurements.*' => ['nullable', 'string', 'max:200'],
            'reference_min' => ['nullable', 'array'],
            'reference_min.*' => ['nullable', 'regex:/^[0-9]{1,8}(?:\.[0-9]{1,4})?$/'],
            'reference_max' => ['nullable', 'array'],
            'reference_max.*' => ['nullable', 'regex:/^[0-9]{1,8}(?:\.[0-9]{1,4})?$/'],
            'evaluation' => ['nullable', 'array'],
            'evaluation.*' => ['nullable', 'string', 'max:50'],
        ];
    }

    private function normalizeMeasurementInput(array $input): array
    {
        foreach (['measurements', 'reference_min', 'reference_max'] as $field) {
            if (isset($input[$field]) && is_array($input[$field])) {
                foreach ($input[$field] as $key => $value) {
                    if (is_string($value)) {
                        $input[$field][$key] = MobileNumber::digits($value);
                    }
                }
            }
        }
        foreach (['height_cm', 'body_score', 'target_weight_kg', 'weight_control_kg', 'fat_control_kg', 'muscle_control_kg'] as $field) {
            if (is_string($input[$field] ?? null)) {
                $input[$field] = MobileNumber::digits($input[$field]);
            }
        }

        return $input;
    }

    private function buildMeasurements(array $data): array
    {
        $definitions = config('body_metrics.metrics');
        $numericValues = $data['measurements'] ?? [];
        $textValues = $data['text_measurements'] ?? [];
        $minimums = $data['reference_min'] ?? [];
        $maximums = $data['reference_max'] ?? [];
        $evaluations = $data['evaluation'] ?? [];
        $knownCodes = array_keys($definitions);
        $submittedCodes = array_unique(array_merge(array_keys($numericValues), array_keys($textValues), array_keys($minimums), array_keys($maximums), array_keys($evaluations)));
        abort_if(array_diff($submittedCodes, $knownCodes), 422, 'شاخص اندازه‌گیری ناشناخته است.');

        $rows = [];
        foreach ($definitions as $code => $definition) {
            $text = trim((string) ($textValues[$code] ?? ''));
            $value = $numericValues[$code] ?? null;
            $minimum = $minimums[$code] ?? null;
            $maximum = $maximums[$code] ?? null;
            $evaluation = trim((string) ($evaluations[$code] ?? ''));
            if (($value === null || $value === '') && $text === '' && ($minimum === null || $minimum === '') && ($maximum === null || $maximum === '') && $evaluation === '') {
                continue;
            }
            if (($definition['type'] ?? 'numeric') === 'text' && $text === '') {
                continue;
            }
            if (($definition['type'] ?? 'numeric') !== 'text' && ($value === null || $value === '')) {
                continue;
            }

            $rows[] = [
                'metric_code' => $code,
                'label_snapshot' => $definition['label'],
                'measurement_group' => $definition['group'] ?? null,
                'body_region' => $definition['region'] ?? null,
                'frequency_khz' => $definition['frequency_khz'] ?? null,
                'value' => ($definition['type'] ?? 'numeric') === 'text' ? null : $value,
                'text_value' => ($definition['type'] ?? 'numeric') === 'text' ? $text : null,
                'unit' => $definition['unit'] ?? null,
                'reference_min' => ($minimum !== null && $minimum !== '') ? $minimum : null,
                'reference_max' => ($maximum !== null && $maximum !== '') ? $maximum : null,
                'evaluation' => $evaluation ?: null,
                'display_order' => count($rows) + 1,
            ];
        }

        return $rows;
    }
}
