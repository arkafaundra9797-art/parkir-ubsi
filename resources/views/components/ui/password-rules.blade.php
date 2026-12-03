@props(['model' => 'pw'])
<ul class="grid grid-cols-2 gap-x-3 gap-y-1 text-[12px]">
    <li :class="{{ $model }}.length >= 8 ? 'text-ok' : 'text-white/60'">• Minimal 8 karakter</li>
    <li :class="/\p{Lu}/u.test({{ $model }}) && /\p{Ll}/u.test({{ $model }}) ? 'text-ok' : 'text-white/60'">• Huruf besar &amp; kecil</li>
    <li :class="/\d/.test({{ $model }}) ? 'text-ok' : 'text-white/60'">• Angka</li>
    <li :class="/[^\p{L}\d]/u.test({{ $model }}) ? 'text-ok' : 'text-white/60'">• Simbol</li>
</ul>