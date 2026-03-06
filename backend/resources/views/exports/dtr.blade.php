<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>DTR Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 6px; }
        th { background: #f2f2f2; }
    </style>
</head>
<body>
<h2>DTR Report</h2>
<table>
    <thead>
    <tr>
        <th>Student</th>
        <th>Date</th>
        <th>Time In</th>
        <th>Time Out</th>
        <th>Total Hours</th>
        <th>Status</th>
    </tr>
    </thead>
    <tbody>
    @foreach($logs as $log)
        <tr>
            <td>{{ $log->student?->user?->name }}</td>
            <td>{{ $log->date?->toDateString() }}</td>
            <td>{{ $log->time_in?->toDateTimeString() }}</td>
            <td>{{ $log->time_out?->toDateTimeString() }}</td>
            <td>{{ $log->total_hours }}</td>
            <td>{{ $log->status }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
</body>
</html>
