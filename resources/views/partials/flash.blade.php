@if (session('status'))
    <div class="alert alert--success" role="status">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="alert alert--danger" role="alert">{{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert--danger" role="alert">
        Periksa kembali isian Anda:
        <ul>
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
