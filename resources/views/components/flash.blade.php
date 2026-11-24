@if (session('success'))
    <div class="message message--success" role="status"><x-icon name="check" />{{ session('success') }}</div>
@endif
@if (session('notice'))
    <div class="message message--notice" role="alert">{{ session('notice') }}</div>
@endif
