@props(['cancel'])
<div class="admin-tools">
    <a href="{{ $cancel }}">Cancel</a>
    <button class="primary" form="management-form" type="submit">{{ $slot }}</button>
</div>
