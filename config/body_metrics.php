<?php

$regions = [
    'right_arm' => 'بازوی راست',
    'left_arm' => 'بازوی چپ',
    'trunk' => 'تنه',
    'right_leg' => 'پای راست',
    'left_leg' => 'پای چپ',
];

$metrics = [
    'weight' => ['label' => 'وزن', 'unit' => 'kg', 'group' => 'composition'],
    'fat_mass' => ['label' => 'توده چربی', 'unit' => 'kg', 'group' => 'composition'],
    'bone_mass' => ['label' => 'توده استخوانی', 'unit' => 'kg', 'group' => 'composition'],
    'protein_mass' => ['label' => 'توده پروتئین', 'unit' => 'kg', 'group' => 'composition'],
    'water_weight' => ['label' => 'وزن آب بدن', 'unit' => 'kg', 'group' => 'composition'],
    'muscle_mass' => ['label' => 'توده عضلانی', 'unit' => 'kg', 'group' => 'composition'],
    'skeletal_muscle' => ['label' => 'عضله اسکلتی', 'unit' => 'kg', 'group' => 'composition'],
    'weight_percentage_of_composition' => ['label' => 'درصد وزن از وزن بدن', 'unit' => '%', 'group' => 'composition_share'],
    'fat_mass_percentage_of_weight' => ['label' => 'درصد توده چربی از وزن بدن', 'unit' => '%', 'group' => 'composition_share'],
    'bone_mass_percentage_of_weight' => ['label' => 'درصد توده استخوانی از وزن بدن', 'unit' => '%', 'group' => 'composition_share'],
    'protein_mass_percentage_of_weight' => ['label' => 'درصد توده پروتئین از وزن بدن', 'unit' => '%', 'group' => 'composition_share'],
    'water_weight_percentage_of_weight' => ['label' => 'درصد آب بدن از وزن بدن', 'unit' => '%', 'group' => 'composition_share'],
    'muscle_mass_percentage_of_weight' => ['label' => 'درصد توده عضلانی از وزن بدن', 'unit' => '%', 'group' => 'composition_share'],
    'skeletal_muscle_percentage_of_weight' => ['label' => 'درصد عضله اسکلتی از وزن بدن', 'unit' => '%', 'group' => 'composition_share'],
    'body_fat_percentage' => ['label' => 'درصد چربی بدن', 'unit' => '%', 'group' => 'obesity'],
    'bmi' => ['label' => 'شاخص BMI', 'unit' => 'kg/m2', 'group' => 'obesity'],
    'visceral_fat_grade' => ['label' => 'درجه چربی احشایی', 'unit' => 'grade', 'group' => 'other'],
    'basal_metabolic_rate' => ['label' => 'متابولیسم پایه', 'unit' => 'kcal', 'group' => 'other'],
    'fat_free_body_weight' => ['label' => 'توده بدون چربی', 'unit' => 'kg', 'group' => 'other'],
    'subcutaneous_fat_percentage' => ['label' => 'چربی زیرپوستی', 'unit' => '%', 'group' => 'other'],
    'smi' => ['label' => 'SMI', 'unit' => 'kg/m2', 'group' => 'other'],
    'body_age' => ['label' => 'سن بدن', 'unit' => 'year', 'group' => 'other'],
    'waist_hip_ratio' => ['label' => 'نسبت دور کمر به باسن', 'unit' => 'ratio', 'group' => 'other'],
    'body_type' => ['label' => 'تیپ بدنی دستگاه', 'unit' => null, 'group' => 'classification', 'type' => 'text'],
    'upper_balance' => ['label' => 'تعادل بالاتنه', 'unit' => null, 'group' => 'classification', 'type' => 'text'],
    'lower_balance' => ['label' => 'تعادل پایین‌تنه', 'unit' => null, 'group' => 'classification', 'type' => 'text'],
    'upper_lower_balance' => ['label' => 'تعادل بالاتنه و پایین‌تنه', 'unit' => null, 'group' => 'classification', 'type' => 'text'],
];

foreach ($regions as $code => $label) {
    $metrics['segmental_fat_mass_'.$code] = ['label' => 'چربی بخش‌بندی‌شده — '.$label, 'unit' => 'kg', 'group' => 'segmental_fat', 'region' => $code];
    $metrics['segmental_fat_percentage_'.$code] = ['label' => 'درصد چربی بخش‌بندی‌شده — '.$label, 'unit' => '%', 'group' => 'segmental_fat', 'region' => $code];
    $metrics['segmental_muscle_mass_'.$code] = ['label' => 'عضله بخش‌بندی‌شده — '.$label, 'unit' => 'kg', 'group' => 'muscle_balance', 'region' => $code];
    $metrics['segmental_muscle_percentage_'.$code] = ['label' => 'درصد عضله بخش‌بندی‌شده — '.$label, 'unit' => '%', 'group' => 'muscle_balance', 'region' => $code];
}

foreach ([20, 100] as $frequency) {
    foreach ($regions as $code => $label) {
        $metricCode = 'impedance_'.$frequency.'_'.$code;
        $metrics[$metricCode] = ['label' => 'امپدانس '.$frequency.' kHz — '.$label, 'unit' => 'ohm', 'group' => 'impedance', 'region' => $code, 'frequency_khz' => $frequency];
    }
}

return [
    'groups' => [
        'composition' => 'ترکیب بدن',
        'composition_share' => 'درصدهای ترکیب بدن',
        'obesity' => 'ارزیابی چاقی',
        'other' => 'شاخص‌های دیگر',
        'classification' => 'طبقه‌بندی و تعادل',
        'segmental_fat' => 'چربی بخش‌بندی‌شده',
        'muscle_balance' => 'توازن عضله',
        'impedance' => 'امپدانس بیوالکتریکی',
    ],
    'metrics' => $metrics,
];
