<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function fp_current_admin(): ?array
{
    fp_start_session();
    return $_SESSION['fp_admin'] ?? null;
}

function fp_require_admin(): array
{
    $admin = fp_current_admin();
    if (!$admin) {
        header('Location: login.php');
        exit;
    }
    return $admin;
}
