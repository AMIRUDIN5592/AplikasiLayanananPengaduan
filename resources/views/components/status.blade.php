@props(['status'])
<span class="status status--{{ $status->value }}"><span aria-hidden="true"></span>{{ $status->label() }}</span>
