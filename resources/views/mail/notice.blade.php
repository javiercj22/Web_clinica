<x-mail::message>
# {{ $heading }}

@foreach($lines as $line)
{{ $line }}

@endforeach
@if($details)
<x-mail::table>
| | |
|:--|:--|
@foreach($details as $k => $v)
| **{{ $k }}** | {{ $v }} |
@endforeach
</x-mail::table>
@endif

@if($actionUrl)
<x-mail::button :url="$actionUrl" color="primary">
{{ $actionText }}
</x-mail::button>
@endif

@if($footnote)
<small>{{ $footnote }}</small>

@endif
{{ config('clinic.name') }}<br>
<small>{{ config('clinic.tagline') }}</small>
</x-mail::message>
