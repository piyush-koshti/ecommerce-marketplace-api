<x-admin-shell :title="$field ? 'Edit '.$field->label : 'Add customer field'">
    <x-slot:actions>
        <x-admin-form-actions :cancel="route('admin.fields.index')">{{ $field ? 'Update field' : 'Create field' }}</x-admin-form-actions>
    </x-slot:actions>

    <form id="management-form" action="{{ route('admin.fields.save',$field?->id) }}" method="post" class="mt-4 grid gap-4 sm:grid-cols-2">
        @csrf
        <input type="hidden" name="revision" value="{{ $field?->revision ?? 0 }}">
        @if(!$field)
            <label>Label<input name="label" value="{{ old('label') }}" required maxlength="100"></label>
            <label for="field-context">Context</label><select id="field-context" name="context" class="block w-full rounded border p-3">
                @foreach(['registration','profile','address'] as $context)
                    <option value="{{ $context }}" @selected(old('context')===$context)>{{ ucfirst($context) }}</option>
                @endforeach
            </select>
            <label for="field-kind">Field type</label><select id="field-kind" name="kind" class="block w-full rounded border p-3">
                @foreach($types as $type)
                    <option value="{{ $type }}" @selected(old('kind')===$type)>{{ ucfirst($type) }}</option>
                @endforeach
            </select>
            <label>Options for select or radio, one per line<textarea class="block w-full rounded border p-3" name="choices" maxlength="4000">{{ old('choices') }}</textarea></label>
        @else
            <p class="break-words">{{ ucfirst($field->kind) }} {{ implode(', ',json_decode($field->choices,true)) }}</p>
        @endif
        <label>Display order<input type="number" min="0" max="65535" name="position" value="{{ old('position', $field?->position ?? 0) }}" required></label>
        @foreach(['required'=>'Required','active'=>'Active'] as $key=>$label)
            <label>{{ $label }}<select class="block w-full rounded border p-3" name="{{ $key }}">
                <option value="0">No</option>
                <option value="1" @selected(old($key,$field?->{$key}))>Yes</option>
            </select></label>
        @endforeach

    </form>
</x-admin-shell>
