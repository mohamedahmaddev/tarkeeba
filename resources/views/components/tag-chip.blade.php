@props(['tag'])
<a class="tag-chip" href="{{ $tag->url() }}">
    <span dir="auto">{{ $tag->name() }}</span>
</a>
