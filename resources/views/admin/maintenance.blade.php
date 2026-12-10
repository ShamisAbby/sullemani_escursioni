@extends('layouts.admin')
@section('title', 'Maintenance')
@section('content')
<x-admin.page-header title="Maintenance & backup" subtitle="Take the website offline while you work on it, check the system and keep backups." />

@php $on = $maintenance['enabled']; @endphp
<section class="a-card mb-6 overflow-hidden {{ $on ? 'border-amber-300' : '' }}" x-data="{ on: {{ $on ? 'true' : 'false' }} }">
    <div class="flex flex-col gap-5 p-5 sm:flex-row sm:items-center sm:p-6 {{ $on ? 'bg-amber-50/70' : '' }}">
        <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-xl {{ $on ? 'bg-amber-100 text-amber-700' : 'bg-emerald-50 text-emerald-600' }}">
            <x-icon :name="$on ? 'wrench' : 'check-circle'" class="size-6" />
        </span>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-base font-semibold text-slate-900">Maintenance mode</h2>
                @if ($on)
                    <x-admin.badge color="amber">On – website offline</x-admin.badge>
                @else
                    <x-admin.badge color="emerald">Off – website online</x-admin.badge>
                @endif
            </div>
            <p class="mt-1 text-sm text-muted">
                @if ($on)
                    Visitors see a “back soon” page (HTTP 503, so Google does not drop your pages).
                    @if ($maintenance['since']) Turned on {{ $maintenance['since']->diffForHumans() }}@if ($maintenance['by']) by {{ $maintenance['by'] }}@endif. @endif
                    You can still browse the site while logged in.
                @else
                    When switched on, visitors see a “back soon” page. The admin area keeps working, and logged-in staff can still browse and test the website.
                @endif
            </p>
        </div>
        <form method="POST" action="{{ route('admin.maintenance.toggle') }}" class="flex shrink-0 items-center gap-3"
              @if (! $on) data-confirm="Turn maintenance mode ON? Visitors will not be able to see the website or send bookings until you turn it off." data-confirm-ok="Turn on maintenance" @endif>
            @csrf @method('PUT')
            <input type="hidden" name="enabled" value="{{ $on ? 0 : 1 }}">
            <span class="text-sm font-medium {{ $on ? 'text-amber-800' : 'text-slate-600' }}">{{ $on ? 'On' : 'Off' }}</span>
            <button type="submit" role="switch" aria-checked="{{ $on ? 'true' : 'false' }}" aria-label="{{ $on ? 'Turn maintenance mode off' : 'Turn maintenance mode on' }}" data-no-spinner
                    class="a-switch relative inline-flex h-7 w-12 items-center rounded-full transition-colors duration-200 focus:outline-none focus-visible:ring-4 focus-visible:ring-lagoon-500/25 {{ $on ? 'bg-amber-500' : 'bg-slate-300 hover:bg-slate-400' }}">
                <span class="inline-block size-5 rounded-full bg-white shadow transition-transform duration-200 {{ $on ? 'translate-x-6' : 'translate-x-1' }}"></span>
            </button>
        </form>
    </div>
    <form method="POST" action="{{ route('admin.maintenance.toggle') }}" class="border-t border-line p-5 sm:p-6">
        @csrf @method('PUT')
        <input type="hidden" name="enabled" value="{{ $on ? 1 : 0 }}">
        <label for="maintenance_message" class="a-label">Message for visitors <span class="font-normal text-muted">(Italian, optional)</span></label>
        <textarea id="maintenance_message" name="maintenance_message" rows="2" maxlength="500" class="a-input" placeholder="Stiamo aggiornando il sito per offrirti un’esperienza migliore. Torna a trovarci tra poco!">{{ old('maintenance_message', $maintenance['message']) }}</textarea>
        <p class="a-help">Leave empty to use the default text above. Your WhatsApp and email (from Settings) are shown on the page so guests can still reach you.</p>
        <div class="mt-4 flex flex-wrap gap-2">
            <button class="a-btn a-btn-secondary a-btn-sm">Save message</button>
            <a href="{{ route('admin.maintenance.preview') }}" target="_blank" class="a-btn a-btn-ghost a-btn-sm"><x-icon name="external" class="size-3.5" /> Preview page</a>
        </div>
    </form>
