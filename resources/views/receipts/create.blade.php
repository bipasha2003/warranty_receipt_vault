@extends('layouts.app')

@section('title', 'Upload Receipt — Receipt Vault')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-8">
        <a href="{{ route('receipts.index') }}" class="inline-flex items-center gap-1 text-sm text-surface-500 hover:text-surface-700 transition-colors mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
            </svg>
            Back to receipts
        </a>
        <h1 class="text-2xl font-semibold text-surface-900">Upload Receipt</h1>
        <p class="mt-1 text-sm text-surface-500">Upload a photo of your purchase receipt. We'll extract the details for you.</p>
    </div>

    {{-- Validation errors --}}
    @if ($errors->any())
        <div class="mb-6 rounded-md bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('receipts.store') }}" enctype="multipart/form-data">
        @csrf

        {{-- Upload dropzone --}}
        <div x-data="imageUpload()" class="bg-white rounded-lg border border-surface-200 p-6">
            <div
                class="relative border-2 border-dashed rounded-lg p-8 text-center transition-colors"
                :class="dragover ? 'border-accent-400 bg-accent-50/50' : 'border-surface-300 hover:border-surface-400'"
                x-on:dragover.prevent="dragover = true"
                x-on:dragleave.prevent="dragover = false"
                x-on:drop.prevent="handleDrop($event)"
            >
                {{-- Preview --}}
                <template x-if="preview">
                    <div class="space-y-4">
                        <img :src="preview" class="mx-auto max-h-64 rounded-md object-contain" alt="Receipt preview">
                        <div class="text-sm text-surface-600">
                            <span x-text="fileName"></span>
                            <span class="text-surface-400">·</span>
                            <span x-text="fileSize"></span>
                        </div>
                        <button type="button" x-on:click="clear()" class="text-sm text-red-600 hover:text-red-700">Remove</button>
                    </div>
                </template>

                {{-- Upload prompt --}}
                <template x-if="!preview">
                    <div>
                        <svg xmlns="http://www.w3.org/2000/svg" class="mx-auto h-10 w-10 text-surface-300" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                        </svg>
                        <div class="mt-4">
                            <label for="image" class="cursor-pointer text-sm font-medium text-accent-600 hover:text-accent-700">
                                Choose a file
                            </label>
                            <span class="text-sm text-surface-500"> or drag and drop</span>
                        </div>
                        <p class="mt-1 text-xs text-surface-400">JPEG, PNG, WebP, or HEIC up to 10MB</p>
                    </div>
                </template>

                <input
                    type="file"
                    id="image"
                    name="image"
                    accept="image/jpeg,image/jpg,image/png,image/webp,image/heic"
                    class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                    x-on:change="handleSelect($event)"
                    x-ref="fileInput"
                >
            </div>

            <button
                type="submit"
                id="upload-btn"
                class="mt-6 w-full rounded-md bg-accent-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-accent-700 focus:outline-none focus:ring-2 focus:ring-accent-600 focus:ring-offset-2 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                :disabled="!preview"
            >
                Upload receipt
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
    function imageUpload() {
        return {
            preview: null,
            fileName: '',
            fileSize: '',
            dragover: false,

            handleSelect(event) {
                const file = event.target.files[0];
                if (file) this.setFile(file);
            },

            handleDrop(event) {
                this.dragover = false;
                const file = event.dataTransfer.files[0];
                if (file && file.type.startsWith('image/')) {
                    this.$refs.fileInput.files = event.dataTransfer.files;
                    this.setFile(file);
                }
            },

            setFile(file) {
                this.fileName = file.name;
                this.fileSize = this.formatSize(file.size);
                const reader = new FileReader();
                reader.onload = (e) => { this.preview = e.target.result; };
                reader.readAsDataURL(file);
            },

            clear() {
                this.preview = null;
                this.fileName = '';
                this.fileSize = '';
                this.$refs.fileInput.value = '';
            },

            formatSize(bytes) {
                if (bytes < 1024) return bytes + ' B';
                if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
                return (bytes / 1048576).toFixed(1) + ' MB';
            }
        };
    }
</script>
@endpush
