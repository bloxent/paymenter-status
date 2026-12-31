{!! '<'.'?xml version="1.0" encoding="utf-8"?>' !!}
<feed xmlns="http://www.w3.org/2005/Atom">
    <title>{{ config('app.name') }} · {{ __('bxstatus::t.status') }}</title>
    <id>{{ route('bxstatus.page') }}</id>
    <link href="{{ route('bxstatus.page') }}"/>
    <link rel="self" href="{{ route('bxstatus.feed') }}"/>
    <updated>{{ ($rows->max('updated_at') ?? now())->toAtomString() }}</updated>
@foreach ($rows as $one)
    <entry>
        <title>{{ $one->said() }}: {{ __('bxstatus::t.now_'.$one->now()) }}</title>
        <id>{{ route('bxstatus.page') }}#{{ $one->id }}-{{ $one->updated_at->timestamp }}</id>
        <link href="{{ route('bxstatus.page') }}"/>
        <author><name>{{ config('app.name') }}</name></author>
        <updated>{{ $one->updated_at->toAtomString() }}</updated>
        <content type="text">{{ $one->updates->pluck('text')->join("\n\n") }}</content>
    </entry>
@endforeach
</feed>
