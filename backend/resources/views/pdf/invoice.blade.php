<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8" />
<style>
  @page { margin: 32px 40px; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; color: #1e293b; }
  .header { border-bottom: 3px solid #0f766e; padding-bottom: 12px; margin-bottom: 20px; }
  .header table { width: 100%; }
  .school-name { font-size: 20px; font-weight: bold; color: #0f766e; }
  .school-meta { font-size: 10px; color: #64748b; margin-top: 4px; }
  .inv-info { text-align: right; }
  .inv-info .label { font-size: 10px; color: #64748b; text-transform: uppercase; letter-spacing: 1px; }
  .inv-info .number { font-size: 16px; font-weight: bold; color: #0f172a; font-family: "DejaVu Sans Mono", monospace; }
  .title { font-size: 22px; font-weight: bold; color: #0f766e; letter-spacing: 4px; margin-bottom: 4px; }
  table.bill { width: 100%; margin: 20px 0; border-collapse: collapse; }
  table.bill td { padding: 8px 0; vertical-align: top; }
  table.bill .label { font-size: 9px; color: #64748b; text-transform: uppercase; letter-spacing: 1px; padding-bottom: 2px; }
  table.bill .value { font-size: 12px; color: #1e293b; }
  table.bill .value.bold { font-weight: bold; }
  table.items { width: 100%; border-collapse: collapse; margin: 16px 0; }
  table.items thead th {
    background: #f0fdfa; color: #0f766e; text-align: left; padding: 8px;
    border-bottom: 2px solid #0f766e; font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px;
  }
  table.items tbody td { padding: 8px; border-bottom: 1px solid #e2e8f0; font-size: 11px; }
  table.items tbody tr:last-child td { border-bottom: none; }
  table.items .right { text-align: right; }
  table.totals { width: 50%; margin-left: 50%; margin-top: 12px; border-collapse: collapse; }
  table.totals td { padding: 6px 12px; font-size: 11px; }
  table.totals td.label { text-align: right; color: #64748b; }
  table.totals td.amount { text-align: right; font-family: "DejaVu Sans Mono", monospace; }
  table.totals tr.grand td { font-size: 14px; font-weight: bold; color: #0f766e; border-top: 2px solid #0f766e; padding-top: 8px; }
  table.totals tr.balance td { color: #b91c1c; font-weight: bold; }
  .status-badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; }
  .status-paid { background: #d1fae5; color: #065f46; }
  .status-partial { background: #fef3c7; color: #92400e; }
  .status-sent { background: #dbeafe; color: #1e40af; }
  .status-void { background: #e2e8f0; color: #475569; }
  .instructions { margin-top: 30px; padding: 12px; background: #f8fafc; border-left: 3px solid #14b8a6; font-size: 10px; color: #475569; }
  .footer { text-align: center; font-size: 9px; color: #94a3b8; margin-top: 30px; padding-top: 12px; border-top: 1px solid #e2e8f0; }
</style>
</head>
<body>
  <div class="header">
    <table><tr>
      <td>
        <div class="school-name">{{ $invoice->school->name ?? 'School' }}</div>
        <div class="school-meta">{{ $invoice->school->address ?? '' }}</div>
        <div class="school-meta">{{ $invoice->school->phone ?? '' }} · {{ $invoice->school->email ?? '' }}</div>
      </td>
      <td class="inv-info">
        <div class="title">INVOICE</div>
        <div class="label">Number</div>
        <div class="number">{{ $invoice->invoice_number }}</div>
      </td>
    </tr></table>
  </div>

  <table class="bill">
    <tr>
      <td style="width: 33%;">
        <div class="label">Billed To</div>
        <div class="value bold">{{ trim($invoice->student->first_name . ' ' . $invoice->student->middle_name . ' ' . $invoice->student->last_name) }}</div>
        <div class="value">Student # {{ $invoice->student->student_number }}</div>
      </td>
      <td style="width: 33%;">
        <div class="label">Issued Date</div>
        <div class="value">{{ $invoice->issued_date?->format('M j, Y') }}</div>
        <div class="label" style="margin-top: 8px;">Due Date</div>
        <div class="value">{{ $invoice->due_date?->format('M j, Y') }}</div>
      </td>
      <td style="width: 34%; text-align: right;">
        <div class="label">Academic Year</div>
        <div class="value">{{ $invoice->academicYear?->name ?? '—' }}</div>
        @if($invoice->term)
        <div class="label" style="margin-top: 8px;">Term</div>
        <div class="value">{{ $invoice->term->name }}</div>
        @endif
        <div style="margin-top: 8px;">
          <span class="status-badge status-{{ $invoice->status }}">{{ $invoice->status }}</span>
        </div>
      </td>
    </tr>
  </table>

  <table class="items">
    <thead>
      <tr>
        <th>Description</th>
        <th style="width: 50px; text-align: right;">Qty</th>
        <th style="width: 90px; text-align: right;">Unit</th>
        <th style="width: 90px; text-align: right;">Total</th>
      </tr>
    </thead>
    <tbody>
      @foreach($invoice->items as $item)
      <tr>
        <td>{{ $item->description }}</td>
        <td class="right">{{ $item->quantity }}</td>
        <td class="right">{{ number_format((float) $item->unit_price, 2) }}</td>
        <td class="right">{{ number_format((float) $item->line_total, 2) }}</td>
      </tr>
      @endforeach
    </tbody>
  </table>

  <table class="totals">
    <tr>
      <td class="label">Subtotal</td>
      <td class="amount">{{ number_format((float) $invoice->subtotal, 2) }}</td>
    </tr>
    @if((float) $invoice->discount_total > 0)
    <tr>
      <td class="label">Discount</td>
      <td class="amount">-{{ number_format((float) $invoice->discount_total, 2) }}</td>
    </tr>
    @endif
    <tr class="grand">
      <td class="label">Total ({{ $invoice->currency }})</td>
      <td class="amount">{{ number_format((float) $invoice->total, 2) }}</td>
    </tr>
    <tr>
      <td class="label">Paid</td>
      <td class="amount">{{ number_format((float) $invoice->paid_amount, 2) }}</td>
    </tr>
    <tr class="balance">
      <td class="label">Balance Due</td>
      <td class="amount">{{ number_format((float) $invoice->balance, 2) }}</td>
    </tr>
  </table>

  <div class="instructions">
    <strong>Payment Instructions:</strong> Please pay at the school finance office or via bank transfer.
    Include invoice number <strong>{{ $invoice->invoice_number }}</strong> as reference. Contact us at {{ $invoice->school->email ?? '' }} for assistance.
  </div>

  <div class="footer">
    Thank you for your business · {{ $invoice->school->name ?? 'DATNET' }} · Generated {{ now()->format('F j, Y') }}
  </div>
</body>
</html>
