@props(['value' => 0, 'count' => null])

@php
    $value = max(0, min(5, (float) $value));
    $score = round($value * 2) / 2;
    $number = rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',');
    $noReviews = $count !== null && (int) $count === 0;
    $visibleText = $number . ($count !== null ? ' (' . $count . ' ulasan)' : '');
    $srText = 'Rating ' . $number . ' dari 5 bintang' . ($count !== null ? ', ' . $count . ' ulasan' : '');
@endphp

<span {{ $attributes->class(['star-rating']) }}>
    @if ($noReviews)
        <span class="star-rating-text">Belum ada ulasan</span>
    @else
        <span class="star-rating-icons" aria-hidden="true">
            @for ($i = 1; $i <= 5; $i++)
                @if ($score >= $i)
                    <span class="star star-full">★</span>
                @elseif ($score >= $i - 0.5)
                    <span class="star star-half">☆</span>
                @else
                    <span class="star star-empty">☆</span>
                @endif
            @endfor
        </span>
        <span class="star-rating-text" aria-hidden="true">{{ $visibleText }}</span>
        <span class="sr-only">{{ $srText }}</span>
    @endif
</span>
