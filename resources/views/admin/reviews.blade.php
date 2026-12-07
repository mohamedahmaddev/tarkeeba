@extends('layouts.admin')

@section('title', __('site.admin.reviews'))

@section('admin')
<div class="row">
    @foreach (['published', 'hidden'] as $tab)
        <a class="chip {{ $status === $tab ? 'chip-gold' : '' }}" href="{{ route('admin.reviews.index', ['status' => $tab]) }}">{{ __('site.review.one') }} · {{ $tab }}</a>
    @endforeach
</div>

<div class="table-wrap mt-2">
    <table class="table">
        <thead>
            <tr>
                <th>{{ __('site.review.one') }}</th>
                <th>{{ __('site.person.one') ?? '' }}</th>
                <th>{{ __('site.review.rating') }}</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($reviews as $review)
                <tr>
                    <td class="small">
                        <div>{{ \Illuminate\Support\Str::limit($review->body, 120) }}</div>
                        <a class="tiny muted" href="{{ $review->targetUrl() }}">{{ $review->targetLabel() }}</a>
                    </td>
                    <td class="small">{{ $review->user?->name }}</td>
                    <td><x-stars :value="$review->rating" /></td>
                    <td>
                        <div class="row" style="gap:.3rem">
                            <form method="post" action="{{ route('admin.reviews.status', $review) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $review->status === 'published' ? 'hidden' : 'published' }}">
                                <button class="btn btn-plain btn-sm" type="submit">{{ $review->status === 'published' ? __('site.admin.hide') : __('site.admin.publish') }}</button>
                            </form>
                            <form method="post" action="{{ route('admin.reviews.destroy', $review) }}">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm" type="submit">{{ __('site.actions.delete') }}</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="small muted">{{ __('site.review.empty') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<x-pagination :paginator="$reviews" />
@endsection