</section>
<section class="a-card mb-6" id="cache">
    <div class="flex flex-col gap-4 border-b border-line p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
        <div class="flex items-start gap-3">
            <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl bg-lagoon-50 text-lagoon-700 ring-1 ring-lagoon-100"><x-icon name="pulse" class="size-5" /></span>
            <div>
                <h2 class="a-h2">Website &amp; server cache</h2>
                <p class="mt-0.5 text-sm text-muted">Clear the caches if a change does not show on the website. It is safe: nothing is deleted, the site keeps working and the caches rebuild automatically.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.maintenance.cache') }}" class="shrink-0" x-data="{ busy: false }" @submit="busy = true">
            @csrf <input type="hidden" name="type" value="all">
            <button class="a-btn a-btn-primary w-full sm:w-auto" :disabled="busy">
                <x-icon name="pulse" class="size-4" x-show="!busy" />
                <span x-show="busy" x-cloak class="size-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                <span x-text="busy ? 'Clearing…' : 'Clear all caches'">Clear all caches</span>
            </button>
        </form>
    </div>
    @php $cacheResults = session('cache_results', []); $cacheIcons = ['data' => 'file', 'views' => 'image', 'config' => 'gear', 'opcache' => 'pulse']; @endphp
    <ul class="divide-y divide-line/70">
        @foreach ($cacheTypes as $key => [$label, $help])
            <li class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:px-6">
                <div class="flex min-w-0 flex-1 items-start gap-3">
                    <span class="mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-canvas text-slate-600"><x-icon :name="$cacheIcons[$key]" class="size-4" /></span>
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-900">{{ $label }} <span class="ml-1 text-xs font-normal text-muted">· {{ $caches[$key] }}</span></p>
                        <p class="text-xs text-muted">{{ $help }}</p>
                        @isset($cacheResults[$key])
                            <p class="mt-1 inline-flex items-center gap-1 text-xs font-medium {{ $cacheResults[$key]['ok'] ? 'text-emerald-700' : 'text-rose-700' }}">
                                <x-icon :name="$cacheResults[$key]['ok'] ? 'check' : 'alert'" class="size-3.5" /> {{ $cacheResults[$key]['message'] }}
                            </p>
                        @endisset
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.maintenance.cache') }}" class="shrink-0 sm:ml-4">
                    @csrf <input type="hidden" name="type" value="{{ $key }}">
                    <button class="a-btn a-btn-secondary a-btn-sm w-full sm:w-auto">Clear</button>
                </form>
            </li>
        @endforeach
    </ul>
    <p class="border-t border-line px-5 py-2.5 text-xs text-muted sm:px-6">Visitors' browsers always get the newest design automatically after an update (files are versioned). If you still see an old page, refresh with Ctrl+F5 / ⌘+Shift+R.</p>
</section>
<div class="grid gap-6 lg:grid-cols-2">
    <div class="a-card a-card-pad">
        <h2 class="a-h2 mb-3">System status</h2>
        <dl class="grid grid-cols-2 gap-y-2 text-sm">
            <dt class="text-muted">PHP</dt><dd>{{ $info['php'] }}</dd>
            <dt class="text-muted">Laravel</dt><dd>{{ $info['laravel'] }}</dd>
            <dt class="text-muted">Environment</dt><dd>{{ $info['env'] }} @if ($info['debug'])<x-admin.badge color="amber">debug on</x-admin.badge>@endif</dd>
            <dt class="text-muted">Database</dt><dd>{{ $info['db'] }}</dd>
            <dt class="text-muted">Queue</dt><dd>{{ $info['queue'] }} ({{ $info['pending_jobs'] }} pending)</dd>
            <dt class="text-muted">Email</dt><dd>{{ $info['mail'] }}</dd>
            <dt class="text-muted">Link storage</dt><dd>{!! $info['storage_link'] ? 'OK' : '<span class="text-rose-600">Missing: run php artisan storage:link</span>' !!}</dd>
            <dt class="text-muted">Failed emails</dt><dd>{{ $info['failed_emails'] }}</dd>
        </dl>
        @if ($info['env'] === 'production' && $info['debug'])
            <p class="mt-3 rounded bg-rose-50 p-2 text-xs text-rose-700">APP_DEBUG is on in production: set it to false in the .env file.</p>
        @endif
    </div>
    <div class="a-card a-card-pad text-sm leading-relaxed">
        <h2 class="a-h2 mb-3">Recommended backups</h2>
        <ol class="list-decimal space-y-2 pl-5">
            <li><strong>Database</strong> – every day: <code class="rounded bg-slate-100 px-1">mysqldump -u USER -p sullemani_escursioni &gt; backup-$(date +%F).sql</code> (or your hosting panel's automatic backup).</li>
            <li><strong>Uploaded files</strong> – the folder <code>storage/app/public</code> (photos) and <code>storage/app/private</code> (confirmation PDFs).</li>
            <li><strong>The <code>.env</code> file</strong> – keep a safe offline copy: it contains the application keys.</li>
            <li>Keep at least 7 daily and 4 weekly backups, stored somewhere other than the server.</li>
            <li>Test a restore at least once (see README, «Backup e ripristino»).</li>
        </ol>
    </div>
</div>
@endsection
