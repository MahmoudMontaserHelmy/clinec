<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>إيصال فاتورة - {{ $invoice->invoice_number }}</title>
    <link rel="stylesheet" href="{{ asset('css/clinic.css') }}">
</head>
<body style="background:#fff; padding:24px;">
    <div style="max-width:680px; margin:0 auto; border:1px solid #cbd5e1; border-radius:10px; padding:20px;">
        <div style="display:flex; justify-content:space-between; border-bottom:1px solid #e2e8f0; padding-bottom:12px; margin-bottom:14px;">
            <div>
                <h2 style="margin:0; color:#0f766e;">{{ $invoice->doctor->clinic->name ?? 'العيادة' }}</h2>
                <div>رقم الفاتورة: <code>{{ $invoice->invoice_number }}</code></div>
            </div>
            <div>
                <div>التاريخ: {{ $invoice->created_at->format('Y-m-d H:i') }}</div>
                <div>المريض: {{ $invoice->patient->full_name }}</div>
            </div>
        </div>

        <table class="table">
            <thead>
                <tr><th>البيان</th><th>الكمية</th><th>السعر</th><th>الإجمالي</th></tr>
            </thead>
            <tbody>
                @foreach($invoice->items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ number_format($item->unit_price, 2) }}</td>
                    <td>{{ number_format($item->total_price, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div style="margin-top:16px; border-top:1px solid #e2e8f0; padding-top:10px; display:flex; justify-content:space-between;">
            <div><strong>الإجمالي:</strong> {{ number_format($invoice->total_amount, 2) }} ج.م</div>
            <div><strong>المدفوع:</strong> {{ number_format($invoice->paid_amount, 2) }} ج.م</div>
            <div><strong>المتبقي:</strong> {{ number_format($invoice->balance_due, 2) }} ج.م</div>
        </div>

        <div class="no-print" style="margin-top:18px; text-align:center;">
            <button onclick="window.print()" class="btn btn-primary">طباعة الإيصال</button>
        </div>
    </div>
</body>
</html>
