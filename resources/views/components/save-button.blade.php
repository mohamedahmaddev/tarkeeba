@props(['type', 'id'])
@auth
    @php
        $morph = $type === 'formula' ? \App\Models\Formula::class : \App\Models\Question::class;
        $saved = \App\Models\Save::query()
            ->where('user_id', auth()->id())
            ->where('saveable_type', $morph)
            ->where('saveable_id', $id)
            ->exists();
    @endphp
    <form method="post" action="{{ route('saves.toggle', ['type' => $type, 'id' => $id]) }}" class="inline">
        @csrf
        <button class="btn btn-plain btn-sm" type="submit" aria-pressed="{{ $saved ? 'true' : 'false' }}">
            <x-icon :name="$saved ? 'bookmark-filled' : 'bookmark'" :size="15" />
            {{ $saved ? __('site.save.saved_label') : __('site.save.save_label') }}
        </button>
    </form>
@endauth
