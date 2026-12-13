@if($errors->any())
    <div class="alert alert-danger" role="alert" id="ringkasan-error" tabindex="-1">
        <div>
            <strong>Ada {{ $errors->count() }} kesalahan pada formulir:</strong>
            <ul class="admin-error-list">
                @foreach($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    <script>document.getElementById('ringkasan-error').focus();</script>
@endif