@if (session('status'))
    <div class="flash" role="status">{{ session('status') }}</div>
@endif
@if (isset($errors) && $errors->any())
    <div class="flash flash-error" role="alert">
        <ul style="margin:0; padding-inline-start:1.1rem">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
