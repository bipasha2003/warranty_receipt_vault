import Alpine from 'alpinejs';
import { Passkeys } from '@laravel/passkeys';

// The login page calls Passkeys directly from its markup.
window.Passkeys = Passkeys;

const formatSize = (bytes) => bytes < 1048576
    ? `${(bytes / 1024).toFixed(1)} KB`
    : `${(bytes / 1048576).toFixed(1)} MB`;

// Upload form with preview and drag and drop.
Alpine.data('receiptUpload', () => ({
    file: null,
    preview: null,
    dragover: false,

    select(files) {
        if (!files.length) return this.clear();

        this.$refs.input.files = files;
        this.file = { name: files[0].name, size: formatSize(files[0].size) };
        this.setPreview(files[0].type.startsWith('image/') ? URL.createObjectURL(files[0]) : null);
    },

    clear() {
        this.$refs.input.value = '';
        this.file = null;
        this.setPreview(null);
    },

    setPreview(url) {
        if (this.preview) URL.revokeObjectURL(this.preview);
        this.preview = url;
    },
}));

// Repeating item rows on the review form.
Alpine.data('receiptItems', (items) => ({
    items: [],
    nextKey: 0,

    init() {
        items.forEach((item) => this.add(item));
        if (!this.items.length) this.add();
    },

    add(item = {}) {
        this.items.push({
            id: '', name: '', category: 'other', price: '', warranty_months: 12, uncertain: false,
            ...item, key: this.nextKey++,
        });
    },

    remove(index) {
        this.items.splice(index, 1);
    },
}));

// Reload the review page once the AI has finished reading the receipt.
Alpine.data('parseStatus', (url) => ({
    timer: null,
    slow: false,

    init() {
        const startedAt = Date.now();

        this.timer = setInterval(async () => {
            this.slow = Date.now() - startedAt > 60000;

            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (response.ok && !(await response.json()).processing) window.location.reload();
            } catch {
                // Offline for a moment: try again on the next tick.
            }
        }, 3000);
    },

    destroy() {
        clearInterval(this.timer);
    },
}));

// Add and remove passkeys on the settings page.
Alpine.data('passkeyManager', () => ({
    name: '',
    busy: false,
    error: null,

    async register() {
        this.busy = true;
        this.error = null;

        try {
            await Passkeys.register({ name: this.name });
            window.location.reload();
        } catch (e) {
            this.busy = false;
            if (e.name !== 'AbortError' && e.name !== 'NotAllowedError') {
                this.error = 'The passkey could not be added. Confirm your password and try again.';
            }
        }
    },
}));

window.Alpine = Alpine;
Alpine.start();
