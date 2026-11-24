@props([
    'id',
    'name' => null,
    'options' => [],
    'value' => '',
    'placeholder' => 'Pilih opsi',
    'searchPlaceholder' => 'Cari…',
    'emptyText' => 'Data tidak ditemukan',
    'allowClear' => true,
    'invalid' => false,
    'syncExpr' => null,
])
<div
    class="select2"
    x-data="select2({
        options: @js($options),
        value: @js((string) $value),
        placeholder: @js($placeholder),
        searchPlaceholder: @js($searchPlaceholder),
        emptyText: @js($emptyText),
        allowClear: @js((bool) $allowClear),
    })"
    @if ($syncExpr)
        x-effect="value = String({{ $syncExpr }} ?? '')"
    @endif
    @click.outside="close()"
    @keydown.escape.window="if (open) close()"
    {{ $attributes }}
>
    @if ($name)
        <input type="hidden" name="{{ $name }}" :value="value">
    @endif
    <button
        type="button"
        id="{{ $id }}"
        class="control select2-trigger"
        :class="{ 'is-open': open, 'is-placeholder': !selectedOption }"
        @click="toggle()"
        :aria-expanded="open ? 'true' : 'false'"
        aria-haspopup="listbox"
        @if ($invalid) aria-invalid="true" @endif
    >
        <span class="select2-label" x-text="displayLabel"></span>
        <span class="select2-controls">
            <span
                role="button"
                tabindex="0"
                class="select2-clear"
                x-show="allowClear && value !== ''"
                x-cloak
                @click.stop="clear()"
                @keydown.enter.prevent.stop="clear()"
                aria-label="Hapus pilihan"
            >&times;</span>
            <span class="select2-caret" aria-hidden="true">▾</span>
        </span>
    </button>

    <div class="select2-dropdown" x-show="open" x-cloak role="listbox">
        <div class="select2-search-wrap">
            <input
                type="search"
                class="select2-search"
                x-ref="searchInput"
                x-model="query"
                :placeholder="searchPlaceholder"
                @input="highlighted = 0"
                @keydown.arrow-down.prevent="moveHighlight(1)"
                @keydown.arrow-up.prevent="moveHighlight(-1)"
                @keydown.enter.prevent="selectHighlighted()"
                autocomplete="off"
            >
        </div>
        <ul class="select2-options">
            <template x-if="filteredOptions.length === 0">
                <li class="select2-empty" x-text="emptyText"></li>
            </template>
            <template x-for="(opt, idx) in filteredOptions" :key="opt.value">
                <li
                    class="select2-option"
                    :class="{ 'is-selected': String(opt.value) === String(value), 'is-highlighted': idx === highlighted }"
                    role="option"
                    :aria-selected="String(opt.value) === String(value) ? 'true' : 'false'"
                    @mouseenter="highlighted = idx"
                    @click="select(opt)"
                >
                    <div class="select2-option-text">
                        <span x-text="opt.label"></span>
                        <small x-show="opt.sub" x-text="opt.sub"></small>
                    </div>
                    <span class="select2-check" x-show="String(opt.value) === String(value)" aria-hidden="true">✓</span>
                </li>
            </template>
        </ul>
    </div>
</div>
