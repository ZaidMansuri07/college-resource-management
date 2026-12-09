<?php
// Expects $pageTitle to be set and require_role() to have run.
$hdrUser = current_user();
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'Dashboard') ?> · <?= e(setting('college_name', 'College Resource Management')) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Schibsted+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<script>try{if(localStorage.getItem("crm-theme")==="dark"){document.documentElement.setAttribute("data-theme","dark");}}catch(e){}</script>
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>
<div class="app">
<?php require_once __DIR__ . '/sidebar.php'; render_sidebar(); ?>
<div class="main">
<header class="topbar">
    <button type="button" class="menu-btn" id="menuToggle" aria-label="Toggle menu">Menu</button>
    <h1><?= e($pageTitle ?? '') ?></h1>
    <?= notification_bell() ?>
    <button type="button" class="btn btn-sm theme-btn" id="themeToggle" aria-label="Switch light or dark mode">Dark</button>
    <div class="who"><strong><?= e($hdrUser['name']) ?></strong><small><?= e(ucfirst($hdrUser['role'])) ?></small></div>
</header>
<main class="content">
<?php show_flash(); ?>
