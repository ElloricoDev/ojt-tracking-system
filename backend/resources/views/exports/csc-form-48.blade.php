<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Civil Service Form No. 48 - Daily Time Record</title>
    <style>
        @page { margin: 14px 16px; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            color: #111827;
        }
        .copy-block {
            width: 100%;
            page-break-inside: avoid;
        }
        .center { text-align: center; }
        .small { font-size: 8px; }
        .title { font-size: 13px; font-weight: bold; margin: 1px 0; }
        .subline { margin: 0; }
        .meta {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }
        .meta td {
            padding: 1px 2px;
            vertical-align: top;
        }
        .label { width: 74px; }
        .line {
            border-bottom: 1px solid #111827;
            min-height: 10px;
            display: inline-block;
            width: 100%;
            line-height: 10px;
        }
        .dtr {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-top: 5px;
        }
        .dtr th, .dtr td {
            border: 1px solid #111827;
            padding: 2px 1px;
            text-align: center;
            font-size: 8px;
        }
        .footer {
            margin-top: 8px;
            font-size: 8px;
            line-height: 1.25;
        }
        .sig-line {
            border-bottom: 1px solid #111827;
            height: 12px;
            margin: 5px 0 1px;
        }
    </style>
</head>
<body>
    @php
        $totalUndertimeMinutes = collect($rows)->sum(function ($row) {
            return ((int) ($row['undertime_hours'] ?? 0) * 60) + (int) ($row['undertime_minutes'] ?? 0);
        });
        $totalUndertimeHoursPart = intdiv((int) $totalUndertimeMinutes, 60);
        $totalUndertimeMinutesPart = ((int) $totalUndertimeMinutes) % 60;
        $monthText = strtoupper($month->format('F Y'));
        $nameText = strtoupper($student->user?->name ?? '');
    @endphp

    <section class="copy-block">
        <div class="center small">Civil Service Form No. 48</div>
        <div class="center title">DAILY TIME RECORD</div>
        <div class="center small subline">-----o0o-----</div>

        <table class="meta">
            <tr>
                <td class="label">(Name)</td>
                <td><span class="line">{{ $nameText }}</span></td>
            </tr>
            <tr>
                <td class="label">For the month of</td>
                <td><span class="line">{{ $monthText }}</span></td>
            </tr>
        </table>

        <div class="small">Official hours for arrival and departure</div>
        <table class="meta" style="margin-top: 1px;">
            <tr>
                <td class="label">Regular days</td>
                <td><span class="line">8:00 AM - 5:00 PM</span></td>
            </tr>
            <tr>
                <td class="label">Saturdays</td>
                <td><span class="line"></span></td>
            </tr>
        </table>

        <table class="dtr">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 30px;">Day</th>
                    <th colspan="2">A.M.</th>
                    <th colspan="2">P.M.</th>
                    <th colspan="2">Undertime</th>
                </tr>
                <tr>
                    <th>Arrival</th>
                    <th>Depar-ture</th>
                    <th>Arrival</th>
                    <th>Depar-ture</th>
                    <th>Hours</th>
                    <th>Min-utes</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>{{ $row['day'] }}</td>
                        <td>{{ $row['am_in'] ? \Illuminate\Support\Carbon::parse($row['am_in'])->format('h:i') : '' }}</td>
                        <td>{{ $row['am_out'] ? \Illuminate\Support\Carbon::parse($row['am_out'])->format('h:i') : '' }}</td>
                        <td>{{ $row['pm_in'] ? \Illuminate\Support\Carbon::parse($row['pm_in'])->format('h:i') : '' }}</td>
                        <td>{{ $row['pm_out'] ? \Illuminate\Support\Carbon::parse($row['pm_out'])->format('h:i') : '' }}</td>
                        <td>{{ (int) ($row['undertime_hours'] ?? 0) > 0 ? (int) ($row['undertime_hours'] ?? 0) : '' }}</td>
                        <td>{{ (int) ($row['undertime_minutes'] ?? 0) > 0 ? (int) ($row['undertime_minutes'] ?? 0) : '' }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="5"><strong>Total</strong></td>
                    <td><strong>{{ $totalUndertimeHoursPart > 0 ? $totalUndertimeHoursPart : '' }}</strong></td>
                    <td><strong>{{ $totalUndertimeMinutesPart > 0 ? $totalUndertimeMinutesPart : '' }}</strong></td>
                </tr>
            </tbody>
        </table>

        <div class="footer">
            <div>
                I certify on my honor that the above is a true and correct report of the hours of work performed,
                record of which was made daily at the time of arrival and departure from office.
            </div>
            <div class="sig-line"></div>
            <div class="center small">(Employee)</div>

            <div style="margin-top: 6px;">VERIFIED as to the prescribed office hours:</div>
            <div class="sig-line"></div>
            <div class="center small">In Charge</div>
            <div class="center small" style="margin-top: 2px;">(SEE INSTRUCTION ON BACK)</div>
        </div>
    </section>
</body>
</html>
