@props(['document'])
@php
    abort_unless(in_array($document, ['privacy-draft.md', 'support-draft.md'], true), 404);
    $content = file_get_contents(resource_path('content/'.$document));
    // The page layout already renders the document title.
    $content = preg_replace('/\A#[^\r\n]*\r?\n/', '', $content, 1);
@endphp
<article class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 [&_h2]:pt-5 [&_h2]:text-xl [&_h2]:font-semibold [&_h2]:text-slate-950 [&_p]:leading-relaxed [&_a]:text-blue-700 [&_a]:underline">
    {!! \Illuminate\Support\Str::markdown($content, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
</article>
