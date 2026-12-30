@props(['headings', 'label'])
<div class="admin-records overflow-x-auto" role="region" aria-label="{{ $label }}" tabindex="0">
    <table class="w-full text-left" aria-label="{{ $label }}">
        <thead><tr>
            @foreach($headings as $heading)
                <th scope="col">{{ $heading }}</th>
            @endforeach
        </tr></thead>
        <tbody>{{ $slot }}</tbody>
    </table>
</div>
