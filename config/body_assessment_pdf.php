<?php

return [
    'max_bytes' => (int) env('BODY_ASSESSMENT_PDF_MAX_BYTES', 10 * 1024 * 1024),
    'max_pages' => (int) env('BODY_ASSESSMENT_PDF_MAX_PAGES', 5),
    'render_dpi' => (int) env('BODY_ASSESSMENT_PDF_RENDER_DPI', 160),
    'process_timeout' => (int) env('BODY_ASSESSMENT_PDF_PROCESS_TIMEOUT', 25),
    'pdftoppm_binary' => env('BODY_ASSESSMENT_PDFTOPPM_BINARY', 'pdftoppm'),
    'tesseract_binary' => env('BODY_ASSESSMENT_TESSERACT_BINARY', 'tesseract'),
    'tesseract_language' => env('BODY_ASSESSMENT_TESSERACT_LANGUAGE', 'eng'),
];
