@props(['title' => null, 'url' => null])
@php
    $shareUrl = $url ?? url()->current();
    $shareTitle = $title ?? trim($__env->yieldContent('title'));
@endphp
<div class="row" style="gap:.4rem">
    <button class="btn btn-plain btn-sm" type="button"
            data-share
            data-url="{{ $shareUrl }}"
            data-title="{{ $shareTitle }}">
        {{ __('site.actions.share') }}
    </button>
    <a class="btn btn-plain btn-sm" target="_blank" rel="noopener nofollow"
       href="https://wa.me/?text={{ rawurlencode(($shareTitle ? $shareTitle.' — ' : '').$shareUrl) }}">WhatsApp</a>
    <a class="btn btn-plain btn-sm" target="_blank" rel="noopener nofollow"
       href="https://twitter.com/intent/tweet?text={{ rawurlencode($shareTitle) }}&url={{ rawurlencode($shareUrl) }}">X</a>
</div>
