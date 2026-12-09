<div {{ $attributes->merge(['class' => 'notice notice-danger solvent-warning']) }} role="note">
    <x-icon name="alert" :size="15" />
    <span>{{ __('qa.safety.form_warning') }}</span>
</div>
