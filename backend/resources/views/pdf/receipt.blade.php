<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8" />
<style>
  @page { margin: 28px 30px; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 10.5px; color: #1e293b; }
  .header { text-align: center; border-bottom: 2px solid #059669; padding-bottom: 8px; margin-bottom: 14px; }
  .school-name { font-size: 16px; font-weight: bold; color: #059669; }
  .school-meta { font-size: 9px; color: #64748b; margin-top: 3px; }
  .title { text-align: center; font-size: 13px; font-weight: bold; letter-spacing: 3px; color: #065f46; margin: 12px 0 4px; }
  .receipt-number { text-align: center; font-size: 10px; color: #64748b; font-family: "DejaVu Sans Mono", monospace; margin-bottom: 18px; }
  .amount-box { text-align: center; padding: 16px; margin: 14px 0; background: #f0fdf4; border: 2px solid #059669; border-radius: 6px; }
  .amount-box .label { font-size: 9px; color: #065f46; text-transform: uppercase; letter-spacing: 1.5px; }
  .amount-box .amount { font-size: 26px; font-weight: bold; color: #059669; margin-top: 4px; }
  .amount-box .amount small { font-size: 12px; font-weight: normal; }
  table.details { width: 100%; margin: 14px 0; border-collapse: collapse; }
  table.details td { padding: 6px 0; font-size: 10.5px; border-bottom: 1px solid #f1f5f9; }
  table.details .label { color: #64748b; width: 40%; }
  table.details .value { font-weight: bold; text-align: right; }
  .paid-stamp { text-align: center; margin-top: 20px; }
  .paid-stamp span { display: inline-block; padding: 6px 20px; border: 3px solid #059669; border-radius: 8px; color: #059669; font-weight: bold; font-size: 14px; letter-spacing: 3px; transform: rotate(-3deg); }
  .signature { text-align: center; margin-top: 30px; padding-top: 26px; border-top: 1px solid #94a3b8; width: 60%; margin-left: auto; margin-right: auto; font-size: 9px; color: #64748b; }
  .footer { text-align: center; font-size: 8px; color: #94a3b8; margin-top: 20px; }
</style>
</head>
<body>
  <div class="header">
    <div class="school-name">{{ $payment->school->name ?? 'School' }}</div>
    <div class="school-meta">{{ $payment->school->address ?? '' }} · {{ $payment->school->phone ?? '' }}</div>
  </div>

  <div class="title">PAYMENT RECEIPT</div>
  <div class="receipt-number">Receipt #{{ $payment->payment_number }}</div>

  <div class="amount-box">
    <div class="label">Amount Received</div>
    <div class="amount">{{ number_format((float) $payment->amount, 2) }} <small>{{ $payment->currency }}</small></div>
  </div>

  <table class="details">
    <tr>
      <td class="label">Received from</td>
      <td class="value">{{ trim($payment->student->first_name . ' ' . $payment->student->middle_name . ' ' . $payment->student->last_name) }}</td>
    </tr>
    <tr>
      <td class="label">Student #</td>
      <td class="value">{{ $payment->student->student_number }}</td>
    </tr>
    <tr>
      <td class="label">Invoice</td>
      <td class="value">{{ $payment->invoice?->invoice_number ?? '—' }}</td>
    </tr>
    <tr>
      <td class="label">Payment date</td>
      <td class="value">{{ $payment->paid_at?->format('M j, Y · H:i') }}</td>
    </tr>
    <tr>
      <td class="label">Payment method</td>
      <td class="value">{{ str_replace('_', ' ', ucfirst($payment->method)) }}</td>
    </tr>
    @if($payment->reference)
    <tr>
      <td class="label">Reference</td>
      <td class="value">{{ $payment->reference }}</td>
    </tr>
    @endif
    <tr>
      <td class="label">Status</td>
      <td class="value">{{ ucfirst($payment->status) }}</td>
    </tr>
    @if($payment->verifier)
    <tr>
      <td class="label">Verified by</td>
      <td class="value">{{ $payment->verifier->name }}</td>
    </tr>
    @endif
  </table>

  <div class="paid-stamp">
    <span>PAID</span>
  </div>

  <div class="signature">
    Authorized Signature
  </div>

  <div class="footer">
    Thank you · {{ $payment->school->name ?? 'DATNET' }} · Generated {{ now()->format('F j, Y H:i') }}
  </div>
</body>
</html>
