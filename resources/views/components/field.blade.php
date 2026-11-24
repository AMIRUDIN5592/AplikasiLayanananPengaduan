@props(['name', 'label', 'type' => 'text', 'hint' => null])
<div class="field">
    <label for="{{ $name }}">{{ $label }}</label>
    @if ($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" {{ $attributes->class(['control'])->merge(['rows' => 4]) }} @if ($errors->has($name)) aria-invalid="true" @endif @if ($hint || $errors->has($name)) aria-describedby="{{ implode(' ', array_filter([$hint ? $name.'-hint' : null, $errors->has($name) ? $name.'-error' : null])) }}" @endif>{{ $slot }}</textarea>
    @elseif ($type === 'select')
        <select id="{{ $name }}" name="{{ $name }}" {{ $attributes->class(['control']) }} @if ($errors->has($name)) aria-invalid="true" @endif @if ($hint || $errors->has($name)) aria-describedby="{{ implode(' ', array_filter([$hint ? $name.'-hint' : null, $errors->has($name) ? $name.'-error' : null])) }}" @endif>{{ $slot }}</select>
    @else
        <div @class(['input-wrap', 'input-wrap--password' => $type === 'password'])>
            <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" {{ $attributes->class(['control']) }} @if ($errors->has($name)) aria-invalid="true" @endif @if ($hint || $errors->has($name)) aria-describedby="{{ implode(' ', array_filter([$hint ? $name.'-hint' : null, $errors->has($name) ? $name.'-error' : null])) }}" @endif>
            @if ($type === 'password')
                <button type="button" class="password-toggle" data-password-toggle="{{ $name }}" aria-controls="{{ $name }}" aria-label="Tampilkan password">Lihat</button>
            @endif
        </div>
    @endif
    @if ($hint)<small id="{{ $name }}-hint" class="field-hint">{{ $hint }}</small>@endif
    @error($name)<small id="{{ $name }}-error" class="field-error" role="alert">{{ $message }}</small>@enderror
</div>
