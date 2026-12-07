<!doctype html>
<html lang="pt-BR"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>idle. — Painel administrativo</title>
<link rel="stylesheet" href="style.css">
</head><body>
<?php if ($admin): $atual = $_GET['p'] ?? 'dashboard'; ?>
<aside class="side">
  <div class="brand">idle<span>.</span> <small>admin</small></div>
  <nav>
    <a href="index.php" class="<?= $atual === 'dashboard' ? 'on' : '' ?>">Visão geral</a>
    <a href="index.php?p=denuncias" class="<?= in_array($atual, ['denuncias', 'denuncia']) ? 'on' : '' ?>">Denúncias</a>
    <a href="index.php?p=usuarios" class="<?= $atual === 'usuarios' ? 'on' : '' ?>">Usuários</a>
  </nav>
  <form method="post" action="index.php?p=logout" class="who">
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
    <div><?= h($admin['nome']) ?><br><small><?= h($admin['nivel']) ?></small></div>
    <button class="ghost">Sair</button>
  </form>
</aside>
<?php endif; ?>
<main class="<?= $admin ? 'with-side' : 'center' ?>">
  <?php if ($flash): ?><div class="flash <?= h($flash[1]) ?>"><?= h($flash[0]) ?></div><?php endif; ?>
  <?= $content ?>
</main>
</body></html>
