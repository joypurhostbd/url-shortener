@php
    $themeResolver = app(\Modules\Appearance\Contracts\ThemeResolver::class);
    $styleBlock = $themeResolver->renderStyleBlock();
@endphp

@if ($styleBlock !== '')
<style data-jph-theme>
{!! $styleBlock !!}
</style>
@endif
