<x-admin-shell title="Storefront content">
    <nav class="mb-4 flex flex-wrap gap-4" aria-label="Content types">
        @foreach(['page'=>'Pages','faq'=>'Questions','banner'=>'Banners'] as $key=>$label)
            <a class="underline" href="{{ route('admin.content',['kind'=>$key]) }}">{{ $label }}</a>
        @endforeach
    </nav>
    <h2 class="font-semibold">{{ $current ? 'Edit' : 'New' }} {{ $kind }}</h2>
    <form class="my-4 grid gap-4 rounded-xl bg-white p-5 sm:grid-cols-2" method="post" enctype="multipart/form-data" action="{{ route('admin.content.save',$current?->id) }}">
        @csrf
        <input type="hidden" name="kind" value="{{ $kind }}">
        <input type="hidden" name="version" value="{{ $current?->version ?? 0 }}">
        @if($kind==='page' && !$current)
            <label>Page<select name="slug" required>
                <option value="">Choose</option>
                @foreach($pages as $slug=>$label)<option value="{{ $slug }}" @selected(old('slug')===$slug)>{{ $label }}</option>@endforeach
            </select></label>
        @else
            <label>Slug<input name="slug" required pattern="[a-z0-9]+(-[a-z0-9]+)*" maxlength="100" @readonly($current) value="{{ $current?->slug ?? old('slug') }}"></label>
        @endif
        <label>{{ $kind==='faq'?'Question':'Title' }}<input name="title" required maxlength="160" value="{{ old('title',$current?->title) }}"></label>
        <label class="sm:col-span-2">Plain text<textarea name="body" required maxlength="12000" rows="6">{{ old('body',$current?->body) }}</textarea></label>
        @if($kind==='banner')
            @foreach(['desktop','mobile'] as $field)
                <label>{{ ucfirst($field) }} image<input type="file" name="{{ $field }}" accept="image/jpeg,image/png,image/webp" @required(!$current)></label>
            @endforeach
            <label>Local destination such as /products<input name="destination" required maxlength="255" value="{{ old('destination',$current?->destination) }}"></label>
        @elseif($kind==='page')
            <label>Search title<input name="meta_title" maxlength="160" value="{{ old('meta_title',$current?->meta_title) }}"></label>
            <label>Search description<input name="meta_description" maxlength="320" value="{{ old('meta_description',$current?->meta_description) }}"></label>
        @endif
        <label>Position<input name="position" required type="number" min="0" max="100000" value="{{ old('position',$current?->position) }}"></label>
        @foreach(['starts_at','ends_at'] as $field)
            <label>{{ str($field)->headline() }} ({{ config('app.timezone') }})<input name="{{ $field }}" type="datetime-local" value="{{ old($field,($current?->$field) ? Illuminate\Support\Carbon::parse($current->$field)->format('Y-m-d\TH:i') : '') }}"></label>
        @endforeach
        <label>Publication<select name="active">
            <option value="0">Draft or disabled</option>
            <option value="1" @selected($current?->active)>Publish within schedule</option>
        </select></label>
        <button>Save {{ $kind }}</button>
    </form>
    @forelse($records as $record)
        <p class="my-3 [overflow-wrap:anywhere]">{{ $record->position }} · {{ $record->active?'Enabled':'Draft or disabled' }} ·
            <a class="underline" href="{{ route('admin.content',['edit'=>$record->id]) }}">Edit {{ $record->title }}</a>
        </p>
    @empty
        <p>No content saved.</p>
    @endforelse
    {{ $records->links() }}
</x-admin-shell>