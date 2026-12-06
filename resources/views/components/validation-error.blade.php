@props(['name', 'id' => null])

@error($name)
    <div id="{{ $id ?? $name.'-error' }}"
         class="invalid-feedback d-block">
        {{ $message }}
    </div>
@enderror
