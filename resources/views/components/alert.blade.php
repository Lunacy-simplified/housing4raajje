{{--
    A banner. tone: info | success | warning | danger.
        <x-alert tone="warning">This lease ends in 20 days.</x-alert>
--}}
@props(['tone' => 'info'])
<div {{ $attributes->class(['alert', 'alert-'.$tone])->merge(['role' => $tone === 'danger' ? 'alert' : 'status']) }}>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        @switch($tone)
            @case('success')<circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.5 2.5L16 9.5"/>@break
            @case('warning')<path d="M12 4l9 16H3z"/><path d="M12 10v4M12 17.5v.01"/>@break
            @case('danger')<circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.5M12 16.5v.01"/>@break
            @default<circle cx="12" cy="12" r="9"/><path d="M12 11v5.5M12 7.5v.01"/>
        @endswitch
    </svg>
    <div>{{ $slot }}</div>
</div>
