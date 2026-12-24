<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8" />
<style>
  @page { margin: 30px 40px; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; color: #1e293b; }
  .header { text-align: center; border-bottom: 3px solid #0f766e; padding-bottom: 10px; margin-bottom: 16px; }
  .school-name { font-size: 22px; font-weight: bold; color: #0f766e; letter-spacing: -0.5px; }
  .school-meta { font-size: 10px; color: #64748b; margin-top: 4px; }
  .title { font-size: 15px; font-weight: bold; text-align: center; margin: 16px 0 4px; letter-spacing: 3px; color: #0f172a; }
  .subtitle { text-align: center; font-size: 10px; color: #64748b; margin-bottom: 20px; }
  table.info { width: 100%; margin-bottom: 20px; }
  table.info td { padding: 5px 0; font-size: 11px; }
  table.info .label { color: #64748b; width: 22%; }
  table.info .value { font-weight: bold; width: 28%; }
  table.data { width: 100%; border-collapse: collapse; margin: 12px 0; }
  table.data thead th {
    background: #f0fdfa; color: #0f766e; text-align: left; padding: 8px;
    border: 1px solid #99f6e4; font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px;
  }
  table.data td { padding: 8px; border: 1px solid #e2e8f0; font-size: 11px; }
  table.data td.right { text-align: right; }
  table.data td.center { text-align: center; }
  .grade-badge { font-weight: bold; color: #0f766e; font-size: 12px; }
  table.summary { width: 100%; margin-top: 16px; border-collapse: separate; border-spacing: 6px 6px; }
  table.summary td {
    padding: 10px 12px; background: #f0fdfa; border: 1px solid #99f6e4;
    font-size: 10px; color: #0f766e; text-transform: uppercase; letter-spacing: 0.5px;
  }
  table.summary td.big { font-size: 18px; font-weight: bold; color: #0f766e; letter-spacing: 0; }
  table.signatures { width: 100%; margin-top: 40px; }
  table.signatures td {
    width: 50%; text-align: center; padding-top: 36px;
    border-top: 1px solid #94a3b8; font-size: 10px; color: #64748b;
  }
  .footer { text-align: center; font-size: 9px; color: #94a3b8; margin-top: 24px; }
</style>
</head>
<body>
  <div class="header">
    <div class="school-name">{{ $card->school->name ?? 'School' }}</div>
    <div class="school-meta">
      {{ trim(($card->school->address ?? '') . ' · ' . ($card->school->city ?? '') . ' · ' . ($card->school->phone ?? ''), ' ·') }}
    </div>
  </div>

  <div class="title">REPORT CARD</div>
  <div class="subtitle">{{ $card->academicYear?->name }}@if($card->term) · {{ $card->term->name }}@endif</div>

  <table class="info">
    <tr>
      <td class="label">Student</td>
      <td class="value">{{ trim($card->student->first_name . ' ' . $card->student->middle_name . ' ' . $card->student->last_name) }}</td>
      <td class="label">Student #</td>
      <td class="value">{{ $card->student->student_number }}</td>
    </tr>
    <tr>
      <td class="label">Grade</td>
      <td class="value">{{ $card->section?->gradeLevel?->name ?? '—' }}</td>
      <td class="label">Section</td>
      <td class="value">{{ $card->section?->name ?? '—' }}</td>
    </tr>
    <tr>
      <td class="label">Issued</td>
      <td class="value">{{ $card->published_at?->format('M j, Y') ?? '—' }}</td>
      <td class="label">Status</td>
      <td class="value">{{ ucfirst($card->status) }}</td>
    </tr>
  </table>

  <table class="data">
    <thead>
      <tr>
        <th>Subject</th>
        <th style="width: 70px; text-align: right;">Score</th>
        <th style="width: 70px; text-align: center;">Grade</th>
        <th>Remarks</th>
      </tr>
    </thead>
    <tbody>
      @foreach($card->entries as $e)
      <tr>
        <td>{{ $e->subject?->name ?? '—' }}</td>
        <td class="right">{{ number_format((float) $e->weighted_score, 1) }}</td>
        <td class="center"><span class="grade-badge">{{ $e->letter_grade ?? '—' }}</span></td>
        <td>{{ $e->remarks ?? '' }}</td>
      </tr>
      @endforeach
    </tbody>
  </table>

  <table class="summary">
    <tr>
      <td>Average</td>
      <td class="big">{{ number_format((float) $card->average_score, 1) }}%</td>
      <td>Overall Grade</td>
      <td class="big">{{ $card->overall_grade ?? '—' }}</td>
    </tr>
    <tr>
      <td>Class Rank</td>
      <td class="big">{{ $card->rank_in_class ?? '—' }}{{ $card->class_size ? '/'.$card->class_size : '' }}</td>
      <td>Attendance</td>
      <td class="big">{{ number_format((float) ($card->attendance_percentage ?? 0), 1) }}%</td>
    </tr>
  </table>

  <table class="signatures">
    <tr>
      <td>Homeroom Teacher</td>
      <td>Principal</td>
    </tr>
  </table>

  <div class="footer">
    Generated {{ now()->format('F j, Y') }} · {{ $card->school->name ?? 'DATNET' }} · {{ $card->school->code ?? '' }}
  </div>
</body>
</html>
