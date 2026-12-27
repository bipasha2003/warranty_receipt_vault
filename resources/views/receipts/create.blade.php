@extends('layouts.app')

@section('title', 'Upload receipt — Receipt Vault')

@section('content')

<x-page title="Upload receipt" subtitle="Add a photo or PDF. We'll read the details, then you check them." :back="route('receipts.index')" back-label="Receipts" width="max-w-2xl">
    <form method="POST" action="{{ route('receipts.store') }}" enctype="multipart/form-data" x-data="receiptUpload" class="rounded-lg border border-surface-200 bg-white p-6">
        @csrf
        <div class="relative rounded-lg border-2 border-dashed p-8 text-center transition-colors focus-within:border-accent-500"
             :class="dragover ? 'border-accent-400 bg-accent-50' : 'border-surface-300 hover:border-surface-400'"
             x-on:dragover.prevent="dragover = true" x-on:dragleave.prevent="dragover = false"
             x-on:drop.prevent="dragover = false; select($event.dataTransfer.files)">
            <img x-show="preview" x-cloak :src="preview" class="mx-auto mb-4 max-h-64 rounded-md object-contain" alt="Receipt preview">
            <p x-show="file" x-cloak class="text-sm text-surface-700"><span x-text="file?.name"></span> · <span x-text="file?.size"></span></p>
            <div x-show="!file">
                <p class="text-sm"><span class="font-medium text-accent-600">Choose a file</span> <span class="text-surface-500">or drag it here</span></p>
                <p class="mt-1 text-xs text-surface-500">JPEG, PNG, WebP or PDF, up to 10MB</p>
            </div>
            <input type="file" name="file" aria-label="Receipt file" required accept="image/jpeg,image/png,image/webp,application/pdf"
                   class="absolute inset-0 h-full w-full cursor-pointer opacity-0" x-ref="input" x-on:change="select($event.target.files)">
        </div>
        <x-button class="mt-6 w-full" ::disabled="!file">Upload receipt</x-button>
    </form>
</x-page>
@endsection
