<div>
    @if ($districts->isEmpty())
        <div class="message message--notice" role="status">Daftar kecamatan belum tersedia. Coba kembali setelah pengelola memperbarui data wilayah.</div>
    @endif
    <form wire:submit="save" x-data="complaintLocation($wire)" data-live-form class="form-flow complaint-form" novalidate>
        <div class="complaint-form-group">
            <h2 class="form-heading"><span class="form-step-badge">1</span>Gangguan Air</h2>
            <x-field name="disturbanceType" label="Jenis gangguan" wire:model="disturbanceType" placeholder="Contoh: Air tidak mengalir" maxlength="100" required />
            <x-field type="textarea" name="description" label="Deskripsi" wire:model="description" hint="Jelaskan gangguan dan kapan mulai terjadi." maxlength="2000" required />
        </div>
        <div class="complaint-form-group">
            <h2 class="form-heading"><span class="form-step-badge">2</span>Lokasi Gangguan</h2>
            <div class="field">
                <label for="districtId">Kecamatan</label>
                @php
                    $districtOptions = $districts->map(fn ($district) => [
                        'value' => (string) $district->id,
                        'label' => $district->name,
                        'sub' => $district->code,
                    ])->values()->all();
                @endphp
                <div wire:ignore>
                    <x-select2
                        id="districtId"
                        :options="$districtOptions"
                        :value="$districtId"
                        placeholder="Pilih kecamatan"
                        search-placeholder="Cari nama atau kode kecamatan…"
                        :invalid="$errors->has('districtId')"
                        sync-expr="$wire.districtId"
                        @select2-change="$wire.set('districtId', $event.detail.value)"
                    />
                </div>
                @error('districtId')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <fieldset class="location-options">
                <legend>Metode lokasi</legend>
                <div class="location-choices">
                    <label class="location-choice">
                        <input type="radio" name="locationMode" value="manual" @checked($locationMode === 'manual')
                            x-bind:checked="$wire.locationMode === 'manual'" x-on:change="switchMode('manual')">
                        <span class="choice-icon"><x-icon name="edit" :size="17" /></span>
                        <span>Ketik Manual</span>
                    </label>
                    <label class="location-choice">
                        <input type="radio" name="locationMode" value="device" @checked($locationMode === 'device')
                            x-bind:checked="$wire.locationMode === 'device'" x-on:change="switchMode('device')">
                        <span class="choice-icon"><x-icon name="target" :size="18" /></span>
                        <span>Lokasi Saat Ini</span>
                    </label>
                </div>
                @error('locationMode')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            </fieldset>
            <div class="location-capture" x-show="$wire.locationMode === 'device'" x-cloak>
                <div class="location-capture-info">
                    <strong x-text="hasCoordinates ? 'Titik lokasi siap digunakan' : 'Gunakan titik lokasi perangkat'"></strong>
                    <p class="field-hint" x-show="!hasCoordinates">Izinkan akses lokasi di browser. Pastikan Anda berada di lokasi gangguan.</p>
                    <p class="coordinate-text" x-show="hasCoordinates" x-text="coordinateLabel"></p>
                </div>
                <button id="capture-location" class="button button--secondary" type="button" x-on:click="capture"
                    x-bind:disabled="locating" aria-describedby="location-feedback{{ $errors->hasAny(['latitude', 'longitude']) ? ' location-coordinates-error' : '' }}"
                    @if ($errors->hasAny(['latitude', 'longitude'])) aria-invalid="true" @endif>
                    <x-icon name="target" :size="18" />
                    <span x-text="locating ? 'Mencari Lokasi…' : (hasCoordinates ? 'Ambil Ulang Lokasi' : 'Ambil Lokasi Perangkat')"></span>
                </button>
                <p id="location-feedback" class="location-feedback" role="status" x-text="feedback"></p>
                @if ($errors->hasAny(['latitude', 'longitude']))
                    <p id="location-coordinates-error" class="field-error" role="alert" x-show="!hasCoordinates">Ambil titik lokasi perangkat yang valid atau pilih Ketik Manual.</p>
                @endif
            </div>
            <x-field name="location" label="Alamat atau patokan" wire:model="location"
                hint="Contoh: Jalan Melati No. 7, dekat pos ronda." maxlength="255" x-bind:required="$wire.locationMode === 'manual'" />
            <p class="field-hint optional-location-note" x-show="$wire.locationMode === 'device'" x-cloak>Opsional saat memakai titik perangkat. Tambahkan patokan agar petugas lebih mudah menemukan lokasi.</p>
        </div>
        <div class="message message--notice" role="status" data-network-message hidden></div>
        <div class="form-actions complaint-submit">
            <button type="submit" class="button button--primary" @disabled($districts->isEmpty())
                x-bind:disabled="@js($districts->isEmpty()) || locating">
                <span wire:loading.remove wire:target="save">Kirim Pengaduan</span>
                <span wire:loading wire:target="save">Mengirim…</span>
            </button>
        </div>
    </form>
</div>
