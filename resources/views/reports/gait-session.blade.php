
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>SMARTSTEP Clinical Gait Report</title>

    <style>
        @page {
            margin: 38px 42px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            line-height: 1.6;
            color: #202820;
        }

        .header {
            background-color: #173f2a;
            color: #ffffff;
            padding: 22px;
            margin-bottom: 22px;
        }

        .brand {
            font-size: 30px;
            font-weight: bold;
            letter-spacing: 2px;
            color: #ffffff;
        }

        .subtitle {
            font-size: 11px;
            color: #e1eee5;
            margin-top: 3px;
        }

        .report-title {
            font-size: 17px;
            font-weight: bold;
            margin-top: 20px;
            color: #ffffff;
        }

        .report-date {
            font-size: 9px;
            color: #e1eee5;
            margin-top: 5px;
        }

        h2 {
            font-size: 14px;
            color: #173f2a;
            background-color: #eaf1eb;
            padding: 9px 11px;
            border-left: 5px solid #245c35;
            margin-top: 23px;
            margin-bottom: 11px;
        }

        h3 {
            font-size: 11px;
            color: #245c35;
            margin-top: 16px;
            margin-bottom: 7px;
        }

        p {
            margin: 5px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 9px;
        }

        .info-table td {
            padding: 9px;
            border: 1px solid #d6ddd7;
        }

        .info-table td:first-child {
            width: 36%;
            font-weight: bold;
            background-color: #f1f4f1;
        }

        .data-table {
            page-break-inside: auto;
        }

        .data-table thead {
            display: table-header-group;
        }

        .data-table tr {
            page-break-inside: avoid;
        }

        .data-table th {
            background-color: #245c35;
            color: #ffffff;
            font-size: 10px;
            text-align: left;
            padding: 10px 8px;
            border: 1px solid #245c35;
        }

        .data-table td {
            padding: 9px 8px;
            border: 1px solid #d6ddd7;
        }

        .data-table tbody tr:nth-child(even) {
            background-color: #f5f8f5;
        }

        .summary-table {
            page-break-inside: avoid;
        }

        .summary-table td {
            width: 25%;
            border: 1px solid #d6ddd7;
            padding: 12px 9px;
            vertical-align: top;
            background-color: #f8faf8;
        }

        .metric-label {
            color: #536456;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .metric-value {
            font-size: 21px;
            font-weight: bold;
            color: #173f2a;
            margin-top: 5px;
        }

        .metric-unit {
            font-size: 9px;
            color: #536456;
        }

        .highlight-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 7px;
        }

        .highlight-table td {
            width: 50%;
            padding: 13px;
            border: 1px solid #d6ddd7;
            background-color: #f7f9f7;
            vertical-align: top;
        }

        .highlight-title {
            font-size: 9px;
            font-weight: bold;
            color: #536456;
            text-transform: uppercase;
        }

        .highlight-value {
            font-size: 22px;
            font-weight: bold;
            color: #173f2a;
            margin-top: 5px;
        }

        .alert-high {
            color: #925700;
            font-weight: bold;
        }

        .alert-critical {
            color: #a00020;
            font-weight: bold;
        }

        .alert-normal {
            color: #245c35;
            font-weight: bold;
        }

        .notice {
            margin-top: 24px;
            padding: 13px;
            background-color: #f1f4f1;
            border: 1px solid #cbd5cc;
            font-size: 9px;
            line-height: 1.7;
        }

        .notes-box {
            border: 1px solid #cbd5cc;
            padding: 12px;
            min-height: 80px;
            background-color: #ffffff;
        }

        .signature-table {
            margin-top: 20px;
        }

        .signature-table td {
            width: 50%;
            padding: 12px;
            vertical-align: bottom;
        }

        .signature-line {
            border-bottom: 1px solid #555555;
            height: 35px;
        }

        .signature-label {
            font-size: 9px;
            color: #536456;
            padding-top: 6px;
        }

        .page-break {
            page-break-before: always;
        }

        .section-keep {
            page-break-inside: avoid;
        }

        .empty-message {
            color: #657067;
            font-style: italic;
            padding: 8px 0;
        }

        .footer {
            border-top: 1px solid #cbd5cc;
            margin-top: 28px;
            padding-top: 10px;
            text-align: center;
            font-size: 8px;
            color: #657067;
        }

        .small-text {
            font-size: 9px;
            color: #657067;
        }

        .section-number {
            font-weight: bold;
            color: #173f2a;
        }
    </style>
