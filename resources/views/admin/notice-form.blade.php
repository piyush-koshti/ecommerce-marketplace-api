<p>Configured default and supported variables</p>
        <p>{{ $topics[$topic] }}</p>
        <form @isset($editor) id="management-form" @endisset method="post"  action="{{ route('admin.notices.save') }}" class="grid gap-3">
            @csrf
            <input type="hidden" name="topic" value="{{ $topic }}">
            <input type="hidden" name="channel" value="{{ $channel }}">
            <input type="hidden" name="revision" value="{{ $revision ?? $current?->id ?? 0 }}">
            @if($channel==='email')
                <p>{{ $draft ? 'Draft fields are for in-memory tests only.' : 'Active email revisions apply to future notices. Leave the subject blank for Order update and HTML blank for plain text.' }}</p>
                <label>Template name<input name="template_name" maxlength="100" value="{{ old('template_name',$current?->template_name) }}"></label>
                <label>Email subject<input name="subject" maxlength="160" value="{{ old('subject',$current?->subject) }}"></label>
                <p>Subject preview</p>
                <output data-subject-preview>{{ strtr($current?->subject ?? '', $samples) }}</output>
                <label>Optional HTML using p, strong, em or br without attributes<textarea name="html_body" maxlength="3000">{{ old('html_body',$current?->html_body) }}</textarea></label>
                <p>Formatted preview (uses plain text when blank)</p>
                <div data-html-preview class="rounded border p-3"></div>
            @endif
            <label>Template<textarea name="body" data-template-body="{{ json_encode($samples) }}" required maxlength="500">{{ old('body',$body) }}</textarea></label>
            <p>Example preview</p>
            <output data-template-preview>{{ $preview }}</output>
            @if($draft)
                <input type="hidden" name="active" value="0">
            @else
            <label>Use override<select name="active">
                <option value="0">No, use {{ $emailOnly ? 'save inactive' : ($family === $topic ? 'configured default' : 'family fallback') }}</option>
                <option value="1" @selected($current?->active)>Yes, for future messages</option>
            </select></label>
            @endif
            <label>Current password<input required type="password" autocomplete="current-password" name="current_password"></label>
            @isset($allowed)
                <div>Insert into plain text
                @foreach($allowed as $token)<button type="button" data-insert-token="{{ $token }}">{{ $token }}</button> @endforeach</div>
                <div>Format selected HTML text
                    @foreach(['strong','em','p'] as $tag)<button type="button" data-format-tag="{{ $tag }}">{{ $tag }}</button> @endforeach
                </div>
                @if(in_array($topic,['invoice_issued','seller_invoice']))
                    <label><input type="hidden" name="attach_invoice" value="0"><input type="checkbox" name="attach_invoice" value="1" @checked($attach)> Attach the issued seller invoice when authorised</label>
                @endif
                <button name="save_draft" value="1">Save draft</button>
            @endisset
            @unless(isset($editor))<button>Save template</button>@endunless
        </form>
