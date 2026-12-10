@extends('layouts.admin')
@php
    use App\Enums\BookingStatus;
    use App\Support\Money;
    $wa = preg_replace('/\D+/', '', $booking->phone);
    $waText = rawurlencode("Ciao {$booking->full_name}, ti scriviamo da ".\App\Support\Settings::get('company_name')." per la tua richiesta {$booking->reference} ({$booking->tour_title}).");
@endphp
@section('title', 'Booking '.$booking->reference)
@section('content')
<x-admin.page-header :title="'Booking '.$booking->reference" :subtitle="'Received on '.$booking->created_at->format('d/m/Y \a\t H:i')" :back="route('admin.bookings.index')">
    <x-slot:actions>
        <x-admin.badge :color="$booking->status->badge()" class="px-3 py-1 text-sm">{{ $booking->status->label() }}</x-admin.badge>
        @if ($booking->confirmed_at)
            <a href="{{ route('admin.bookings.pdf', $booking) }}" target="_blank" class="a-btn a-btn-secondary">Open PDF</a>
        @endif
    </x-slot:actions>
</x-admin.page-header>

<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
    <div class="min-w-0 space-y-6">
        {{-- Summary --}}
        <div class="a-card a-card-pad">
            <h2 class="a-h2 mb-4">Request</h2>
            <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                <div><dt class="text-muted">Tour</dt><dd class="font-medium">@if ($booking->tour && ! $booking->tour->trashed())<a href="{{ route('admin.tours.edit', $booking->tour) }}" class="a-link">{{ $booking->tour_title }}</a>@else{{ $booking->tour_title }}@endif</dd></div>
                <div><dt class="text-muted">Option</dt><dd class="font-medium">{{ $booking->option_name ?? '—' }}</dd></div>
                <div><dt class="text-muted">Requested date</dt><dd class="font-medium">{{ $booking->travel_date->translatedFormat('l j F Y') }}</dd></div>
                @if ($booking->confirmed_date)<div><dt class="text-muted">Confirmed date</dt><dd class="font-medium text-emerald-700">{{ $booking->confirmed_date->translatedFormat('l j F Y') }}</dd></div>@endif
                <div><dt class="text-muted">Participants</dt><dd class="font-medium">{{ $booking->adults }} {{ $booking->adults == 1 ? 'adult' : 'adults' }}, {{ $booking->children }} {{ $booking->children == 1 ? 'child' : 'children' }}</dd></div>
                <div><dt class="text-muted">Price at time of request</dt><dd class="font-medium">
                    @if ($booking->unit_price){{ Money::format($booking->unit_price, $booking->currency) }} {{ $booking->price_basis?->adminLabel() }}@if ($booking->child_unit_price) · children {{ Money::format($booking->child_unit_price, $booking->currency) }}@endif
                    @else On request @endif</dd></div>
                <div><dt class="text-muted">System estimated total</dt><dd class="font-medium">{{ $booking->estimated_total ? Money::format($booking->estimated_total, $booking->currency) : 'To be defined' }}</dd></div>
                @if ($booking->final_price)<div><dt class="text-muted">Confirmed price</dt><dd class="font-semibold text-emerald-700">{{ Money::format($booking->final_price, $booking->final_currency) }}</dd></div>@endif
                @if ($booking->special_requests)<div class="sm:col-span-2"><dt class="text-muted">Special requests</dt><dd class="whitespace-pre-line">{{ $booking->special_requests }}</dd></div>@endif
            </dl>
        </div>

        {{-- Customer & editable details --}}
        <details class="a-card" @if ($errors->hasAny(['full_name', 'email', 'phone', 'travel_date', 'adults'])) open @endif>
            <summary class="flex cursor-pointer items-center justify-between px-5 py-4 sm:px-6">
                <span><span class="a-h2">Customer</span> <span class="ml-2 text-sm text-slate-600">{{ $booking->full_name }} · {{ $booking->email }} · {{ $booking->phone }}</span></span>
                <span class="text-sm text-lagoon-600">Edit</span>
            </summary>
            <form method="POST" action="{{ route('admin.bookings.update', $booking) }}" class="grid gap-4 border-t border-line p-5 sm:grid-cols-2 sm:p-6">
                @csrf @method('PUT')
                <x-admin.input name="full_name" label="Full name" :value="$booking->full_name" required />
                <x-admin.input name="email" type="email" label="Email" :value="$booking->email" required />
                <x-admin.input name="phone" label="Phone" :value="$booking->phone" required />
                <x-admin.input name="country" label="Country" :value="$booking->country" />
                <x-admin.input name="travel_date" type="date" label="Requested date" :value="$booking->travel_date->toDateString()" required />
                <x-admin.input name="pickup_location" label="Hotel / area" :value="$booking->pickup_location" />
                <x-admin.input name="adults" type="number" min="1" label="Adults" :value="$booking->adults" required />
                <x-admin.input name="children" type="number" min="0" label="Children" :value="$booking->children" />
                <x-admin.select name="preferred_contact" label="Preferred contact" :options="\App\Models\Booking::CONTACT_METHODS_EN" :value="$booking->preferred_contact" />
                <x-admin.select name="payment_status" label="Payment" :options="\App\Models\Booking::PAYMENT_STATUSES_EN" :value="$booking->payment_status" />
                <x-admin.input name="amount_paid" type="number" step="0.01" min="0" label="Amount received" :value="$booking->amount_paid" />
                <x-admin.input name="payment_notes" label="Payment notes" :value="$booking->payment_notes" />
                <x-admin.textarea name="special_requests" label="Special requests" :value="$booking->special_requests" rows="3" class="sm:col-span-2" />
                <div class="sm:col-span-2"><button class="a-btn a-btn-primary">Save details</button></div>
            </form>
        </details>

        {{-- Contact --}}
        <div class="a-card a-card-pad">
            <h2 class="a-h2 mb-3">Contact the customer</h2>
            <div class="mb-4 flex flex-wrap gap-2">
                @if (strlen($wa) >= 8)<a href="https://wa.me/{{ $wa }}?text={{ $waText }}" target="_blank" rel="noopener" class="a-btn a-btn-success a-btn-sm">WhatsApp</a>@endif
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $booking->phone) }}" class="a-btn a-btn-secondary a-btn-sm">Call</a>
                <a href="mailto:{{ $booking->email }}?subject={{ rawurlencode('Richiesta '.$booking->reference) }}" class="a-btn a-btn-secondary a-btn-sm">Open in email app</a>
            </div>
            <form method="POST" action="{{ route('admin.bookings.message', $booking) }}" class="space-y-3" data-confirm="Send this email to the customer?" data-confirm-text="It is sent immediately to {{ $booking->email }}." data-confirm-ok="Send email">
                @csrf
                <x-admin.input name="subject" label="Subject" placeholder="e.g. Availability for your excursion" />
                <x-admin.textarea name="body" label="Message" rows="4" />
                <button class="a-btn a-btn-secondary">Send email from website</button>
            </form>
        </div>

        {{-- Notes --}}
        <div class="a-card a-card-pad">
            <h2 class="a-h2 mb-3">Internal notes</h2>
            <form method="POST" action="{{ route('admin.bookings.note', $booking) }}" class="mb-4 flex gap-2">
                @csrf
                <textarea name="body" rows="2" class="a-input" placeholder="Visible to the team only"></textarea>
                <button class="a-btn a-btn-secondary self-start">Add</button>
            </form>
            <ul class="space-y-3 text-sm">
                @forelse ($booking->notes as $note)
                    <li class="rounded-md bg-canvas px-3 py-2"><div class="whitespace-pre-line">{{ $note->body }}</div><div class="mt-1.5 flex items-center gap-1.5 text-xs text-muted">@if ($note->user)<x-admin.avatar :user="$note->user" size="size-5 text-[0.55rem]" />@endif{{ $note->user?->name ?? '—' }} · {{ $note->created_at->format('d/m/Y H:i') }}</div></li>
                @empty
                    <li class="text-muted">No notes.</li>
                @endforelse
            </ul>
        </div>

        {{-- Emails --}}
        <div class="a-card overflow-x-auto">
            <h2 class="a-h2 px-5 pt-5">Emails</h2>
            <table class="a-table mt-3">
                <tbody class="divide-y divide-line/70">
                @forelse ($booking->emailLogs as $log)
                    <tr>
                        <td>{{ $log->typeLabel() }}<div class="text-xs text-muted">{{ $log->recipient }}</div></td>
                        <td class="whitespace-nowrap text-xs text-muted">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                        <td>
                            <x-admin.badge :color="['sent' => 'emerald', 'failed' => 'rose', 'queued' => 'amber'][$log->status] ?? 'slate'">{{ ['sent' => 'Sent', 'failed' => 'Failed', 'queued' => 'Queued'][$log->status] ?? $log->status }}</x-admin.badge>
                            @if ($log->error)<div class="mt-1 max-w-xs text-xs text-rose-600">{{ \Illuminate\Support\Str::limit($log->error, 160) }}</div>@endif
                        </td>
                        <td class="text-right">@if ($log->status !== 'sent')<form method="POST" action="{{ route('admin.emails.retry', $log) }}">@csrf<button class="a-btn a-btn-secondary a-btn-sm">Retry</button></form>@endif</td>
                    </tr>
                @empty
                    <tr><td class="py-6 text-center text-muted">No emails.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Actions --}}
    <div class="space-y-6">
        @if ($booking->status->canBeConfirmed())
            <form method="POST" action="{{ route('admin.bookings.confirm', $booking) }}" class="a-card a-card-pad space-y-4 border-emerald-200" data-confirm="Confirm this booking? The customer will immediately receive the email with the PDF confirmation." data-confirm-ok="Confirm &amp; send PDF">
                @csrf
                <div>
                    <h2 class="a-h2">Confirm booking</h2>
                    <p class="mt-1 text-xs text-muted">Generates the PDF and emails it to the customer. Only do this after checking availability.</p>
                </div>
                <x-admin.input name="confirmed_date" type="date" label="Confirmed date" :value="$booking->travel_date->toDateString()" required />
                <div class="grid grid-cols-2 gap-3">
                    <x-admin.input name="adults" type="number" min="1" label="Adults" :value="$booking->adults" required />
                    <x-admin.input name="children" type="number" min="0" label="Children" :value="$booking->children" />
                </div>
                <div class="grid grid-cols-[1fr_7rem] gap-3">
                    <x-admin.input name="final_price" type="number" step="0.01" min="0" label="Final price (total)" :value="$booking->estimated_total" help="Leave empty if the price should not appear on the PDF." />
                    <x-admin.select name="final_currency" label="Currency" :options="array_combine(array_keys($currencies), array_keys($currencies))" :value="$booking->currency ?? 'USD'" />
                </div>
                <x-admin.input name="confirmed_pickup" label="Confirmed meeting point / pick-up" :value="$booking->pickup_location" />
                <x-admin.textarea name="confirmation_message" label="Message to the customer (in Italian – shown in the PDF and email)" rows="3" />
                <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="confirm" value="1" class="mt-0.5 accent-emerald-600"> I have checked availability, price and details.</label>
                @error('confirm')<p class="a-error">{{ $message }}</p>@enderror
                <button class="a-btn a-btn-success w-full">Confirm and send PDF</button>
            </form>
        @elseif ($booking->status === BookingStatus::Confirmed)
            <div class="a-card a-card-pad space-y-3 border-emerald-200 bg-emerald-50/40">
                <h2 class="a-h2">Booking confirmed</h2>
                <p class="text-sm text-slate-600">By {{ $booking->confirmer?->name ?? '—' }} on {{ $booking->confirmed_at?->format('d/m/Y H:i') }}.<br>
                    PDF sent: {{ $booking->confirmation_sent_at ? $booking->confirmation_sent_at->format('d/m/Y H:i') : 'not yet' }}</p>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.bookings.pdf', $booking) }}" target="_blank" class="a-btn a-btn-secondary a-btn-sm">Open PDF</a>
                    <form method="POST" action="{{ route('admin.bookings.pdf.regenerate', $booking) }}">@csrf<button class="a-btn a-btn-secondary a-btn-sm">Regenerate PDF</button></form>
                    <form method="POST" action="{{ route('admin.bookings.resend', $booking) }}" data-confirm="Send the PDF confirmation to the customer again?" data-confirm-text="A new email with the PDF is sent to {{ $booking->email }}." data-confirm-ok="Resend PDF">@csrf<button class="a-btn a-btn-secondary a-btn-sm">Resend confirmation</button></form>
                </div>
            </div>
        @endif

        @if ($transitions)
            <form method="POST" action="{{ route('admin.bookings.status', $booking) }}" class="a-card a-card-pad space-y-3">
                @csrf @method('PATCH')
                <h2 class="a-h2">Change status</h2>
                <select name="status" class="a-input" required>
                    @foreach ($transitions as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach
                </select>
                <input name="note" class="a-input" placeholder="Note (optional)" maxlength="255">
                <button class="a-btn a-btn-secondary w-full">Update status</button>
                <p class="text-xs text-muted">Changing the status does not email the customer.</p>
            </form>
        @endif

        <div class="a-card a-card-pad">
            <h2 class="a-h2 mb-3">History</h2>
            <ol class="space-y-3 text-sm">
                @foreach ($booking->history as $h)
                    <li class="border-l-2 border-line pl-3">
                        <span class="font-medium">{{ $h->to_status->label() }}</span>
                        @if ($h->note)<span class="text-slate-600"> – {{ $h->note }}</span>@endif
                        <div class="text-xs text-muted">{{ $h->user?->name ?? 'Website' }} · {{ $h->created_at->format('d/m/Y H:i') }}</div>
                    </li>
                @endforeach
            </ol>
        </div>

        <div class="text-xs text-slate-400">IP: {{ $booking->ip_address ?? '—' }}</div>
    </div>
</div>
@endsection
