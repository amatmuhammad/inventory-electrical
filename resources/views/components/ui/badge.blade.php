@props(['tone' => 'primary'])

<span {{ $attributes->merge(['class' => 'badge bg-'.$tone]) }}>{{ $slot }}</span>
