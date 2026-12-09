import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';

window.Alpine = Alpine;
Alpine.plugin(collapse);

/**
 * Warranty check form: progressive enhancement.
 * Without JS the form posts normally; with JS it fetches the result card (loading/skeleton state).
 */
Alpine.data('warrantyCheck', (initial = '') => ({
    serial: initial,
    loading: false,
    error: '',
    async submit(event) {
        const form = event.target;
        this.error = '';
        const value = this.serial.trim();
        if (value.length < 4) {
            this.error = 'Please enter a valid serial number (at least 4 characters).';
            return;
        }
        this.loading = true;
        const results = document.getElementById('warranty-result');
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html',
                },
                body: new FormData(form),
                credentials: 'same-origin',
            });
            if (response.status === 429) {
                this.error = 'Too many verification attempts. Please wait a minute and try again.';
                return;
            }
            if (response.status === 419) {
                this.error = 'Your session has expired. Please refresh the page and try again.';
                return;
            }
            if (response.status === 422) {
                const data = await response.json().catch(() => null);
                this.error = data?.errors?.serial_number?.[0] ?? 'Please check the serial number and try again.';
                return;
            }
            if (!response.ok) {
                throw new Error('Request failed');
            }
            results.innerHTML = await response.text();
            results.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } catch (e) {
            this.error = 'We could not reach the verification service. Please check your connection and try again.';
        } finally {
            this.loading = false;
        }
    },
}));

Alpine.start();
