<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceCategory;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServiceCategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.service-categories.index', [
            'categories' => ServiceCategory::with(['parent', 'services', 'children.services'])
                ->whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->get(),
            'parents' => ServiceCategory::whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->get(),
            'appointmentResources' => [
                'device' => 'دستگاه',
                'nutritionist' => 'متخصص تغذیه',
                'device_and_nutritionist' => 'دستگاه و متخصص تغذیه',
            ],
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $data = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'name' => ['required', 'string', 'max:100', Rule::unique('service_categories', 'name')],
            'appointment_resource' => ['required', Rule::in(ServiceCategory::APPOINTMENT_RESOURCES)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ]);

        $category = DB::transaction(function () use ($data, $audit): ServiceCategory {
            $parentId = $data['parent_id'] ?? null;
            if ($parentId) {
                $parent = ServiceCategory::whereKey($parentId)->whereNull('parent_id')->lockForUpdate()->firstOrFail();
                abort_if($parent->services()->exists(), 422, 'دسته‌ای که مستقیماً خدمت دارد، نمی‌تواند به زیردسته تبدیل شود. ابتدا خدمت‌های آن را جابه‌جا کنید.');
            }

            $category = ServiceCategory::create([
                'parent_id' => $parentId,
                'name' => trim($data['name']),
                'appointment_resource' => $data['appointment_resource'],
                'sort_order' => $data['sort_order'] ?? 0,
            ]);
            $audit->record('service_categories.created', $category, [], [
                'parent_id' => $category->parent_id,
                'name' => $category->name,
                'appointment_resource' => $category->appointment_resource,
                'sort_order' => $category->sort_order,
            ]);

            return $category;
        });

        return redirect()->route('admin.service-categories.index')->with('status', 'دسته خدمت ثبت شد.');
    }
}
