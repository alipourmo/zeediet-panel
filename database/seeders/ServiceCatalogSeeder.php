<?php

namespace Database\Seeders;

use App\Models\BodyRegion;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServicePrice;
use Illuminate\Database\Seeder;

class ServiceCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $regions = [
            'abdomen' => 'شکم',
            'flank' => 'پهلو',
            'arm' => 'بازو',
            'thigh' => 'ران',
            'buttocks' => 'باسن',
            'double_chin' => 'غبغب',
            'face' => 'صورت',
            'back' => 'پشت',
            'whole_body' => 'کل بدن',
            'multiple' => 'چند ناحیه‌ای',
        ];
        $regionIds = [];
        foreach ($regions as $order => $name) {
            $region = BodyRegion::firstOrCreate(
                ['code' => $order],
                ['name' => $name, 'sort_order' => count($regionIds) + 1],
            );
            $regionIds[$order] = $region->id;
        }

        $catalog = [
            [
                'root' => 'رژیم و تغذیه', 'root_resource' => 'nutritionist', 'root_order' => 1,
                'groups' => [
                    ['name' => 'خدمات کاهش وزن', 'prefix' => 'N-WL', 'type' => 'diet', 'order' => 1, 'specialist' => true, 'services' => [
                        'رژیم کاهش وزن عمومی', 'رژیم کاهش وزن اصولی', 'رژیم کاهش وزن تدریجی', 'رژیم درمان چاقی', 'رژیم کاهش وزن شکمی', 'رژیم کاهش وزن پس از زایمان', 'رژیم کاهش وزن پس از یائسگی', 'رژیم کاهش وزن نوجوانان', 'رژیم نگهدارنده پس از کاهش وزن',
                    ]],
                    ['name' => 'خدمات افزایش وزن', 'prefix' => 'N-WG', 'type' => 'diet', 'order' => 2, 'specialist' => true, 'services' => [
                        'رژیم افزایش وزن اصولی', 'رژیم افزایش وزن افراد لاغر', 'رژیم افزایش توده عضلانی', 'رژیم افزایش وزن ورزشکاران',
                    ]],
                    ['name' => 'تثبیت وزن و تناسب اندام', 'prefix' => 'N-WM', 'type' => 'diet', 'order' => 3, 'specialist' => true, 'services' => [
                        'رژیم تثبیت وزن', 'رژیم جلوگیری از بازگشت وزن', 'رژیم کاهش درصد چربی بدن', 'رژیم تغییر ترکیب بدنی', 'رژیم حفظ عضلات در دوره کاهش وزن',
                    ]],
                    ['name' => 'رژیم‌های مبتنی بر الگوی غذایی', 'prefix' => 'N-DP', 'type' => 'diet', 'order' => 4, 'specialist' => true, 'services' => [
                        'رژیم کالری‌شماری', 'رژیم کم‌کالری (LCD)', 'رژیم بسیار کم‌کالری (VLCD)', 'رژیم کم‌کربوهیدرات', 'رژیم کتوژنیک', 'رژیم کم‌چربی', 'رژیم پرپروتئین', 'رژیم مدیترانه‌ای', 'رژیم فستینگ', 'رژیم 16/8', 'رژیم 5:2', 'رژیم پالئو', 'رژیم گیاه‌خواری', 'رژیم وگان', 'رژیم دش (DASH)', 'رژیم فلکسترین',
                    ]],
                    ['name' => 'رژیم‌های درمانی', 'prefix' => 'N-TH', 'type' => 'diet', 'order' => 5, 'specialist' => true, 'services' => [
                        'رژیم دیابت', 'رژیم مقاومت به انسولین', 'رژیم سندرم متابولیک', 'رژیم کبد چرب', 'رژیم کنترل کلسترول', 'رژیم کاهش تری‌گلیسیرید', 'رژیم کنترل فشار خون', 'رژیم بیماری‌های قلبی‌عروقی', 'رژیم بیماری‌های کلیوی', 'رژیم سنگ کلیه', 'رژیم نقرس', 'رژیم سندرم تخمدان پلی‌کیستیک (PCOS)', 'رژیم کم‌کاری تیروئید', 'رژیم پرکاری تیروئید', 'رژیم سندرم روده تحریک‌پذیر (IBS)', 'رژیم سلیاک', 'رژیم رفلاکس معده',
                    ]],
                    ['name' => 'رژیم گروه‌های خاص', 'prefix' => 'N-SG', 'type' => 'diet', 'order' => 6, 'specialist' => true, 'services' => [
                        'رژیم کودکان', 'رژیم نوجوانان', 'رژیم سالمندان', 'رژیم بارداری', 'رژیم شیردهی', 'رژیم پیش از بارداری', 'رژیم پس از زایمان', 'رژیم یائسگی', 'رژیم افراد کم‌تحرک', 'رژیم افراد پرتحرک',
                    ]],
                    ['name' => 'تغذیه ورزشی', 'prefix' => 'N-SN', 'type' => 'diet', 'order' => 7, 'specialist' => true, 'services' => [
                        'رژیم بدنسازی', 'رژیم عضله‌سازی', 'رژیم چربی‌سوزی', 'رژیم کات', 'رژیم حجم', 'رژیم کراس‌فیت', 'رژیم فیتنس', 'رژیم ورزشکاران استقامتی', 'رژیم ورزشکاران قدرتی', 'رژیم قبل از تمرین', 'رژیم بعد از تمرین', 'رژیم ریکاوری ورزشی',
                    ]],
                    ['name' => 'مشاوره تغذیه', 'prefix' => 'N-CS', 'type' => 'consultation', 'order' => 8, 'specialist' => true, 'services' => [
                        ['name' => 'مشاوره تغذیه حضوری', 'delivery' => 'in_person'], ['name' => 'مشاوره تغذیه آنلاین', 'delivery' => 'online'],
                        'مشاوره کاهش وزن', 'مشاوره افزایش وزن', 'مشاوره تثبیت وزن', 'مشاوره تغذیه ورزشی', 'مشاوره تغذیه درمانی', 'مشاوره اصلاح عادات غذایی', 'مشاوره پرخوری عصبی', 'مشاوره ریزه‌خواری', 'مشاوره اشتهای کاذب', 'مشاوره گرسنگی هیجانی',
                    ]],
                    ['name' => 'ارزیابی و آنالیز بدن', 'prefix' => 'N-BA', 'type' => 'assessment', 'order' => 9, 'specialist' => true, 'services' => [
                        'آنالیز ترکیب بدن', 'اندازه‌گیری درصد چربی بدن', 'اندازه‌گیری توده عضلانی', 'اندازه‌گیری چربی احشایی', 'اندازه‌گیری آب بدن', 'اندازه‌گیری BMI', 'محاسبه BMR', 'محاسبه TDEE', 'اندازه‌گیری دور کمر', 'اندازه‌گیری دور شکم', 'اندازه‌گیری دور باسن', 'اندازه‌گیری دور بازو', 'اندازه‌گیری دور ران', 'ارزیابی وضعیت تغذیه', 'ارزیابی پیشرفت رژیم',
                    ]],
                    ['name' => 'طراحی و اصلاح برنامه غذایی', 'prefix' => 'N-PL', 'type' => 'plan_design', 'order' => 10, 'specialist' => true, 'services' => [
                        'طراحی برنامه غذایی اختصاصی', 'طراحی برنامه غذایی هفتگی', 'طراحی برنامه غذایی ماهانه', 'طراحی برنامه غذایی اقتصادی', 'طراحی برنامه غذایی ایرانی', 'طراحی برنامه غذایی گیاه‌خواری', 'طراحی برنامه غذایی بدون گلوتن', 'طراحی برنامه غذایی بدون لاکتوز', 'اصلاح برنامه غذایی قبلی', 'بازبینی رژیم', 'تنظیم مجدد کالری و درشت‌مغذی‌ها', 'پیگیری و پشتیبانی رژیم',
                    ]],
                ],
            ],
            [
                'root' => 'خدمات دستگاهی', 'root_resource' => 'device', 'root_order' => 2,
                'groups' => [
                    ['name' => 'خدمات RF', 'prefix' => 'D-RF', 'type' => 'device', 'order' => 1, 'operator' => true, 'services' => [
                        ['name' => 'RF شکم', 'regions' => ['abdomen']], ['name' => 'RF پهلو', 'regions' => ['flank']], ['name' => 'RF بازو', 'regions' => ['arm']], ['name' => 'RF ران', 'regions' => ['thigh']], ['name' => 'RF باسن', 'regions' => ['buttocks']], ['name' => 'RF غبغب', 'regions' => ['double_chin']], ['name' => 'RF صورت', 'regions' => ['face']], 'RF سفت‌سازی پوست',
                    ]],
                    ['name' => 'خدمات کویتیشن', 'prefix' => 'D-CAV', 'type' => 'device', 'order' => 2, 'operator' => true, 'services' => [
                        ['name' => 'کویتیشن شکم', 'regions' => ['abdomen']], ['name' => 'کویتیشن پهلو', 'regions' => ['flank']], ['name' => 'کویتیشن ران', 'regions' => ['thigh']], ['name' => 'کویتیشن بازو', 'regions' => ['arm']], ['name' => 'کویتیشن باسن', 'regions' => ['buttocks']], ['name' => 'کویتیشن پشت', 'regions' => ['back']], ['name' => 'کویتیشن چند ناحیه‌ای', 'regions' => ['multiple']],
                    ]],
                    ['name' => 'خدمات EMS و HIFEM', 'prefix' => 'D-EMS', 'type' => 'device', 'order' => 3, 'operator' => true, 'services' => [
                        ['name' => 'EMS شکم', 'regions' => ['abdomen']], ['name' => 'EMS پهلو', 'regions' => ['flank']], ['name' => 'EMS بازو', 'regions' => ['arm']], ['name' => 'EMS ران', 'regions' => ['thigh']], ['name' => 'EMS باسن', 'regions' => ['buttocks']], ['name' => 'EMS کل بدن', 'regions' => ['whole_body']], ['name' => 'HIFEM شکم', 'regions' => ['abdomen']], ['name' => 'HIFEM باسن', 'regions' => ['buttocks']],
                    ]],
                    ['name' => 'خدمات دستگاه‌های ترکیبی', 'prefix' => 'D-CMB', 'type' => 'device', 'order' => 4, 'operator' => true, 'services' => [
                        'کویتیشن و RF', 'RF و EMS',
                    ]],
                ],
            ],
            [
                'root' => 'پایش و پشتیبانی', 'root_resource' => 'nutritionist', 'root_order' => 3,
                'groups' => [
                    ['name' => 'جلسات پیگیری', 'prefix' => 'F-UP', 'type' => 'followup', 'order' => 1, 'specialist' => true, 'services' => [
                        'پیگیری رژیم', 'پیگیری کاهش وزن', 'پیگیری افزایش وزن', 'پایش ترکیب بدن', 'پایش وزن', 'بررسی روند کاهش چربی', 'بررسی روند افزایش عضله', 'اصلاح برنامه غذایی', 'اصلاح رفتار غذایی',
                    ]],
                ],
            ],
        ];

        foreach ($catalog as $rootData) {
            $root = ServiceCategory::firstOrCreate(
                ['name' => $rootData['root']],
                ['parent_id' => null, 'appointment_resource' => $rootData['root_resource'], 'sort_order' => $rootData['root_order']],
            );
            foreach ($rootData['groups'] as $group) {
                $category = ServiceCategory::firstOrCreate(
                    ['name' => $group['name']],
                    [
                        'parent_id' => $root->id,
                        'appointment_resource' => $rootData['root_resource'],
                        'sort_order' => $group['order'],
                    ],
                );
                foreach ($group['services'] as $index => $entry) {
                    $entry = is_array($entry) ? $entry : ['name' => $entry];
                    $code = $group['prefix'].'-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);
                    $service = Service::firstOrCreate(
                        ['code' => $code],
                        [
                            'category_id' => $category->id,
                            'name' => $entry['name'],
                            'service_type' => $group['type'],
                            'delivery_mode' => $entry['delivery'] ?? (($group['type'] === 'device') ? 'in_person' : null),
                            'duration_minutes' => null,
                            'requires_operator' => (bool) ($group['operator'] ?? false),
                            'requires_specialist' => (bool) ($group['specialist'] ?? false),
                            'is_active' => true,
                        ],
                    );
                    if ($service->wasRecentlyCreated) {
                        $service->bodyRegions()->sync(collect($entry['regions'] ?? [])->map(fn (string $region): ?int => $regionIds[$region] ?? null)->filter()->values()->all());
                        ServicePrice::create([
                            'service_id' => $service->id,
                            'price' => '1000000.00',
                            'effective_from' => today()->toDateString(),
                        ]);
                    }
                }
            }
        }
    }
}
