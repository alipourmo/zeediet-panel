<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Smalot\PdfParser\Config as PdfParserConfig;
use Smalot\PdfParser\Parser;
use Symfony\Component\Process\Process;
use Throwable;

class BodyAssessmentPdfImporter
{
    /**
     * Extract only recognized clinical measurements. The uploaded document is
     * never copied to application storage; OCR page images live in a private
     * temporary directory and are removed in finally.
     *
     * @return array{input: array<string, mixed>, mapped_count: int, method: 'text'|'ocr'}
     */
    public function extract(UploadedFile $file): array
    {
        $parserConfig = new PdfParserConfig();
        $parserConfig->setDecodeMemoryLimit(64 * 1024 * 1024);
        $parserConfig->setMaxNestingDepth(500);

        try {
            $document = (new Parser([], $parserConfig))->parseFile($file->getRealPath());
        } catch (Throwable) {
            throw new \RuntimeException('خواندن PDF ممکن نشد. فایل را بررسی کنید یا خروجی دیگری از دستگاه بگیرید.');
        }

        try {
            $pages = $document->getPages();
            if (count($pages) < 1 || count($pages) > (int) config('body_assessment_pdf.max_pages', 5)) {
                throw new \RuntimeException('تعداد صفحات PDF خارج از محدوده مجاز است.');
            }

            $text = trim($document->getText());
        } catch (\RuntimeException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw new \RuntimeException('ساختار PDF قابل‌خواندن نیست؛ فایل را بررسی کنید یا ورود دستی را ادامه دهید.');
        }
        $method = 'text';
        if (mb_strlen(preg_replace('/\s+/u', '', $text) ?? '') < 20) {
            $text = $this->recognizePages($file->getRealPath(), count($pages));
            $method = 'ocr';
        }

        if (trim($text) === '') {
            throw new \RuntimeException('متنی از گزارش خوانده نشد؛ PDF را بررسی کنید یا مقادیر را دستی وارد کنید.');
        }

        return $this->mapText($text, $method);
    }

    /**
     * @return array{input: array<string, mixed>, mapped_count: int, method: 'text'|'ocr'}
     */
    private function mapText(string $text, string $method): array
    {
        $text = str_replace(["\r\n", "\r", "\u{00A0}"], ["\n", "\n", ' '], $text);
        $text = MobileNumber::digits($text);
        $lines = array_values(array_filter(array_map('trim', explode("\n", $text)), fn (string $line) => $line !== ''));
        $input = [
            'measurements' => [],
            'reference_min' => [],
            'reference_max' => [],
            'evaluation' => [],
        ];
        $mappedCount = 0;

        $fieldRows = [
            'height_cm' => ['Height'],
            'body_score' => ['Body score'],
            'target_weight_kg' => ['Recommended target weight'],
            'weight_control_kg' => ['Weight control'],
            'fat_control_kg' => ['Fat control'],
            'muscle_control_kg' => ['Muscle control'],
        ];
        foreach ($fieldRows as $field => $labels) {
            $row = $this->findRow($lines, $labels);
            $value = $row === null ? null : $this->firstNumber($row);
            if ($value !== null) {
                $input[$field] = $value;
                $mappedCount++;
            }
        }

        $assessmentDate = $this->assessmentDate($text);
        $input['assessment_date'] = $assessmentDate ?? now()->format('Y-m-d\\TH:i');

        $metricRows = [
            'weight' => ['Weight'],
            'fat_mass' => ['Fat mass'],
            'bone_mass' => ['Bone mass'],
            'protein_mass' => ['Protein mass'],
            'water_weight' => ['Water weight'],
            'muscle_mass' => ['Muscle mass'],
            'skeletal_muscle' => ['Skeletal muscle'],
            'body_fat_percentage' => ['Body fat rate'],
            'bmi' => ['BMI'],
            'visceral_fat_grade' => ['Visceral fat grade'],
            'basal_metabolic_rate' => ['Basal metabolic rate'],
            'fat_free_body_weight' => ['Fat-free body weight'],
            'subcutaneous_fat_percentage' => ['Subcutaneous fat'],
            'smi' => ['SMI'],
            'body_age' => ['Body age'],
            'waist_hip_ratio' => ['WHR'],
        ];

        foreach ($metricRows as $code => $labels) {
            $row = $this->findRow($lines, $labels);
            if ($row === null) {
                continue;
            }

            $value = $this->firstNumber($row);
            if ($value === null) {
                continue;
            }
            $input['measurements'][$code] = $value;
            $input['reference_min'][$code] = $this->rangeMinimum($row);
            $input['reference_max'][$code] = $this->rangeMaximum($row);
            $evaluation = $this->evaluation($row);
            if ($evaluation !== null) {
                $input['evaluation'][$code] = $evaluation;
            }
            $mappedCount++;
        }

        $shareRows = [
            'weight_percentage_of_composition' => ['Weight'],
            'fat_mass_percentage_of_weight' => ['Fat mass'],
            'bone_mass_percentage_of_weight' => ['Bone mass'],
            'protein_mass_percentage_of_weight' => ['Protein mass'],
            'water_weight_percentage_of_weight' => ['Water weight'],
            'muscle_mass_percentage_of_weight' => ['Muscle mass'],
            'skeletal_muscle_percentage_of_weight' => ['Skeletal muscle'],
        ];
        foreach ($shareRows as $code => $labels) {
            $row = $this->findRow($lines, $labels);
            $share = $row === null ? null : $this->percentageAfterRange($row);
            if ($share !== null) {
                $input['measurements'][$code] = $share;
                $mappedCount++;
            }
        }

        $this->mapImpedanceRows($lines, $input, $mappedCount);
        $this->mapBalanceRows($text, $input, $mappedCount);

        return ['input' => $input, 'mapped_count' => $mappedCount, 'method' => $method];
    }

