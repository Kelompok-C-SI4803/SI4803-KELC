@extends('layouts.app')

@section('title', 'Ulasan Pesanan '.$order->order_number)

@section('content')
    <h1>Ulasan pesanan {{ $order->order_number }}</h1>

    @if ($order->review)
        <p><strong>Rating Anda:</strong> {{ $order->review->rating }} dari 5</p>
        <p><strong>Komentar:</strong> {{ $order->review->comment ?: 'Tanpa komentar.' }}</p>
    @else
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('reviews.store', $order) }}">
            @csrf

            <fieldset class="form-group">
                <legend class="form-label">Rating (wajib)</legend>
                @for ($i = 1; $i <= 5; $i++)
                    <label style="display: block; padding: 0.35rem 0;">
                        <input type="radio" name="rating" value="{{ $i }}" required @checked(old('rating') == $i)>
                        {{ $i }} dari 5
                    </label>
                @endfor
            </fieldset>

            <div class="form-group">
                <label class="form-label" for="comment">Komentar (opsional, maksimal 1000 karakter)</label>
                <textarea class="form-control" id="comment" name="comment" rows="4" maxlength="1000">{{ old('comment') }}</textarea>
            </div>

            <button type="submit" class="btn btn-primary">Kirim ulasan</button>
        </form>
    @endif

    <p style="margin-top: 1.25rem;"><a href="{{ route('orders.mine') }}">Kembali ke pesanan saya</a></p>
@endsection
