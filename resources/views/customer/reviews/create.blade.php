@extends('layouts.app')

@section('title', 'Ulasan Pesanan '.$order->order_number)

@section('content')
    <div class="page-narrow">
        <div class="page-head">
            <h1>Ulasan pesanan {{ $order->order_number }}</h1>
        </div>

        <div class="card">
            @if ($order->review)
                <p><strong>Rating Anda:</strong> <x-star-rating :value="$order->review->rating" /></p>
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

                   <fieldset class="form-fieldset">
                        <legend>Rating (wajib)</legend>
                        <div class="star-input">
                            @for ($i = 1; $i <= 5; $i++)
                                <label>
                                    <input type="radio" name="rating" value="{{ $i }}" required @checked(old('rating') == $i)>
                                    <span aria-hidden="true">★</span>
                                    <span class="sr-only">{{ $i }} dari 5 bintang</span>
                                </label>
                            @endfor
                        </div>
                    </fieldset>

                    <div class="form-group">
                        <label class="form-label" for="comment">Komentar (opsional, maksimal 1000 karakter)</label>
                        <textarea class="form-control" id="comment" name="comment" rows="4" maxlength="1000">{{ old('comment') }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">Kirim ulasan</button>
                </form>
            @endif
        </div>

        <div class="card-actions">
            <a href="{{ route('orders.mine') }}">Kembali ke pesanan saya</a>
        </div>
    </div>
@endsection