    /** @param list<string> $lines */
    private function findRow(array $lines, array $labels): ?string
    {
        foreach ($lines as $index => $line) {
            foreach ($labels as $label) {
                $pattern = '/\\b'.preg_quote($label, '/').'(?:\\s*\\([^)]*\\))?\\s*[:=]?\\s*(.*)$/iu';
                if (! preg_match($pattern, $line, $matches)) {
                    continue;
                }

                $tail = trim($matches[1] ?? '');
                if ($tail !== '' && preg_match('/^[A-Za-z-]+\\b/u', $tail) && ! preg_match('/^[+-]?\\d/u', $tail)) {
                    continue;
                }
                if ($tail === '' && isset($lines[$index + 1]) && preg_match('/^[+-]?\d/u', $lines[$index + 1])) {
                    return $matches[0].' '.$lines[$index + 1];
                }

                return $matches[0];
            }
        }

        return null;
    }

    private function firstNumber(string $line): ?string
    {
        if (! preg_match('/(?<![A-Za-z])[-+]?\d+(?:[.,]\d+)?/u', $line, $match)) {
            return null;
        }

        return str_replace(',', '.', $match[0]);
    }

    private function rangeMinimum(string $line): ?string
    {
        return $this->rangeValues($line)[0] ?? null;
    }

    private function rangeMaximum(string $line): ?string
    {
        return $this->rangeValues($line)[1] ?? null;
    }

    /** @return list<string> */
    private function rangeValues(string $line): array
    {
        if (! preg_match('/\(\s*([-+]?\d+(?:[.,]\d+)?)\s*[-–]\s*([-+]?\d+(?:[.,]\d+)?)\s*\)/u', $line, $match)) {
            return [];
        }

        return [str_replace(',', '.', $match[1]), str_replace(',', '.', $match[2])];
    }

    private function percentageAfterRange(string $line): ?string
    {
        if (! preg_match('/\)\s*([-+]?\d+(?:[.,]\d+)?)/u', $line, $match)) {
            return null;
        }

        return str_replace(',', '.', $match[1]);
    }

    private function evaluation(string $line): ?string
    {
        if (preg_match('/\b(Excellent|High|Standard|Normal|Low|Thin|Overweight|Balanced)\b/iu', $line, $match)) {
            return ucfirst(strtolower($match[1]));
        }

        return null;
    }

    /**
     * @param array<string, mixed> $input
     */
    private function mapImpedanceRows(array $lines, array &$input, int &$mappedCount): void
    {
        $regions = ['right_arm', 'left_arm', 'trunk', 'right_leg', 'left_leg'];
        foreach ($lines as $line) {
            if (! preg_match('/^\s*(20|100)\s*\(?\s*kHz\s*\)?\s*(.*)$/iu', $line, $match)) {
                continue;
            }

            preg_match_all('/[-+]?\d+(?:[.,]\d+)?/u', $match[2], $numbers);
            if (count($numbers[0]) < count($regions)) {
                continue;
            }
            foreach ($regions as $index => $region) {
                $code = 'impedance_'.$match[1].'_'.$region;
                $input['measurements'][$code] = str_replace(',', '.', $numbers[0][$index]);
                $mappedCount++;
            }
        }
    }

