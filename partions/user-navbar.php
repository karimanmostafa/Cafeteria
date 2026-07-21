<?php
// partial موحّد للصفحات اللي مالهاش sidebar خاص بيها (my-order, forget-password,
// verify-code, reset-password) - بنفس منطق التصميم في home.php/user.php:
// Home + My Orders بس، والاسم/الصورة بتوصل لصفحة البروفايل.
$base = $config['base_url'] ?? '/';
$userName = $_SESSION['user']['name'] ?? 'Guest';
?>
<nav class="navbar navbar-expand-lg mb-4" style="background-color:#0D530E;">
  <div class="container-fluid">
    <a class="navbar-brand text-white fw-bold" href="<?= $base ?>home"><i class="fa-solid fa-mug-hot"></i> Cafeteria</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#userNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="userNav">
      <ul class="navbar-nav ms-auto gap-2 align-items-lg-center">
        <li class="nav-item"><a class="nav-link text-white" href="<?= $base ?>home">Home</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="<?= $base ?>my-order">My Orders</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="<?= $base ?>logout">Logout</a></li>
      </ul>
      <?php if (isset($_SESSION['user']['id'])): ?>
      <a href="<?= $base ?>user" class="text-white fw-bold text-decoration-none ms-lg-3 mt-2 mt-lg-0">
        <i class="fa-solid fa-user-circle"></i> <?= htmlspecialchars($userName) ?>
      </a>
      <?php endif; ?>
    </div>
  </div>
</nav>
