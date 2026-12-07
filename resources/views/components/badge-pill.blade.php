@props(['badge'])
<span class="badge-pill badge-{{ $badge->tier }}" title="{{ $badge->description() }}">
    <x-icon :name="$badge->icon ?: 'award'" :size="13" />
    <span>{{ $badge->name() }}</span>
</span>
