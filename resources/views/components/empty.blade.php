@props(['title'])
<div class="bg-white rounded-lg border border-surface-200 p-12 text-center">
    <h2 class="text-sm font-medium text-surface-900">{{ $title }}</h2>
    <div class="mt-1 text-sm text-surface-500">{{ $slot }}</div>
    @isset($action)
        <div class="mt-6">{{ $action }}</div>
    @endisset
</div>
