<x-admin-shell :title="($record ? 'Edit ' : 'Add ').str($section)->singular()->ucfirst()">
    <x-slot:actions>
        <x-admin-form-actions :cancel="route('admin.taxonomy',$section)">{{ $record ? 'Update' : 'Save' }} {{ str($section)->singular() }}</x-admin-form-actions>
    </x-slot:actions>
    <a class="underline" href="{{ route('admin.taxonomy',$section) }}">Back to {{ $section }}</a>
    <form id="management-form" method="post" enctype="multipart/form-data" class="mt-4 grid max-w-lg gap-4" action="{{ route('admin.taxonomy.save',['section'=>$section,'record'=>$record?->id]) }}">
        @csrf
        <label>Name<input name="name" maxlength="150" required value="{{ old('name', $record?->name) }}"></label>
        <label>Slug<input name="slug" required value="{{ old('slug', $record?->slug) }}"></label>
        @if($section === 'categories')
            <label>Parent category
                <select class="block w-full rounded-lg border p-3" name="parent_id">
                    <option value="">Root category</option>
                    @foreach($parents as $parent)
                        <option value="{{ $parent->id }}" @selected(old('parent_id', $record?->parent_id) == $parent->id)>{{ $parent->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Sort order<input type="number" name="sort_order" min="0" value="{{ old('sort_order', $record?->sort_order ?? 0) }}"></label>
        @endif
        @if($section === 'attributes')
            <label>Attribute group<input name="group_name" maxlength="100" value="{{ old('group_name', $record?->group_name) }}"></label>
            <label>Allowed choices for select or multiselect · one per line
                <textarea class="block w-full rounded-lg border p-3" name="choices">{{ old('choices', implode("\n",$record?->allowed_values ?? [])) }}</textarea>
            </label>
            <label>Value type<select class="block w-full rounded-lg border p-3" name="data_type">
                @foreach(['text','number','boolean','select','multiselect'] as $type)
                    <option @selected(old('data_type', $record?->data_type)===$type)>{{ $type }}</option>
                @endforeach
            </select></label>
            <label>Filterable<select class="block w-full rounded-lg border p-3" name="is_filterable">
                <option value="0">No</option><option value="1" @selected(old('is_filterable', $record?->is_filterable))>Yes</option>
            </select></label>
        @else
            <label>Description<textarea class="block w-full rounded-lg border p-3" name="description">{{ old('description', $record?->description) }}</textarea></label>
            <label>Search title<input name="meta_title" maxlength="160" value="{{ old('meta_title', $record?->meta_title) }}"></label>
            <label>Search description<input name="meta_description" maxlength="320" value="{{ old('meta_description', $record?->meta_description) }}"></label>
            @if($record?->image_path && Storage::disk('public')->exists($record->image_path))
                <label><input type="checkbox" name="remove_image" value="1"> Remove image</label>
                <img class="size-20 object-contain" src="{{ '/storage/'.$record->image_path }}" alt="{{ $record->name }}">
            @endif
            @inject('mediaPolicy', 'App\Support\CatalogueMedia')
            <label>Image · JPEG, PNG or WebP up to {{ $mediaPolicy->mib }} MiB, 4096 pixels per side. Server maximum {{ ini_get('upload_max_filesize') }}<input data-catalogue-image data-file-limit="{{ $mediaPolicy->fileBytes }}"  type="file" accept="image/jpeg,image/png,image/webp" name="image"></label>
            <label>Status<select class="block w-full rounded-lg border p-3" name="is_active">
                <option value="1">Active</option><option value="0" @selected(!old('is_active', $record?->is_active ?? true))>Inactive</option>
            </select></label>
        @endif


    </form>
    @if($section === 'categories' && $record)
        @if(!$record->parent_id && $record->is_active)
            <h2 class="mt-5 font-semibold">Homepage collections</h2>
            <p>The first four active root categories supply homepage collections. Scheduling controls priority.</p>
            <x-admin-placement :record="$record" :action="route('admin.category.feature',$record)" />
        @endif
        <h2 class="mt-5 font-semibold">Attribute mappings</h2>
        @foreach($record->attributes as $attribute)
            <p>#{{ $attribute->id }} · {{ $attribute->name }} · {{ $attribute->pivot->is_required ? 'Required' : 'Optional' }} · {{ $attribute->pivot->is_filterable ? 'Filterable' : 'Hidden from filters' }} · Position {{ $attribute->pivot->sort_order }}</p>
        @endforeach
        <form method="post" action="{{ route('admin.taxonomy.map',$record) }}" class="mt-4 grid max-w-lg gap-3">
            @csrf
            <label>Attribute ID<input type="number" min="1" required name="attribute_id"></label>
            <label>Sort order<input type="number" min="0" required name="sort_order" value="0"></label>
            @foreach(['is_required'=>'Required','is_filterable'=>'Filterable'] as $key=>$label)
                <label>{{ $label }}<select class="block w-full rounded-lg border p-3" name="{{ $key }}"><option value="0">No</option><option value="1">Yes</option></select></label>
            @endforeach
            <button>Add or update mapping</button>
        </form>
    @endif
</x-admin-shell>
