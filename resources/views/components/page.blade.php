@props(['title', 'subtitle' => null, 'back' => null, 'backLabel' => 'Back', 'width' => 'max-w-7xl'])
<div class="{{ $width }} mx-auto px-4 sm:px-6 lg:px-8 py-8">
    @if ($back)
        <a href="{{ $back }}" class="mb-4 inline-block text-sm text-surface-500 hover:text-surface-700">&larr; {{ $backLabel }}</a>
    @endif

    <header class="mb-8 flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-2xl font-semibold text-surface-900 break-words">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-1 text-sm text-surface-500">{{ $subtitle }}</p>
            @endif
        </div>
        @isset($actions)
            <div class="flex flex-wrap items-center gap-3">{{ $actions }}</div>
        @endisset
    </header>

    @if (session('status'))
        <div role="status" class="mb-6 rounded-md bg-accent-50 border border-accent-200 px-4 py-3 text-sm text-accent-800">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-6 rounded-md bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
            <ul class="list-disc list-inside space-y-1">
                @foreach (array_unique($errors->all()) as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{ $slot }}
</div>
