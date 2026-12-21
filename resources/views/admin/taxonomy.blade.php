<x-admin-shell :title="ucfirst($section)">
    <form class="mb-6 flex flex-wrap items-end gap-4">
        <label>Name<input name="search" value="{{ request('search') }}"></label>
        <label>{{ $section === 'attributes' ? 'Filterable' : 'Active' }}
            <select name="state" class="block rounded-lg border p-3">
                <option value="">All</option>
                <option value="yes" @selected(request('state')==='yes')>Yes</option>
                <option value="no" @selected(request('state')==='no')>No</option>
            </select>
        </label>
        @if($section === 'attributes')
            <label>Exact group<input name="group" maxlength="100" value="{{ request('group') }}"></label>
            <label>Value type filter<input name="type" maxlength="40" value="{{ request('type') }}"></label>
        @endif
        <label>Sort by
            <select name="sort" class="block rounded-lg border p-3">
                @foreach(['name'=>'Name A to Z','reverse'=>'Name Z to A','newest'=>'Newest first','oldest'=>'Oldest first'] as $key=>$label)
                    <option value="{{ $key }}" @selected(request('sort')===$key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button>Search</button>
        <a href="{{ route('admin.taxonomy', $section) }}">Reset filters</a>
    </form>
    @foreach([null, ...$records->items()] as $record)
        @continue(!$record && !$canCreate)
        <details class="mb-4 rounded-xl bg-white p-5">
            <summary class="cursor-pointer break-words font-semibold">
                @if($record)
                    @if($section==='attributes' && $record->group_name) [{{ $record->group_name }}] @endif
                    #{{ $record->id }} · {{ $record->name }}
                    @if($section==='categories' && $record->parent) · Parent {{ $record->parent->name }} @endif
                    · {{ $section === 'attributes' ? $record->data_type : ($record->is_active ? 'Active' : 'Inactive') }}
                @else
                    Create {{ str($section)->singular() }}
                @endif
            </summary>
            @if(!$record || $canUpdate)
                <form method="post" enctype="multipart/form-data" class="mt-4 grid max-w-lg gap-4" action="{{ route('admin.taxonomy.save',['section'=>$section,'record'=>$record?->id]) }}">
                    @csrf
                    <label>Name<input name="name" maxlength="150" required value="{{ $record?->name }}"></label>
                    <label>Slug<input name="slug" required value="{{ $record?->slug }}"></label>
                    @if($section === 'categories')
                        <label>Parent category ID (leave blank for root)<input type="number" name="parent_id" min="1" value="{{ $record?->parent_id }}"></label>
                        <label>Sort order<input type="number" name="sort_order" min="0" value="{{ $record?->sort_order ?? 0 }}"></label>
                    @endif
                    @if($section === 'attributes')
                        <label>Attribute group<input name="group_name" maxlength="100" value="{{ $record?->group_name }}"></label>
                        <label>Allowed choices for select or multiselect · one per line
                            <textarea class="block w-full rounded-lg border p-3" name="choices">{{ implode("\n",$record?->allowed_values ?? []) }}</textarea>
                        </label>
                        <label>Value type<select class="block w-full rounded-lg border p-3" name="data_type">
                            @foreach(['text','number','boolean','select','multiselect'] as $type)
                                <option @selected($record?->data_type===$type)>{{ $type }}</option>
                            @endforeach
                        </select></label>
                        <label>Filterable<select class="block w-full rounded-lg border p-3" name="is_filterable">
                            <option value="0">No</option><option value="1" @selected($record?->is_filterable)>Yes</option>
                        </select></label>
                    @else
                        <label>Description<textarea class="block w-full rounded-lg border p-3" name="description">{{ $record?->description }}</textarea></label>
                        <label>Search title<input name="meta_title" maxlength="160" value="{{ $record?->meta_title }}"></label>
                        <label>Search description<input name="meta_description" maxlength="320" value="{{ $record?->meta_description }}"></label>
                        @if($record?->image_path)
                            <img class="size-20 object-contain" src="{{ Storage::disk('public')->url($record->image_path) }}" alt="{{ $record->name }}">
                        @endif
                        <label>Image · JPEG, PNG or WebP up to 2 MB<input type="file" accept="image/jpeg,image/png,image/webp" name="image"></label>
                        <label>Status<select class="block w-full rounded-lg border p-3" name="is_active">
                            <option value="1">Active</option><option value="0" @selected($record && !$record->is_active)>Inactive</option>
                        </select></label>
                    @endif
                    <button>Save {{ str($section)->singular() }}</button>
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
            @endif
        </details>
    @endforeach
    @if($records->isEmpty())<p>No matching {{ $section }}.</p>@endif
    {{ $records->links() }}
</x-admin-shell>
