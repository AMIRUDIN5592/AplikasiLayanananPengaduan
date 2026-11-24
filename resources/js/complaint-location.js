function complaintLocation(wire) {
    return {
        locating: false,
        feedback: '',
        requestNumber: 0,

        get hasCoordinates() {
            return wire.latitude !== null && wire.longitude !== null;
        },

        get coordinateLabel() {
            return this.hasCoordinates ? [wire.latitude, wire.longitude].join(', ') : '';
        },

        switchMode(mode) {
            wire.$set('locationMode', mode, false);

            if (mode === 'manual') {
                this.requestNumber++;
                this.clearCoordinates();
                this.locating = false;
                this.feedback = '';
            }
        },

        clearCoordinates() {
            wire.$set('latitude', null, false);
            wire.$set('longitude', null, false);
        },

        capture() {
            if (wire.locationMode !== 'device' || this.locating) return;

            if (!window.isSecureContext || !navigator.geolocation) {
                this.feedback = 'Lokasi perangkat tidak tersedia di halaman ini. Pilih Ketik Manual untuk melanjutkan.';
                return;
            }

            const requestNumber = ++this.requestNumber;
            const isCurrentRequest = () => requestNumber === this.requestNumber && wire.locationMode === 'device';
            this.clearCoordinates();
            this.locating = true;
            this.feedback = 'Sedang mencari titik lokasi perangkat.';

            navigator.geolocation.getCurrentPosition(
                ({ coords }) => {
                    if (!isCurrentRequest()) return;

                    wire.$set('latitude', coords.latitude.toFixed(6), false);
                    wire.$set('longitude', coords.longitude.toFixed(6), false);
                    this.locating = false;
                    this.feedback = Number.isFinite(coords.accuracy)
                        ? 'Perkiraan akurasi sekitar ' + Math.ceil(coords.accuracy) + ' meter.'
                        : 'Titik lokasi perangkat berhasil diambil.';
                },
                ({ code }) => {
                    if (!isCurrentRequest()) return;

                    this.locating = false;
                    if (code === 1) {
                        this.feedback = 'Akses lokasi ditolak. Izinkan lokasi di pengaturan browser atau pilih Ketik Manual.';
                    } else {
                        this.feedback = 'Titik lokasi belum ditemukan. Coba lagi atau pilih Ketik Manual.';
                    }
                },
                { enableHighAccuracy: true, maximumAge: 0, timeout: 12000 },
            );
        },
    };
}

export function registerComplaintLocation() {
    window.Alpine.data('complaintLocation', complaintLocation);
}
