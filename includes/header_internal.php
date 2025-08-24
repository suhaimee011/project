<?php
// includes/header_internal.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="th" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - ศูนย์การแพทย์วิถีไทย</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        
    <style>
        body {
            font-family: 'Sarabun', sans-serif;
        }
        .primary-bg { background-color: #ea689e; }
        .primary-text { color: #ea689e; }
        .primary-border { border-color: #ea689e; }
    </style>
</head>
<!-- This body tag uses flex to accommodate the sidebar layout -->
<body class="flex h-screen bg-gray-100">