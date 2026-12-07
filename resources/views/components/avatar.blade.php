@props(['user', 'large' => false])
<span class="avatar {{ $large ? 'avatar-lg' : '' }}" title="{{ $user->name }}">{{ $user->initials() }}</span>
