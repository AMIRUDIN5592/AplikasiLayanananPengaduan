import { registerComplaintLocation } from './complaint-location';
import { registerComplaintsDataTable } from './complaints-datatable';
import { registerDistrictsDataTable } from './districts-datatable';
import { registerOfficersDataTable } from './officers-datatable';
import { registerSelect2 } from './select2';
import { registerUsersDataTable } from './users-datatable';

document.addEventListener('alpine:init', () => {
    registerComplaintLocation();
    registerUsersDataTable();
    registerDistrictsDataTable();
    registerOfficersDataTable();
    registerComplaintsDataTable();
    registerSelect2();
}, { once: true });

const viewport = window.visualViewport;

if (viewport && document.body.classList.contains('app-body')) {
    const updateKeyboardState = () => {
        const editing = document.activeElement?.matches('textarea, input:not([type="radio"]):not([type="checkbox"])');
        const keyboardOpen = window.matchMedia('(max-width: 1023px) and (pointer: coarse)').matches
            && editing && viewport.scale === 1 && window.innerHeight - viewport.height > 130;

        document.body.toggleAttribute('data-keyboard-open', keyboardOpen);
    };
    viewport.addEventListener('resize', updateKeyboardState);
    document.addEventListener('focusin', updateKeyboardState);
    document.addEventListener('focusout', () => window.requestAnimationFrame(updateKeyboardState));
}

function focusFirstError() {
    const invalidField = document.querySelector('form [aria-invalid="true"]');

    if (invalidField && invalidField !== document.activeElement) {
        invalidField.focus();
    }
}

document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-password-toggle]');
    if (!toggle) return;

    const field = document.getElementById(toggle.dataset.passwordToggle);
    if (!field) return;

    const showing = field.type === 'password';
    field.type = showing ? 'text' : 'password';
    toggle.textContent = showing ? 'Sembunyi' : 'Lihat';
    toggle.setAttribute('aria-label', showing ? 'Sembunyikan password' : 'Tampilkan password');
});

window.addEventListener('pageshow', (event) => {
    if (event.persisted && document.body.classList.contains('app-body')) {
        window.location.reload();
    }
});

function setNetworkMessage(message, loginRequired = false) {
    const notice = document.querySelector('[data-live-form] [data-network-message]');
    if (!notice) return;

    notice.hidden = !message;
    notice.textContent = message;
    if (loginRequired) {
        const login = document.createElement('a');
        login.href = '/masuk';
        login.textContent = 'Masuk kembali';
        notice.append(' ', login);
    }
}

function observeLivewire() {
    window.Livewire.interceptRequest(({ onSend, onSuccess, onFailure, onError }) => {
        onSend(() => setNetworkMessage(''));
        onSuccess(() => window.requestAnimationFrame(focusFirstError));
        onFailure(() => setNetworkMessage('Koneksi terputus. Periksa sambungan internet, lalu coba simpan kembali.'));
        onError(({ response, preventDefault }) => {
            if (!document.querySelector('[data-live-form]')) return;

            preventDefault();
            if ([401, 419].includes(response.status)) {
                setNetworkMessage('Sesi telah berakhir.', true);
            } else if ([403, 404].includes(response.status)) {
                setNetworkMessage('Akses ke formulir berubah. Buka kembali halaman ini untuk melanjutkan.');
            } else {
                setNetworkMessage('Pengiriman belum dapat dikonfirmasi. Coba simpan kembali.');
            }
        });
    });
}

focusFirstError();

if (window.Livewire?.interceptRequest) {
    observeLivewire();
} else {
    document.addEventListener('livewire:init', observeLivewire, { once: true });
}
