@if($errors->any())
    <div class="notice notice-error" role="alert" id="ringkasan-error" tabindex="-1">
        <strong>Ada {{ $errors->count() }} kesalahan pada formulir:</strong>
        <ul>
            @foreach($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif