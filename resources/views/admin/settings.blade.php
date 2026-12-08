@extends('layouts.admin')

@section('title', 'الإعدادات')

@section('admin')
@if (session('status'))
    <div class="flash">{{ session('status') }}</div>
@endif

<form method="POST" action="{{ route('admin.settings.update') }}" class="card" style="padding:1rem">
    @csrf
    @method('PATCH')

    <p class="muted" style="margin-block-start:0">الحاجات اللي الزائر بيشوفها في الصفحات. القيمة اللي بتتحفظ هنا هي اللي بتتحكم في العرض نفسه، مش مجرد إخفاء.</p>

    @foreach ($switches as $switch)
        <label class="row" style="gap:.5rem;margin-block-end:.6rem">
            <input type="checkbox" name="{{ $switch['key'] }}" value="1" @checked($switch['on'])>
            <span>{{ $switch['label'] }}</span>
        </label>
    @endforeach

    <button class="btn" type="submit">احفظ</button>
</form>
@endsection
