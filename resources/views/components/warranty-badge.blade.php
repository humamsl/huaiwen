@props(['status', 'size' => 'md'])
<span {{ $attributes->merge(['class' => 'badge '.$status->badgeClasses().($size === 'lg' ? ' px-3.5 py-1.5 text-sm' : '')]) }}>
    <span class="size-1.5 rounded-full {{ $status->dotClasses() }}"></span>
    {{ strtoupper($status->label()) }}
</span>
