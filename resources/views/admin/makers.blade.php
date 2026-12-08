@extends('layouts.admin')

@section('title', 'المحلات والتجار')

@section('admin')
<div class="card" style="padding:1rem;margin-block-end:1rem">
    <h2 style="margin:0 0 .6rem;font-size:1rem">إضافة محل</h2>
    <form method="post" action="{{ route('admin.makers.store') }}" style="display:grid;gap:.5rem;grid-template-columns:repeat(auto-fit,minmax(180px,1fr))">
        @csrf
        <input name="name" placeholder="اسم المحل" required maxlength="120">
        <select name="area_slug">
            <option value="">بدون منطقة</option>
            @foreach ($areas as $area)
                <option value="{{ $area['slug'] }}">{{ $area['name'] }}</option>
            @endforeach
        </select>
        <input name="address" placeholder="العنوان" maxlength="160">
        <input name="source_url" placeholder="لينك المصدر (اتركه فاضي لو بترشيحك)" maxlength="300">
        <input name="source_label" placeholder="اسم المصدر" maxlength="120">
        <input name="bio" placeholder="نبذة قصيرة" maxlength="600">
        <label style="display:flex;align-items:center;gap:.4rem;font-size:.85rem">
            <input type="checkbox" name="is_verified" value="1" style="width:auto"> موثّق
        </label>
        <div><button class="btn btn-gold btn-sm" type="submit">أضف</button></div>
    </form>
</div>

<form method="get" action="{{ route('admin.makers.index') }}" style="display:flex;gap:.5rem;margin-block-end:.8rem;flex-wrap:wrap">
    <input type="search" name="q" value="{{ $q }}" placeholder="دور بالاسم أو العنوان" style="max-width:20rem">
    <select name="area">
        <option value="">كل المناطق</option>
        @foreach ($areas as $area)
            <option value="{{ $area['slug'] }}" @selected($activeArea === $area['slug'])>{{ $area['name'] }}</option>
        @endforeach
    </select>
    <button class="btn btn-ghost btn-sm" type="submit">فلتر</button>
</form>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>الاسم</th>
                <th>المنطقة</th>
                <th>العنوان</th>
                <th>المصدر</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($makers as $maker)
                <tr>
                    <td>
                        <form method="post" action="{{ route('admin.makers.update', $maker) }}" style="display:flex;gap:.3rem;align-items:center">
                            @csrf
                            @method('put')
                            <input name="name" value="{{ $maker->name }}" maxlength="120" style="max-width:11rem">
                            <input type="hidden" name="address" value="{{ $maker->address }}">
                            <select name="area_slug" style="max-width:10rem">
                                <option value="">بدون</option>
                                @foreach ($areas as $area)
                                    <option value="{{ $area['slug'] }}" @selected($maker->area_slug === $area['slug'])>{{ $area['name'] }}</option>
                                @endforeach
                            </select>
                            <label style="font-size:.75rem;display:flex;align-items:center;gap:.2rem">
                                <input type="checkbox" name="is_verified" value="1" style="width:auto" @checked($maker->is_verified)> موثّق
                            </label>
                            <button class="btn btn-plain btn-sm" type="submit">حفظ</button>
                        </form>
                    </td>
                    <td>{{ collect($areas)->firstWhere('slug', $maker->area_slug)['name'] ?? '—' }}</td>
                    <td class="muted" style="font-size:.85rem">{{ $maker->address }}</td>
                    <td class="muted" style="font-size:.85rem">
                        @php($src = collect($maker->sources ?? [])->first())
                        {{ $src['url'] ?? 'بترشيح من صاحب الموقع' }}
                    </td>
                    <td style="text-align:end">
                        <form method="post" action="{{ route('admin.makers.destroy', $maker) }}" onsubmit="return confirm('متأكد؟')">
                            @csrf
                            @method('delete')
                            <button class="btn btn-plain btn-sm" type="submit">امسح</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="mt-2">{{ $makers->links('pagination.simple') }}</div>
@endsection
