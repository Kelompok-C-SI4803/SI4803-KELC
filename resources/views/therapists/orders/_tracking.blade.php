{{-- PBI 25: pesan ojek online dan bagikan posisi --}}
<section aria-labelledby="lacak-{{ $order->id }}">
    <h4 id="lacak-{{ $order->id }}" class="section-title">Pesan ojek online</h4>
    <div class="card-actions">
        <a href="https://www.gojek.com/" target="_blank" rel="noopener noreferrer" class="btn btn-secondary">Buka Gojek</a>
        <a href="https://www.grab.com/id/" target="_blank" rel="noopener noreferrer" class="btn btn-secondary">Buka Grab</a>
    </div>

    <form method="POST" action="{{ route('therapist.orders.tracking', $order) }}">
        @csrf
        @method('PATCH')
        <div class="form-group">
            <label for="lacak-url-{{ $order->id }}" class="form-label">Link bagikan perjalanan</label>
            <input id="lacak-url-{{ $order->id }}" type="url" name="driver_tracking_url" class="form-control"
                   value="{{ old('driver_tracking_url', $order->driver_tracking_url) }}"
                   required maxlength="500" placeholder="https://..." aria-describedby="lacak-hint-{{ $order->id }}">
            <p id="lacak-hint-{{ $order->id }}" class="form-hint">Tempel link "bagikan perjalanan" dari aplikasi ojek. Harus diawali https://.</p>
        </div>
        <button type="submit" class="btn btn-primary" aria-label="Simpan link perjalanan pesanan {{ $order->order_number }}">Simpan link</button>
    </form>
</section>