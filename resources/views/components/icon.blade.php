@props(['name', 'size' => 20])
@php
    $iconFile = preg_match('/\A[a-z0-9-]+\z/', $name) ? resource_path('icons/lucide/'.$name.'.svg') : null;
    $svg = $iconFile && is_file($iconFile) ? file_get_contents($iconFile) : '';
    $iconSize = max(1, min(64, (int) $size));
    $svg = str_replace(['class="lucide ', 'width="24"', 'height="24"', '<svg'], ['class="lucide-icon lucide ', 'width="'.$iconSize.'"', 'height="'.$iconSize.'"', '<svg aria-hidden="true" focusable="false"'], $svg);
@endphp
{!! $svg !!}
