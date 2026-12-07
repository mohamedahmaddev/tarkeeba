@props(['tag'])
<a class="tag-chip" href="{{ $tag->url() }}">
    <x-icon name="tag" :size="13" />
    <span dir="auto">{{ $tag->name() }}</span>
</a>
