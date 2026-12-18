<?php
$page = $_GET['page'] ?? 'home';
$user = current_user();
$notice = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(page_title($page)) ?> · ConnectSphere</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
  <a class="brand" href="index.php">Connect<span>Sphere</span></a>
  <nav>
    <?php if ($user): ?>
      <a href="index.php">Home</a>
      <a href="index.php?page=search">Find people</a>
      <a href="index.php?page=friends">Friends</a>
      <a href="index.php?page=groups">Groups</a>
      <a href="index.php?page=profile&id=<?= (int)$user['user_id'] ?>">My profile</a>
      <form class="inline" method="post" action="index.php">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="logout">
        <button class="link-button" type="submit">Log out</button>
      </form>
    <?php else: ?>
      <a href="index.php?page=login">Log in</a>
      <a class="nav-cta" href="index.php?page=register">Join now</a>
    <?php endif; ?>
  </nav>
</header>
<main class="container">
<?php if ($notice): ?><div class="alert <?= e($notice['type']) ?>"><?= e($notice['message']) ?></div><?php endif; ?>
