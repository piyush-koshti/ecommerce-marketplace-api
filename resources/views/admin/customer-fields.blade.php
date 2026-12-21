<x-admin-shell title="Customer fields">
    <a class="underline" href="{{ route('admin.customers') }}">Back to customers</a>
    <p class="my-4">Collect only necessary information. Never request passwords, payment information or identity documents. To replace a question or its options, deactivate it and create a new field with a distinct label. Existing answers stay with the original field.</p>
    @foreach([null, ...$fields->items()] as $field)
        <details class="mb-4 rounded-xl bg-white p-5">
            <summary class="cursor-pointer font-semibold break-words">
                {{ $field ? ucfirst($field->context).' / '.$field->label.' / '.($field->active ? 'Active' : 'Inactive') : 'New customer field' }}
            </summary>
            <form action="{{ route('admin.fields.save',$field?->id) }}" method="post" class="mt-4 grid gap-4 sm:grid-cols-2">
                @csrf
                <input type="hidden" name="revision" value="{{ $field?->revision ?? 0 }}">
                @if(!$field)
                    <label>Label<input name="label" required maxlength="100"></label>
                    <label for="field-context">Context</label><select id="field-context" name="context" class="block w-full rounded border p-3">
                        @foreach(['registration','profile','address'] as $context)
                            <option value="{{ $context }}">{{ ucfirst($context) }}</option>
                        @endforeach
                    </select>
                    <label for="field-kind">Field type</label><select id="field-kind" name="kind" class="block w-full rounded border p-3">
                        @foreach($types as $type)
                            <option value="{{ $type }}">{{ ucfirst($type) }}</option>
                        @endforeach
                    </select>
                    <label>Options for select or radio, one per line<textarea class="block w-full rounded border p-3" name="choices" maxlength="4000"></textarea></label>
                @else
                    <p class="break-words">{{ ucfirst($field->kind) }} {{ implode(', ',json_decode($field->choices,true)) }}</p>
                @endif
                <label>Display order<input type="number" min="0" max="65535" name="position" value="{{ $field?->position ?? 0 }}" required></label>
                @foreach(['required'=>'Required','active'=>'Active'] as $key=>$label)
                    <label>{{ $label }}<select class="block w-full rounded border p-3" name="{{ $key }}">
                        <option value="0">No</option>
                        <option value="1" @selected($field?->{$key})>Yes</option>
                    </select></label>
                @endforeach
                <button>{{ $field ? 'Update field' : 'Create field' }}</button>
            </form>
        </details>
    @endforeach
    @if($fields->isEmpty())<p>No customer fields configured.</p>@endif
    {{ $fields->links() }}
</x-admin-shell>
