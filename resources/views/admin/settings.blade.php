@extends('layouts.admin')

@section('title', 'إعدادات الموقع')

@section('admin')
@if (session('status'))
    <div class="flash">{{ session('status') }}</div>
@endif

<p class="muted" style="margin-block-start:0">
    كل حاجة الزائر بيشوفها في الصفحات بتتحكم من هنا. اللي بتقفله بيختفي من الموقع على طول بعد الحفظ،
    من غير ما ننشر نسخة جديدة، واللي بتفتحه بيظهر على طول.
</p>

<form method="POST" action="{{ route('admin.settings.update') }}">
    @csrf
    @method('PATCH')

    @foreach ($groups as $title => $switches)
        <div class="card" style="padding:1rem;margin-block-end:1rem">
            <h2 style="margin-block-start:0">{{ $title }}</h2>

            @foreach ($switches as $switch)
                <label class="row" style="gap:.6rem;margin-block-end:.7rem;align-items:flex-start">
                    <input type="checkbox" name="{{ $switch['key'] }}" value="1" @checked($switch['on'])>
                    <span>
                        {{ $switch['label'] }}
                        <span class="small muted" style="display:block">الحالة الافتراضية: {{ $switch['default'] ? 'ظاهر' : 'مخفي' }}</span>
                    </span>
                </label>
            @endforeach
        </div>
    @endforeach

    <button class="btn" type="submit">احفظ التغييرات</button>
</form>
@endsection