    /**
     * @param array<string, mixed> $input
     */
    private function mapBalanceRows(string $text, array &$input, int &$mappedCount): void
    {
        if (! preg_match('/Body balance evaluation(.*?)(?:\n\s*\n|$)/isu', $text, $section)) {
            return;
        }

        foreach ([
            'upper_balance' => 'Upper',
            'lower_balance' => 'Lower',
            'upper_lower_balance' => 'Upper-lower',
        ] as $code => $label) {
            if (preg_match('/\b'.preg_quote($label, '/').'\b\s*[:\-]?\s*(Balanced|Unbalanced|Good|Poor)/iu', $section[1], $match)) {
                $input['text_measurements'][$code] = ucfirst(strtolower($match[1]));
                $mappedCount++;
            }
        }
    }

    private function assessmentDate(string $text): ?string
    {
        if (! preg_match('/Testing\s*time\s*[:：]?\s*([A-Za-z]{3}\s+\d{1,2},?\s*\d{4}\s+\d{1,2}:\d{2}(?::\d{2})?)/iu', $text, $match)) {
            return null;
        }

        try {
            return CarbonImmutable::parse(str_replace(',', '', $match[1]))->format('Y-m-d\\TH:i');
        } catch (Throwable) {
            return null;
        }
    }

    private function recognizePages(string $pdfPath, int $pageCount): string
    {
        $directory = tempnam(sys_get_temp_dir(), 'zd-pdf-');
        if ($directory === false) {
            throw new \RuntimeException('فضای موقت پردازش PDF در دسترس نیست.');
        }
        unlink($directory);
        if (! mkdir($directory, 0700, true)) {
            throw new \RuntimeException('فضای موقت پردازش PDF در دسترس نیست.');
        }

        try {
            $output = [];
            for ($page = 1; $page <= $pageCount; $page++) {
                $prefix = $directory.DIRECTORY_SEPARATOR.'page-'.$page;
                $convert = new Process([
                    (string) config('body_assessment_pdf.pdftoppm_binary', 'pdftoppm'),
                    '-f', (string) $page,
                    '-l', (string) $page,
                    '-r', (string) config('body_assessment_pdf.render_dpi', 160),
                    '-singlefile', '-png',
                    $pdfPath, $prefix,
                ]);
                $convert->setTimeout((float) config('body_assessment_pdf.process_timeout', 25));
                $convert->run();
                if (! $convert->isSuccessful()) {
                    throw new \RuntimeException('برای PDF تصویری، ابزار تبدیل صفحه به تصویر روی سرور در دسترس نیست.');
                }

                $imagePath = $prefix.'.png';
                if (! is_file($imagePath) || filesize($imagePath) > 20 * 1024 * 1024) {
                    throw new \RuntimeException('تصویر موقت PDF قابل پردازش نیست یا بیش از حد بزرگ است.');
                }

                $ocr = new Process([
                    (string) config('body_assessment_pdf.tesseract_binary', 'tesseract'),
                    $imagePath,
                    'stdout',
                    '-l', (string) config('body_assessment_pdf.tesseract_language', 'eng'),
                    '--psm', '6',
                ]);
                $ocr->setTimeout((float) config('body_assessment_pdf.process_timeout', 25));
                $ocr->run();
                if (! $ocr->isSuccessful()) {
                    throw new \RuntimeException('ابزار OCR روی سرور در دسترس نیست یا نتوانست این گزارش را بخواند.');
                }
                $output[] = $ocr->getOutput();
            }

            return implode("\n", $output);
        } catch (Throwable $exception) {
            if ($exception instanceof \RuntimeException) {
                throw $exception;
            }
            throw new \RuntimeException('پردازش موقت OCR انجام نشد.');
        } finally {
            $this->removeTemporaryDirectory($directory);
        }
    }

    private function removeTemporaryDirectory(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }
        foreach (glob($directory.DIRECTORY_SEPARATOR.'*') ?: [] as $path) {
            if (is_file($path) || is_link($path)) {
                @unlink($path);
            }
        }
        @rmdir($directory);
    }
}
