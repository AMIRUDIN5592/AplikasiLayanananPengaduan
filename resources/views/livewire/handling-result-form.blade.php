<div>
    <form wire:submit="save" data-live-form class="form-flow" novalidate>
        @error('workflow')
            <div class="message message--notice" role="alert">
                {{ $message }} <a href="{{ route('officer.tasks.show', $reference) }}">Buka versi terbaru</a>
            </div>
        @enderror
        <x-field type="textarea" name="actionTaken" label="Tindakan" wire:model="actionTaken" maxlength="2000" :readonly="!$editable" required />
        <x-field type="textarea" name="result" label="Hasil Penanganan" wire:model="result" maxlength="2000" :readonly="!$editable" required />
        <div class="message message--notice" role="status" data-network-message hidden></div>
        @if ($editable)
            <div class="form-actions">
                <button type="submit" class="button button--primary">
                    <span wire:loading.remove wire:target="save">{{ $version ? 'Simpan Perubahan' : 'Simpan Hasil' }}</span>
                    <span wire:loading wire:target="save">Menyimpan…</span>
                </button>
            </div>
        @endif
    </form>
</div>
