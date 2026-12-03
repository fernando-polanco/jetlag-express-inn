<?php

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Jetlag Express Inn';
$pageStyles = $pageStyles ?? [];
$guestUser = $guestUser ?? AuthGuard::currentActiveUser();
$isGuestLoggedIn = $guestUser !== null && ($guestUser['role'] ?? '') === 'guest';
$avatarPath = $isGuestLoggedIn && !empty($guestUser['avatar_path'])
    ? (string) $guestUser['avatar_path']
    : '';
$hasAvatar = $avatarPath !== '';
?>
<!DOCTYPE html>
<html lang="es" dir="ltr">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> | Jetlag Express Inn</title>
  <link rel="stylesheet" href="<?= e(url('assets/css/variables.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/reset.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
<?php foreach ($pageStyles as $stylesheet) : ?>
  <link rel="stylesheet" href="<?= e(url($stylesheet)) ?>">
<?php endforeach; ?>
  <link rel="stylesheet"
    href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0..1,0">
</head>

<body>

<?php require __DIR__ . '/navbar.php'; ?>
