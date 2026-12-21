@props(['subject','record','notes'])
<details class="mt-4">
    <summary class="cursor-pointer font-semibold">Private staff notes</summary>
    @forelse($notes as $note)
        <p class="mt-3 break-words text-sm">#{{ $note->author_id }} · {{ $note->created_at }}</p>
        <p class="whitespace-pre-wrap break-words">{{ $note->body }}</p>
    @empty
        <p>No notes.</p>
    @endforelse
    <form method="post" class="mt-4 grid max-w-lg gap-3" action="{{ route('admin.notes',[$subject,$record]) }}">
        @csrf
        <label>Internal note · omit credentials and payment details
            <textarea name="body" required maxlength="1000" class="block w-full rounded-lg border p-3"></textarea>
        </label>
        <button>Add private note</button>
    </form>
</details>
