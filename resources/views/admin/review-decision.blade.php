            @if($canReview && in_array($section,['products','sellers']) && ($record->status === 'pending_review' || ($record->status === 'approved' && ($section === 'products' || $canSuspend))))
                <form class="grid max-w-lg gap-4" method="post" action="{{ route($section === 'products' ? 'admin.product.review' : 'admin.seller.review',$record) }}">
                    @csrf
                    <label>Decision
                        <select required class="block w-full rounded-lg border p-3" name="decision">
                            <option value="">Choose a decision</option>
                            @foreach($record->status === 'pending_review' ? ['approved','rejected'] : ($section === 'products' ? ['inactive','archived'] : ['suspended']) as $status)
                                <option @selected($section === 'products' && old('decision')===$status) value="{{ $status }}">{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                    </label>
                    @if($section==='products')<p>A reason is required for every decision except approval.</p>@endif
                    <label>Review reason<input name="reason" value="{{ $section === 'products' && old('decision') ? old('reason') : '' }}"  maxlength="500" @required($section === 'sellers')></label>
                    <button>Confirm decision for #{{ $record->id }}</button>
                </form>
            @endif
