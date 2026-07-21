import Alpine from 'alpinejs';
import { Passkeys } from '@laravel/passkeys';

// Make Passkeys available globally for Alpine components
window.Passkeys = Passkeys;

window.Alpine = Alpine;
Alpine.start();