</head>

<body>

    @php
        $sessionEnd = $session->ended_at ?? now();

        $sessionDurationSeconds = $session->started_at
            ? max(0, $session->started_at->diffInSeconds($sessionEnd))
            : null;

        $sessionHours = $sessionDurationSeconds !== null
            ? intdiv($sessionDurationSeconds, 3600)
            : 0;

        $sessionMinutes = $sessionDurationSeconds !== null
            ? intdiv($sessionDurationSeconds % 3600, 60)
            : 0;

        $sessionSeconds = $sessionDurationSeconds !== null
            ? $sessionDurationSeconds % 60
            : 0;

        $formattedSessionDuration = $sessionDurationSeconds !== null
            ? "{$sessionHours}h {$sessionMinutes}m {$sessionSeconds}s"
            : 'N/A';
    @endphp

    {{-- PROFESSIONAL HEADER --}}
    <div class="header">
        <div class="brand">SMARTSTEP</div>

        <div class="subtitle">
            SMART SHOE GAIT MONITORING AND REHABILITATION SYSTEM
        </div>

        <div class="report-title">
            CLINICAL GAIT SESSION REPORT
        </div>

        <div class="report-date">
            Report generated: {{ now()->format('d F Y, h:i A') }}
        </div>
    </div>

    {{-- 1. PATIENT INFORMATION --}}
    <div class="section-keep">
        <h2>1. Patient and Session Information</h2>

        <table class="info-table">
            <tr>
                <td>Patient Name</td>
                <td>{{ $session->patient->name ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td>Patient Code</td>
                <td>{{ $session->patient->code ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td>Session Identification</td>
                <td>#{{ $session->id }}</td>
            </tr>
            <tr>
                <td>Session Type</td>
                <td>{{ $session->type ?? 'General gait monitoring' }}</td>
            </tr>
            <tr>
                <td>Session Status</td>
                <td><strong>{{ $session->ended_at ? 'COMPLETED' : 'ACTIVE' }}</strong></td>
            </tr>
            <tr>
                <td>Total Session Duration</td>
                <td><strong>{{ $formattedSessionDuration }}</strong></td>
            </tr>
            <tr>
                <td>Start Date and Time</td>
                <td>{{ $session->started_at?->format('d F Y, h:i:s A') ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td>End Date and Time</td>
                <td>{{ $session->ended_at?->format('d F Y, h:i:s A') ?? 'Not ended' }}</td>
            </tr>
            <tr>
                <td>Left Smart Shoe</td>
                <td>{{ $session->leftDevice->serial ?? 'Not assigned' }}</td>
            </tr>
            <tr>
                <td>Right Smart Shoe</td>
                <td>{{ $session->rightDevice->serial ?? 'Not assigned' }}</td>
            </tr>
        </table>
    </div>

    {{-- 2. SUMMARY --}}
    <h2>2. Overall Session Summary</h2>

    <table class="summary-table">
        <tr>
            <td>
                <div class="metric-label">Sensor Readings</div>
                <div class="metric-value">{{ $summary['total_readings'] }}</div>
            </td>
            <td>
                <div class="metric-label">Total Steps</div>
                <div class="metric-value">{{ $summary['total_steps'] }}</div>
            </td>
            <td>
                <div class="metric-label">Heel Strikes</div>
                <div class="metric-value">{{ $summary['heel_strikes'] }}</div>
            </td>
            <td>
                <div class="metric-label">Toe-Off Events</div>
                <div class="metric-value">{{ $summary['toe_offs'] }}</div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="metric-label">FOG Episodes</div>
                <div class="metric-value">{{ $summary['fog_events'] }}</div>
            </td>
            <td>
                <div class="metric-label">Suspected Falls</div>
                <div class="metric-value">{{ $summary['suspected_falls'] }}</div>
            </td>
            <td>
                <div class="metric-label">Average Heart Rate</div>
                <div class="metric-value">{{ $summary['average_heart_rate'] }}</div>
                <div class="metric-unit">BPM</div>
            </td>
            <td>
                <div class="metric-label">Average Temperature</div>
                <div class="metric-value">{{ $summary['average_temperature'] }}</div>
                <div class="metric-unit">°C</div>
            </td>
        </tr>
    </table>

    {{-- 3. GAIT PERFORMANCE --}}
    <h2>3. Gait Performance Analysis</h2>

    <table class="data-table">
        <thead>
            <tr>
                <th>Gait Parameter</th>
                <th>Recorded Result</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Total Steps</td>
                <td>{{ $summary['total_steps'] }}</td>
            </tr>
            <tr>
                <td>Heel Strike Events</td>
                <td>{{ $summary['heel_strikes'] }}</td>
            </tr>
            <tr>
                <td>Toe-Off Events</td>
                <td>{{ $summary['toe_offs'] }}</td>
            </tr>
            <tr>
                <td>Average Stance Duration</td>
                <td>
                    {{ $summary['average_stance_duration'] !== null
                        ? number_format($summary['average_stance_duration'], 2) . ' ms'
                        : 'N/A' }}
                </td>
            </tr>
        </tbody>
    </table>

    {{-- 4. PRESSURE ANALYSIS --}}
    <h2>4. Plantar Foot Pressure Analysis</h2>

    <table class="data-table">
        <thead>
            <tr>
                <th>Sensor Position</th>
                <th>Average Pressure Reading</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Heel</td>
                <td>{{ $summary['average_heel_pressure'] }}</td>
            </tr>
            <tr>
                <td>Big Toe</td>
                <td>{{ $summary['average_toe_pressure'] }}</td>
            </tr>
            <tr>
                <td>First Metatarsal</td>
                <td>{{ $summary['average_met1_pressure'] }}</td>
            </tr>
            <tr>
                <td>Fifth Metatarsal</td>
                <td>{{ $summary['average_met5_pressure'] }}</td>
            </tr>
        </tbody>
    </table>

    {{-- 5. FOG ANALYSIS --}}
    <h2>5. Freezing of Gait Analysis</h2>

    <table class="highlight-table">
        <tr>
            <td>
                <div class="highlight-title">Total FOG Episodes</div>
                <div class="highlight-value">{{ $fogAnalysis['total_episodes'] }}</div>
            </td>
            <td>
                <div class="highlight-title">Average Episode Duration</div>
                <div class="highlight-value">
                    {{ $fogAnalysis['average_duration'] !== null
                        ? number_format($fogAnalysis['average_duration'] / 1000, 2)
                        : 'N/A' }}
                </div>
                <div class="metric-unit">Seconds</div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="highlight-title">Longest Episode</div>
                <div class="highlight-value">
                    {{ $fogAnalysis['longest_duration'] !== null
                        ? number_format($fogAnalysis['longest_duration'] / 1000, 2)
                        : 'N/A' }}
                </div>
                <div class="metric-unit">Seconds</div>
            </td>
            <td>
                <div class="highlight-title">Total FOG Duration</div>
                <div class="highlight-value">
                    {{ number_format($fogAnalysis['episodes']->sum('duration_ms') / 1000, 2) }}
                </div>
                <div class="metric-unit">Seconds</div>
            </td>
        </tr>
    </table>

    <h3>FOG Episode History</h3>

    @if($fogAnalysis['episodes']->count())
        <table class="data-table">
            <thead>
                <tr>
                    <th>Episode Number</th>
                    <th>Date and Time</th>
                    <th>Duration</th>
                </tr>
            </thead>
            <tbody>
                @foreach($fogAnalysis['episodes'] as $index => $event)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $event->started_at?->format('d F Y, h:i:s A') ?? 'N/A' }}</td>
                        <td>
                            {{ $event->duration_ms !== null
                                ? number_format($event->duration_ms / 1000, 2) . ' seconds'
                                : 'Not recorded' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="empty-message">No FOG episodes were recorded during this session.</p>
    @endif

    {{-- 6. FALL ANALYSIS --}}
    <h2>6. Suspected Fall Detection History</h2>

    <table class="highlight-table">
        <tr>
            <td>
                <div class="highlight-title">Total Suspected Fall Events</div>
                <div class="highlight-value">{{ $fallAnalysis['total_falls'] }}</div>
            </td>
        </tr>
    </table>

    @if($fallAnalysis['events']->count())
        <table class="data-table">
            <thead>
                <tr>
                    <th>Event</th>
                    <th>Date and Time</th>
                    <th>Duration</th>
                </tr>
            </thead>
            <tbody>
                @foreach($fallAnalysis['events'] as $index => $event)
                    <tr>
                        <td>Suspected Fall {{ $index + 1 }}</td>
                        <td>{{ $event->started_at?->format('d F Y, h:i:s A') ?? 'N/A' }}</td>
                        <td>
                            {{ $event->duration_ms !== null
                                ? $event->duration_ms . ' ms'
                                : 'N/A' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="empty-message">No suspected fall events were recorded during this session.</p>
    @endif

    {{-- 7. ALERT HISTORY --}}
    <h2>7. Alert and Safety Event Summary</h2>

    <table class="summary-table">
        <tr>
            <td>
                <div class="metric-label">Total Alerts</div>
                <div class="metric-value">{{ $alertSummary['total'] }}</div>
            </td>
            <td>
                <div class="metric-label">High Severity</div>
                <div class="metric-value">{{ $alertSummary['high'] }}</div>
            </td>
            <td>
                <div class="metric-label">Critical Severity</div>
                <div class="metric-value">{{ $alertSummary['critical'] }}</div>
            </td>
        </tr>
    </table>

    @if($alertSummary['alerts']->count())
        <table class="data-table">
            <thead>
                <tr>
                    <th>Alert Type</th>
                    <th>Severity</th>
                    <th>Message</th>
                    <th>Date and Time</th>
                </tr>
            </thead>
            <tbody>
                @foreach($alertSummary['alerts'] as $alert)
                    <tr>
                        <td>{{ strtoupper(str_replace('_', ' ', $alert->type)) }}</td>
                        <td>
                            @if($alert->severity === 'critical')
                                <span class="alert-critical">CRITICAL</span>
                            @elseif($alert->severity === 'high')
                                <span class="alert-high">HIGH</span>
                            @else
                                <span class="alert-normal">
                                    {{ strtoupper($alert->severity ?? 'N/A') }}
                                </span>
                            @endif
                        </td>
                        <td>{{ $alert->message ?? 'N/A' }}</td>
                        <td>{{ $alert->created_at?->format('d F Y, h:i:s A') ?? 'N/A' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="empty-message">No alerts were recorded during this session.</p>
    @endif

    {{-- 8. COMPLETE GAIT EVENT HISTORY --}}
    <div class="page-break">
        <h2>8. Complete Gait Event History</h2>

        @if($events->count())
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 32%;">Gait Event</th>
                        <th style="width: 43%;">Date and Time</th>
                        <th style="width: 25%;">Duration (ms)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($events as $event)
                        <tr>
                            <td>{{ strtoupper(str_replace('_', ' ', $event->type)) }}</td>
                            <td>{{ $event->started_at?->format('d F Y, h:i:s A') ?? 'N/A' }}</td>
                            <td>{{ $event->duration_ms !== null ? $event->duration_ms : 'N/A' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty-message">No gait events were recorded.</p>
        @endif
    </div>

    {{-- 9. CLINICIAN NOTES --}}
    <h2>9. Clinician Notes and Observations</h2>

    <div class="notes-box">
        {{ $session->notes ?: 'No clinician notes have been added to this session.' }}
    </div>

    {{-- 10. REVIEW AND SIGNATURE --}}
    <h2>10. Clinical Review and Approval</h2>

    <table class="signature-table">
        <tr>
            <td>
                <div class="signature-line"></div>
                <div class="signature-label">Clinician Full Name</div>
            </td>
            <td>
                <div class="signature-line"></div>
                <div class="signature-label">Clinician Signature</div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="signature-line"></div>
                <div class="signature-label">Review Date</div>
            </td>
            <td>
                <div class="signature-line"></div>
                <div class="signature-label">Institution / Department</div>
            </td>
        </tr>
    </table>

    {{-- DISCLAIMER --}}
    <div class="notice">
        <strong>IMPORTANT CLINICAL NOTICE</strong><br><br>

        This report presents data collected by the SMARTSTEP smart shoe
        gait monitoring and rehabilitation system.

        Recorded measurements and detection events are intended for
        rehabilitation monitoring and demonstration purposes.

        Simulated readings and detection events are not clinically
        validated measurements. SMARTSTEP is not a standalone diagnostic
        device. Clinical interpretation and decisions must be made by
        qualified healthcare professionals.
    </div>

    {{-- FOOTER --}}
    <div class="footer">
        <strong>SMARTSTEP</strong><br>
        Smart Shoe Gait Monitoring and Rehabilitation System<br>
        This report was generated electronically by the SMARTSTEP application.
    </div>

</body>
</html>
