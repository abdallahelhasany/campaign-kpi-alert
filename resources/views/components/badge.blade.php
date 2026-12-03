@props(['tone' => ''])
<span {{ $attributes->class(['badge', $tone]) }}>{{ $slot }}</span>
