<x-layouts.app title="Daily Collection Report">
    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-3xl font-semibold tracking-tight sm:text-4xl">Daily Collection Report</h1>
            <p class="mt-2 text-sm text-stone-600 dark:text-stone-400">
                Generate a report of payments received on a selected date.
            </p>
        </div>

        <form method="GET" action="{{ route('reports.daily-collection') }}"
            class="flex flex-col gap-4 rounded-xl border border-stone-200 bg-white p-5 dark:border-stone-800 dark:bg-stone-900 sm:flex-row sm:items-end">
            <div class="flex flex-col gap-2">
                <label for="date" class="text-sm font-semibold">Report date</label>
                <input type="date" id="date" name="date" value="{{ old('date', $selectedDate) }}" required
                    class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-stone-900 shadow-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20 dark:border-stone-700 dark:bg-stone-950 dark:text-stone-100">
                @error('date')
                    <p role="alert" class="text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit"
                class="inline-flex w-fit items-center justify-center rounded-lg bg-teal-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2 dark:focus:ring-offset-stone-900">
                Generate
            </button>
        </form>

        @if ($selectedDate !== null)
            <section class="flex flex-col gap-4">
                <div>
                    <h2 class="text-xl font-semibold">Payments received</h2>
                    <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
                        {{ $selectedDateLabel }} · {{ number_format($payments->count()) }}
                        {{ Str::plural('payment', $payments->count()) }}
                    </p>
                </div>

                <div class="overflow-x-auto rounded-xl border border-stone-200 bg-white dark:border-stone-800 dark:bg-stone-900">
                    <table class="w-full min-w-[44rem] text-left text-sm">
                        <caption class="sr-only">Payments received on {{ $selectedDateLabel }}</caption>
                        <thead class="border-b border-stone-200 bg-stone-50 text-stone-700 dark:border-stone-800 dark:bg-stone-900 dark:text-stone-300">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-semibold">Time</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Debtor Name</th>
                                <th scope="col" class="px-5 py-3 text-right font-semibold">Amount</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Payment Allocation</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200 dark:divide-stone-800">
                            @forelse ($payments as $payment)
                                <tr class="align-top hover:bg-stone-50 dark:hover:bg-stone-800/50">
                                    <td class="whitespace-nowrap px-5 py-4">{{ $payment['time'] }}</td>
                                    <td class="px-5 py-4 font-medium">{{ $payment['debtor_name'] }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right tabular-nums">
                                        ₱{{ number_format((float) $payment['amount'], 2) }}
                                    </td>
                                    <td class="px-5 py-4">
                                        @forelse ($payment['allocations'] as $allocation)
                                            <div class="whitespace-nowrap">
                                                {{ $allocation['period'] }}
                                                {{ number_format((float) $allocation['amount'], 2) }}
                                                Bal:
                                                @if ($allocation['balance'] !== null)
                                                    ₱{{ number_format((float) $allocation['balance'], 2) }}
                                                @else
                                                    Not recorded
                                                @endif
                                            </div>
                                        @empty
                                            <span class="text-stone-600 dark:text-stone-400">No allocation recorded.</span>
                                        @endforelse
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-10 text-center text-stone-600 dark:text-stone-400">
                                        No payments were received on this date.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @else
            <p class="rounded-xl border border-dashed border-stone-300 px-5 py-8 text-center text-sm text-stone-600 dark:border-stone-700 dark:text-stone-400">
                Choose a date and select Generate to view its collection report.
            </p>
        @endif
    </div>
</x-layouts.app>
