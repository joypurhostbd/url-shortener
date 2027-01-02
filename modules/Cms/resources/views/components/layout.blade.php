@props([
    'pageTitle' => null,
    'metaDescription' => null,
])

<x-layouts.public :title="$pageTitle" :meta-description="$metaDescription" max-width="max-w-5xl" main-class="py-12">
    {{ $slot }}
</x-layouts.public>
