@props(['name', 'label', 'type' => 'text', 'value' => null])

<div>
    <label for="{{ $name }}" class="label">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" {{ $attributes->class(['input', 'border-negative' => $errors->has($name)]) }}
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif>
    @error($name)<p class="mt-1 text-sm text-negative">{{ $message }}</p>@enderror
</div>
