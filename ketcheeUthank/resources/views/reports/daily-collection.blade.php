<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daily Collection Report</title>
    <style>
        :root {
            color-scheme: light;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: #172033;
            background: #f4f6fa;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            padding: 48px 20px;
        }

        main {
            width: min(1100px, 100%);
            margin: 0 auto;
        }

        h1 {
            margin: 0 0 8px;
            font-size: clamp(1.6rem, 3vw, 2rem);
        }

        .subtitle {
            margin: 0;
            color: #65718a;
        }

        .panel {
            margin-top: 28px;
            padding: 24px;
            border: 1px solid #e2e7f0;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 12px 30px rgb(28 42 71 / 6%);
        }

        form {
            display: flex;
            flex-wrap: wrap;
            align-items: end;
            gap: 14px;
        }

        .report-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 18px;
        }

        .add-payment {
            min-height: 44px;
            padding: 0 18px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            background: #2457d6;
            color: #fff;
            text-decoration: none;
            font-weight: 650;
        }

        label {
            display: grid;
            gap: 7px;
            font-size: .9rem;
            font-weight: 600;
        }

        input,
        button {
            min-height: 44px;
            border-radius: 8px;
            font: inherit;
        }

        input {
            width: 240px;
            padding: 0 12px;
            border: 1px solid #cbd3e1;
            color: inherit;
        }

        button {
            padding: 0 18px;
            border: 0;
            background: #2457d6;
            color: #fff;
            font-weight: 650;
            cursor: pointer;
        }

        button:hover {
            background: #1946b8;
        }

        .error {
            margin: 14px 0 0;
            color: #b42318;
            font-size: .9rem;
        }

        .report-heading {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: baseline;
            gap: 8px 16px;
            margin: 30px 0 14px;
        }

        .report-heading h2 {
            margin: 0;
            font-size: 1.15rem;
        }

        .report-heading p {
            margin: 0;
            color: #65718a;
        }

        .table-wrap {
            overflow-x: auto;
            border: 1px solid #9aa1ac;
            border-radius: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            table-layout: auto;
            font-size: .78rem;
        }

        th,
        td {
            padding: 5px 6px;
            border: 1px solid #9aa1ac;
            vertical-align: top;
            line-height: 1.25;
        }

        th {
            background: #f2f2f2;
            color: #222;
            font-size: .78rem;
            font-weight: 400;
            letter-spacing: 0;
            white-space: nowrap;
        }

        tbody tr:last-child td {
            border-bottom: 1px solid #9aa1ac;
        }

        .amount {
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .allocations {
            display: grid;
            gap: 3px;
            min-width: 230px;
        }

        .allocation {
            display: flex;
            justify-content: space-between;
            gap: 14px;
            white-space: nowrap;
        }

        .empty {
            padding: 30px 16px;
            color: #65718a;
            text-align: center;
        }

        @media (max-width: 640px) {
            body {
                padding: 30px 14px;
            }

            .panel {
                padding: 18px;
            }

            form,
            label,
            input,
            button {
                width: 100%;
            }
        }
    </style>
</head>
<body>
<main>
    <header>
        <h1>Daily Collection Report</h1>
        <p class="subtitle">Generate a report of payments received on a single date.</p>
    </header>

    <section class="panel" aria-label="Daily collection report">
        <div class="report-actions">
            <strong>Report Filters</strong>
            <a class="add-payment" href="{{ route('payments.create') }}">Add Payment</a>
        </div>

        <form method="GET" action="{{ route('reports.daily-collection') }}">
            <label for="date">
                Payment date
                <input
                    id="date"
                    name="date"
                    type="date"
                    value="{{ $reportDate?->format('Y-m-d') ?? request('date') }}"
                    required
                >
            </label>
            <button type="submit">Generate Report</button>
        </form>

        @error('date')
            <p class="error" role="alert">{{ $message }}</p>
        @enderror

        @if ($reportDate)
            <div class="report-heading">
                <h2>Collections for {{ $reportDate->format('F j, Y') }}</h2>
                <p>{{ $payments->count() }} {{ \Illuminate\Support\Str::plural('payment', $payments->count()) }}</p>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th scope="col">TIME</th>
                        <th scope="col">DEBTOR NAME</th>
                        <th scope="col">AMOUNT</th>
                        <th scope="col">PAYMENT ALLOCATION</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td>{{ $payment['time'] }}</td>
                            <td>{{ $payment['debtor'] }}</td>
                            <td class="amount">{{ $payment['amount'] }}</td>
                            <td>
                                @if ($payment['allocations']->isEmpty())
                                    -
                                @else
                                    <div class="allocations">
                                        @foreach ($payment['allocations'] as $allocation)
                                            <div class="allocation">
                                                <span>{{ $allocation['period'] }} {{ $allocation['amount'] }}</span>
                                                <span>Bal: {{ $allocation['balance'] }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="empty" colspan="4">No payments were received on this date.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</main>
</body>
</html>
