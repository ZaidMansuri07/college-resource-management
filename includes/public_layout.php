<?php
/**
 * Layout for pages shown before sign-in (forgot / reset password).
 * Usage: public_page_start('Title'); ...form...; public_page_end();
 */
function public_page_start($title) {
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · <?= e(setting('college_name', 'College Resource Management')) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Schibsted+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body class="login-body">
<div class="login">
    <section class="login-board">
        <span class="brand-mark">CR</span>
        <h1><?= e(setting('college_name', 'College Resource Management')) ?></h1>
        <p>For your security, password reset links are issued by the college admin and work only once.</p>
    </section>
    <section class="login-form">
    <?php
}

function public_page_end() {
    ?>
    </section>
</div>
</body>
</html>
    <?php
}
