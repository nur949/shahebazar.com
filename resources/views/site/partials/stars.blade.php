@php $r = (float) ($rating ?? 0); @endphp
<span class="stars-row" aria-label="{{ number_format($r, 1) }} out of 5">
    @for ($i = 1; $i <= 5; $i++)
        <i class="{{ $r >= $i ? 'full' : ($r >= $i - 0.5 ? 'half' : '') }}">{!! icon('star') !!}</i>
    @endfor
</span>
