@extends('layouts.storefront')
@section('title',e($page?->meta_title ?? $page?->title ?? 'Frequently asked questions'))
@section('meta_description',e($page?->meta_description ?? $page?->title ?? 'Frequently asked questions'))
@section('content')
<section class="container page-shell">
    <h1>{{ $page?->title ?? 'Frequently asked questions' }}</h1>
    @if($page)
        <article class="shopping-panel whitespace-pre-wrap [overflow-wrap:anywhere]">{{ $page->body }}</article>
    @else
        @foreach($questions as $question)
            <details class="shopping-panel [overflow-wrap:anywhere]">
                <summary>{{ $question->title }}</summary>
                <p class="whitespace-pre-wrap">{{ $question->body }}</p>
            </details>
        @endforeach
        {{ $questions->links() }}
    @endif
</section>
@endsection