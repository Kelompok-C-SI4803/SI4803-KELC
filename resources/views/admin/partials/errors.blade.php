@if($errors->any())
    <div class="alert alert-danger" role="alert" id="ringkasan-error" tabindex="-1">
        <div>
            <strong>Ada {{ $errors->count() }} kesalahan pada formulir:</strong>
            <ul style="margin: 0.4rem 0 0 1.2rem;">
                @foreach($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    <script>document.getElementById('ringkasan-error').focus();</script>
@endif