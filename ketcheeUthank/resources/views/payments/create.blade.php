<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add Payment</title>
    <style>
        :root {
            color-scheme: light;
            font-family: Inter, ui-sans-serif, system-ui, sans-serif;
            color: #172033;
            background: #f4f6fa;
        }

        body {
            margin: 0;
            min-height: 100vh;
            padding: 48px 20px;
        }

        main {
            width: min(760px, 100%);
            margin: 0 auto;
        }

        h1 {
            margin: 0 0 24px;
            font-size: 1.8rem;
        }

        .panel {
            padding: 24px;
            border: 1px solid #e2e7f0;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 12px 30px rgb(28 42 71 / 6%);
        }

        form {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        label {
            display: grid;
            gap: 7px;
            font-size: .9rem;
            font-weight: 600;
        }

        label.full {
            grid-column: 1 / -1;
        }

        .field-error {
            grid-column: 1 / -1;
            margin: -8px 0 0;
        }

        input,
        select,
        button {
            min-height: 44px;
            border-radius: 8px;
            font: inherit;
        }

        input,
        select {
            width: 100%;
            padding: 0 12px;
            border: 1px solid #cbd3e1;
            background: #fff;
            color: inherit;
        }

        .actions {
            grid-column: 1 / -1;
            display: flex;
            gap: 10px;
        }

        button,
        .cancel {
            min-height: 44px;
            padding: 0 18px;
            border: 0;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-weight: 650;
        }

        button {
            background: #2457d6;
            color: #fff;
            cursor: pointer;
        }

        .cancel {
            border: 1px solid #cbd3e1;
            background: #fff;
            color: #172033;
        }

        .error {
            margin: 0;
            color: #b42318;
            font-size: .85rem;
        }

        .remaining-balance {
            grid-column: 1 / -1;
            margin: -5px 0 0;
            color: #65718a;
            font-size: .88rem;
        }

        @media (max-width: 640px) {
            body {
                padding: 30px 14px;
            }

            form {
                grid-template-columns: 1fr;
            }

            label.full,
            .actions {
                grid-column: 1;
            }
        }
    </style>
</head>
<body>
<main>
    <h1>Add Payment</h1>

    <section class="panel">
        <form method="POST" action="{{ route('payments.store') }}">
            @csrf

            <label class="full" for="loan_id">
                Loan
                <select id="loan_id" name="loan_id" required autofocus>
                    <option value="">Select Loan</option>
                    @forelse ($loans as $loan)
                        <option
                            value="{{ $loan->id }}"
                            data-remaining="{{ $loan->remaining }}"
                            @disabled($loan->remaining <= 0)
                            @selected(old('loan_id') == $loan->id)
                        >
                            Loan #{{ $loan->id }} - {{ strtoupper(trim($loan->fname.' '.$loan->lname)) }} - Remaining: ₱{{ number_format($loan->remaining, 2) }}
                            @if ($loan->remaining <= 0)
                                (Paid)
                            @endif
                        </option>
                    @empty
                        <option value="" disabled>No loans available</option>
                    @endforelse
                </select>
            </label>
            @error('loan_id')
                <p class="error field-error">{{ $message }}</p>
            @enderror
            <p class="remaining-balance" id="remaining-balance">Remaining balance: select a loan</p>

            <label for="payment_date">
                Payment Date
                <input id="payment_date" name="payment_date" type="date" value="{{ old('payment_date', now()->format('Y-m-d')) }}" required>
            </label>

            <label for="paid_at">
                Payment Time
                <input id="paid_at" name="paid_at" type="time" value="{{ old('paid_at', now()->format('H:i')) }}">
            </label>

            <label for="amount">
                Amount
                <input id="amount" name="amount" type="number" min="0.01" step="0.01" inputmode="decimal" value="{{ old('amount') }}" required>
            </label>
            @error('amount')
                <p class="error field-error">{{ $message }}</p>
            @enderror

            <label for="method">
                Method
                <select id="method" name="method">
                    <option value="">Select method</option>
                    @foreach (['Cash', 'GCash', 'Bank Transfer', 'Check'] as $method)
                        <option value="{{ $method }}" @selected(old('method') === $method)>{{ $method }}</option>
                    @endforeach
                </select>
            </label>

            <div class="actions">
                <button type="submit">Add Payment</button>
                <a class="cancel" href="{{ route('reports.daily-collection') }}">Cancel</a>
            </div>
        </form>
    </section>
</main>
<script>
    const loanSelect = document.getElementById('loan_id');
    const amountInput = document.getElementById('amount');
    const remainingText = document.getElementById('remaining-balance');

    function updateRemainingBalance() {
        const selectedOption = loanSelect.options[loanSelect.selectedIndex];
        const remaining = Number(selectedOption?.dataset.remaining || 0);

        if (!loanSelect.value) {
            remainingText.textContent = 'Remaining balance: select a loan';
            amountInput.removeAttribute('max');
            amountInput.placeholder = '';
            return;
        }

        remainingText.textContent = `Remaining balance: ₱${remaining.toLocaleString(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        })}`;

        amountInput.max = remaining.toFixed(2);
        amountInput.placeholder = `Up to ₱${remaining.toLocaleString()}`;
    }

    loanSelect.addEventListener('change', updateRemainingBalance);
    updateRemainingBalance();
</script>
</body>
</html>
