{!! $title !!}

@foreach ($lines as $l)
{!! $l !!}

@endforeach
@if ($link)
{!! $button !!}: {!! $link !!}

@endif
{!! $foot !!}
