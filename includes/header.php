<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ระบบจองนวด - ศูนย์การเรียนรู้ด้านการแพทย์วิถีไทย</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Sarabun', sans-serif;
            background-color: #f8f8f8;
        }
        .sidebar {
            background-color: #ffffff;
            border-right: 1px solid #e5e7eb;
        }
        .main-content {
            background-color: #f8f8f8;
        }
        .primary-bg { background-color: #ea689e; }
        .primary-text { color: #ea689e; }
        .primary-border { border-color: #ea689e; }
    </style>
</head>
<body class="flex h-screen">