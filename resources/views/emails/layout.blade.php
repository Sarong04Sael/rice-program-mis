<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: Arial, sans-serif;
            background-color: #f3f4f6;
            color: #1f2937;
            padding: 30px 15px;
        }
        .wrapper {
            max-width: 600px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .header {
            background-color: #14532d;
            padding: 25px 30px;
            text-align: center;
        }
        .header h1 {
            color: #ffffff;
            font-size: 20px;
            letter-spacing: 0.5px;
        }
        .header p {
            color: #86efac;
            font-size: 12px;
            margin-top: 4px;
        }
        .body {
            padding: 30px;
        }
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 16px;
        }
        .badge-warning { background: #fef9c3; color: #a16207; }
        .badge-success { background: #dcfce7; color: #15803d; }
        .badge-info    { background: #dbeafe; color: #1d4ed8; }
        .badge-general { background: #f3f4f6; color: #374151; }
        h2 {
            font-size: 18px;
            color: #14532d;
            margin-bottom: 10px;
        }
        p {
            font-size: 14px;
            color: #4b5563;
            line-height: 1.6;
            margin-bottom: 10px;
        }
        .info-box {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 8px;
            padding: 16px;
            margin: 16px 0;
        }
        .info-box table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-box td {
            padding: 5px 0;
            font-size: 13px;
        }
        .info-box td:first-child {
            color: #6b7280;
            width: 140px;
            font-weight: bold;
        }
        .info-box td:last-child {
            color: #1f2937;
        }
        .btn {
            display: inline-block;
            padding: 10px 24px;
            background-color: #15803d;
            color: #ffffff !important;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: bold;
            margin-top: 16px;
        }
        .footer {
            background: #f9fafb;
            border-top: 1px solid #e5e7eb;
            padding: 16px 30px;
            text-align: center;
        }
        .footer p {
            font-size: 11px;
            color: #9ca3af;
            margin: 2px 0;
        }
    </style>
</head>
<body>
<div class="wrapper">

    {{-- Header --}}
    <div class="header">
        <h1>Rice Program MIS</h1>
        <p>Department of Agriculture — Carmen, Bohol</p>
    </div>

    {{-- Body Content --}}
    <div class="body">
        @yield('content')
    </div>

    {{-- Footer --}}
    <div class="footer">
        <p>This is an automated email from Rice Program MIS.</p>
        <p>Department of Agriculture — Carmen, Bohol &copy;
            {{ date('Y') }}</p>
        <p style="margin-top:6px; color:#d1d5db">
            Please do not reply to this email.
        </p>
    </div>

</div>
</body>
</html>