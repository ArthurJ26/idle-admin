<div class="head"><h1>Visão geral</h1>
  <form method="get"><select name="dias" onchange="this.form.submit()">
    <?php foreach ([7, 30, 90] as $d): ?><option value="<?= $d ?>" <?= $m['periodo'] === $d ? 'selected' : '' ?>>Últimos <?= $d ?> dias</option><?php endforeach; ?>
  </select></form>
</div>
<div class="grid">
  <div class="stat"><b><?= $m['totalUsuarios'] ?></b><span>Usuários</span></div>
  <div class="stat"><b><?= $m['novosCadastros'] ?></b><span>Novos cadastros (<?= $m['periodo'] ?>d)</span></div>
  <div class="stat"><b><?= $m['usuariosOnline'] ?></b><span>Online agora</span></div>
  <div class="stat warn"><b><?= $m['porStatus']['pendente'] ?></b><span>Denúncias pendentes</span></div>
  <div class="stat"><b><?= $m['denunciasNoPeriodo'] ?></b><span>Denúncias (<?= $m['periodo'] ?>d)</span></div>
  <div class="stat"><b><?= $m['totalAcessos'] ?></b><span>Acessos (<?= $m['periodo'] ?>d)</span></div>
  <div class="stat"><b><?= $m['suspensos'] ?> / <?= $m['banidos'] ?></b><span>Suspensos / banidos</span></div>
</div>
<?php $passo = $m['periodo'] <= 7 ? 1 : ($m['periodo'] <= 30 ? 5 : 15); $fd = fn($k) => date('d/m', strtotime($k)); ?>
<div class="two">
  <section class="card"><h2>Novos cadastros por dia</h2><?= graficoBarras($m['cadastrosPorDia'], 'cadastros', $fd, $passo) ?></section>
  <section class="card"><h2>Acessos por dia</h2><?= graficoBarras($m['acessosPorDia'], 'acessos', $fd, $passo) ?></section>
</div>
<?php if ($m['totalAcessos'] === 0): ?><p class="muted">Ainda não há acessos registrados: eles passam a ser gravados pela versão atual do app.</p><?php endif; ?>
<?php if ($m['amostraLimitada']): ?><p class="muted">Atenção: o período tem mais registros do que o painel carrega (5000); os números são parciais.</p><?php endif; ?>
<div class="two">
  <section class="card"><h2>Denúncias por status</h2>
    <?php $max = max(1, ...array_values($m['porStatus'])); foreach ($m['porStatus'] as $k => $n): ?>
      <div class="bar"><span><?= h(STATUS_DENUNCIA[$k]) ?></span><i style="width:<?= round($n / $max * 100) ?>%"></i><em><?= $n ?></em></div>
    <?php endforeach; ?>
  </section>
  <section class="card"><h2>Principais motivos</h2>
    <?php if (!$m['porMotivo']) echo '<p class="muted">Sem denúncias ainda.</p>';
      $max = max(1, ...($m['porMotivo'] ? array_values($m['porMotivo']) : [1]));
      foreach (array_slice($m['porMotivo'], 0, 6, true) as $k => $n): ?>
      <div class="bar"><span><?= h($k) ?></span><i style="width:<?= round($n / $max * 100) ?>%"></i><em><?= $n ?></em></div>
    <?php endforeach; ?>
  </section>
</div>
<p><a class="btn" href="index.php?p=export_denuncias">Exportar denúncias (CSV)</a>
   <a class="btn ghost" href="index.php?p=export_metricas&dias=<?= (int)$m['periodo'] ?>">Exportar métricas (CSV)</a></p>
