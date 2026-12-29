<x-card padding="p-4" class="mb-4">
    <form method="GET" class="grid grid-cols-2 md:grid-cols-5 gap-2">
        <input type="hidden" name="tab" value="reminders">

        <select name="status" class="min-h-11 bg-slate-50 text-slate-600 rounded-md px-3 py-2 text-sm outline-none">
            <option value="">Semua status</option>
            @foreach ([\App\Models\FinanceReminderLog::PENDING => 'Menunggu', \App\Models\FinanceReminderLog::SENT => 'Terkirim', \App\Models\FinanceReminderLog::FAILED => 'Gagal'] as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>

        {{-- Thresholds offered are the ones actually recorded, so the list follows
             ReminderPolicy through the data instead of repeating [30, 7, 3] here
             and drifting the day the schedule changes. --}}
        <select name="threshold" class="min-h-11 bg-slate-50 text-slate-600 rounded-md px-3 py-2 text-sm outline-none">
            <option value="">Semua threshold</option>
            @foreach ($thresholdOptions as $threshold)
                <option value="{{ $threshold }}" @selected(request('threshold') == $threshold)>H-{{ $threshold }}
                </option>
            @endforeach
        </select>

        <select name="client" class="min-h-11 bg-slate-50 text-slate-600 rounded-md px-3 py-2 text-sm outline-none">
            <option value="">Semua client</option>
            @foreach ($clients as $client)
                <option value="{{ $client->id }}" @selected(request('client') == $client->id)>{{ $client->company_name }}</option>
            @endforeach
        </select>

        <div class="flex flex-wrap gap-2 col-span-2 md:col-span-2">
            <button type="submit"
            class="min-h-11 shrink-0 whitespace-nowrap bg-brand-600 text-white text-sm px-4 py-2 rounded-md hover:bg-brand-700 transition">Terapkan filter</button>
            <a href="{{ route('pages.finance', ['tab' => 'reminders']) }}"
                class="min-h-11 shrink-0 whitespace-nowrap bg-slate-100 text-slate-600 text-sm px-4 py-2 rounded-md hover:bg-slate-200 transition"
                aria-label="Bersihkan filter">
                Bersihkan
            </a>
        </div>
    </form>
</x-card>

<x-card padding="p-0">
    @if ($reminderLogs->isEmpty())
        <x-empty-state icon="bx-bell" title="Belum ada reminder terkirim"
            description="Reminder perpanjangan tercatat di sini setiap kali penjadwal harian mengklaim sebuah threshold." />
    @else
        <div class="overflow-x-auto lg:overflow-x-visible">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-600 bg-slate-50 border-b border-slate-100">
                        <th class="px-3 py-3 font-semibold">Klien / Invoice</th>
                        <th class="px-3 py-3 font-semibold">Threshold / Jadwal</th>
                        <th class="px-3 py-3 font-semibold">Penerima</th>
                        <th class="px-3 py-3 font-semibold whitespace-nowrap">Status</th>
                        <th class="px-3 py-3 font-semibold text-right whitespace-nowrap">Percobaan</th>
                        <th class="px-3 py-3 font-semibold text-right whitespace-nowrap">Terkirim</th>
                        <th class="px-3 py-3 font-semibold whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($reminderLogs as $log)
                        @php($invoice = $log->invoice)
                        <tr class="hover:bg-slate-50 align-top">
                            <td class="px-3 py-3 text-slate-600 min-w-0">
                                <span class="block">{{ $invoice?->billableClient()?->company_name ?? '-' }}</span>
                                @if ($invoice)
                                    <a href="{{ route('pages.finance.invoices.show', $invoice) }}"
                                        class="block mt-1 text-xs font-semibold text-brand-600 hover:underline break-words">{{ $invoice->invoice_number }}</a>
                                @else
                                    <span class="block mt-1 text-xs text-slate-500">Tanpa invoice</span>
                                @endif
                                <span class="block text-xs text-slate-500 break-words">{{ $log->subscription?->name ?? '-' }}</span>
                            </td>

                            <td class="px-3 py-3 text-slate-700">
                                <span class="block">{{ $log->label() }}</span>
                                <span class="block text-xs text-slate-500 font-mono mt-1 whitespace-nowrap">{{ $log->scheduled_for?->locale('id')->translatedFormat('d M Y') ?? '-' }}</span>
                            </td>
                            <td class="px-3 py-3 text-xs text-slate-500 break-words">{{ $log->recipient ?: '-' }}</td>

                            <td class="px-3 py-3 whitespace-nowrap">
                                @if ($log->wasSent())
                                    <x-badge color="emerald">Terkirim</x-badge>
                                @elseif ($log->status === \App\Models\FinanceReminderLog::FAILED)
                                    <x-badge color="red">Gagal</x-badge>
                                    {{-- Escaped like any other text. The message is sanitised where
                                         it is written, and truncated here because a reader needs the
                                         reason, not a stack trace. --}}
                                    @if ($log->error_message)
                                        <p class="text-xs text-slate-500 mt-1 max-w-xs">
                                            {{ \Illuminate\Support\Str::limit($log->error_message, 120) }}</p>
                                    @endif
                                @elseif ($log->wasRejected())
                                    <x-badge color="slate">Dibatalkan admin</x-badge>
                                @elseif ($log->isAwaitingApproval())
                                    <x-badge color="amber">Menunggu persetujuan</x-badge>
                                    <a href="{{ route('renewal.approvals.show', $log) }}" class="block text-xs text-brand-600 font-semibold mt-1">Periksa & kirim</a>
                                @else
                                    <x-badge color="amber">Menunggu</x-badge>
                                @endif
                            </td>

                            <td class="px-3 py-3 text-slate-500 font-mono text-right whitespace-nowrap">
                                {{ $log->attempts }}/{{ \App\Models\FinanceReminderLog::MAX_ATTEMPTS }}</td>
                            {{-- Read in the billing timezone and labelled with it. The
                                 column is stored in UTC and is not touched here. --}}
                            <td class="px-3 py-3 text-slate-500 whitespace-nowrap font-mono text-right">
                                {{ $log->sentAtForDisplay() ?? '-' }}</td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                @if ($log->canRetry())
                                    <form method="POST" action="{{ route('pages.finance.reminders.retry', $log) }}">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center px-1 min-h-11 text-sm text-brand-600 hover:underline whitespace-nowrap">Kirim ulang</button>
                                    </form>
                                @elseif ($log->status === \App\Models\FinanceReminderLog::FAILED)
                                    <span class="text-xs text-slate-500">Batas percobaan tercapai</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-card>

<div class="mt-4">{{ $reminderLogs->links() }}</div>
