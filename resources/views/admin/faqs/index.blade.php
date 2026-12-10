@extends('layouts.admin')
@php $rows = old('faqs', $faqs->map(fn ($f) => ['group' => $f->group, 'question' => $f->question, 'answer' => $f->answer, 'is_published' => $f->is_published])->all()); @endphp
@section('title', 'General FAQs')
@section('content')
<x-admin.page-header title="General FAQs" subtitle="Questions shown on the FAQ page and (optionally) on the homepage. Tour FAQs are edited inside each tour. Write them in Italian." />
<form method="POST" action="{{ route('admin.faqs.update') }}" x-data="repeater(@js(array_map(fn ($r) => [...$r, 'is_published' => filter_var($r['is_published'] ?? false, FILTER_VALIDATE_BOOLEAN)], array_values($rows))), { group: '', question: '', answer: '', is_published: true })">
    @csrf @method('PUT')
    <template x-for="(row, i) in rows" :key="row._key">
        <div class="a-row a-card a-card-pad mb-3 grid gap-3 sm:grid-cols-[14rem_1fr]">
            <input class="a-input" :name="`faqs[${i}][group]`" x-model="row.group" placeholder="Group (e.g. Prenotazioni)">
            <input class="a-input" :name="`faqs[${i}][question]`" x-model="row.question" placeholder="Question">
            <textarea class="a-input sm:col-span-2" rows="3" :name="`faqs[${i}][answer]`" x-model="row.answer" placeholder="Answer"></textarea>
            <div class="flex items-center gap-4 text-xs sm:col-span-2">
                <label class="inline-flex items-center gap-1.5"><input type="hidden" :name="`faqs[${i}][is_published]`" value="0"><input type="checkbox" value="1" :name="`faqs[${i}][is_published]`" x-model="row.is_published" class="accent-lagoon-600"> Published</label>
                <button type="button" @click="up(i)" class="text-muted">↑ Up</button><button type="button" @click="down(i)" class="text-muted">↓ Down</button>
                <button type="button" @click="remove(i)" class="ml-auto text-rose-600">Remove</button>
            </div>
        </div>
    </template>
    <div class="flex gap-2"><button type="button" class="a-btn a-btn-secondary" @click="add()">Add question</button><button class="a-btn a-btn-primary">Save all</button></div>
</form>
@endsection
