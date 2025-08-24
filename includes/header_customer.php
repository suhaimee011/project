<?php
// includes/header_customer.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="th" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ระบบจองนวด - ศูนย์การเรียนรู้ด้านการแพทย์วิถีไทย</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;700;800&display=swap" rel="stylesheet">
    
    <!-- ** NEW: Flatpickr CSS ** -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    
    <style>
        body {
            font-family: 'Sarabun', sans-serif;
            background-color: #f8f8f8;
        }
        .primary-bg { background-color: #ea689e; }
        .primary-text { color: #ea689e; }
        .primary-border { border-color: #ea689e; }

        /* Custom styles for Flatpickr */
        .flatpickr-calendar {
            font-family: 'Sarabun', sans-serif;
            box-shadow: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            border: 1px solid #e5e7eb;
            border-radius: 0.75rem;
        }
        .flatpickr-day.selected, .flatpickr-day.startRange, .flatpickr-day.endRange {
            background: #ea689e;
            border-color: #ea689e;
        }
        .flatpickr-day:hover {
            background: #fce7f3;
        }
        .flatpickr-months .flatpickr-month {
            color: rgba(234, 104, 158, 0.9);
            fill: rgba(234, 104, 158, 0.9);
        }
    </style>
</head>
<body>
<!-- ** NEW: Flatpickr JS (place before closing body is better, but here is fine too) ** -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<!-- Optional: Thai language for Flatpickr -->
<script src="https://npmcdn.com/flatpickr/dist/l10n/th.js"></script>