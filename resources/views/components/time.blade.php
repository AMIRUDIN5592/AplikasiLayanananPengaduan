@props(['value', 'withTime' => false])
<time datetime="{{ $value->toIso8601String() }}">{{ $value->copy()->setTimezone(config('app.service_timezone'))->locale('id')->translatedFormat($withTime ? 'j M Y, H:i' : 'j M Y') }}</time>
