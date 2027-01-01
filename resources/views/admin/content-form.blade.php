<x-admin-shell :title="($current ? 'Edit ' : 'Add ').$kind">
    <x-slot:actions>
        <x-admin-form-actions :cancel="route('admin.content',['kind'=>$kind])">{{ $current ? 'Update' : 'Save' }} {{ $kind }}</x-admin-form-actions>
    </x-slot:actions>

    <form id="management-form" class="my-4 grid gap-4 rounded-xl bg-white p-5 sm:grid-cols-2" method="post" enctype="multipart/form-data" action="{{ route('admin.content.save',$current?->id) }}">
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
            @inject('mediaPolicy', 'App\Support\CatalogueMedia')
            <p class="sm:col-span-2">JPEG, PNG or WebP up to {{ $mediaPolicy->mib }} MiB each and 4096 pixels per side. PHP allows {{ ini_get('upload_max_filesize') }} per file and {{ ini_get('post_max_size') ?: 'unlimited' }} per request.</p>
            @foreach(['desktop','mobile'] as $field)
                <label>{{ ucfirst($field) }} image<input type="file" data-file-limit="{{ $mediaPolicy->fileBytes }}" name="{{ $field }}" accept="image/jpeg,image/png,image/webp" @required(!$current)></label>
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
            <option value="1" @selected(old('active',$current?->active))>Publish within schedule</option>
        </select></label>

    </form>
</x-admin-shell>
