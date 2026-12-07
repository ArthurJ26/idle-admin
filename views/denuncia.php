<?php $s = normStatus($d['status'] ?? null); ?>
<p><a href="index.php?p=denuncias">← Denúncias</a></p>
<div class="head"><h1>Denúncia <span class="tag <?= h($s) ?>"><?= h(STATUS_DENUNCIA[$s]) ?></span></h1></div>
<section class="card">
  <dl>
    <dt>Motivo</dt><dd><?= h($d['motivo'] ?? '') ?></dd>
    <dt>Data</dt><dd><?= h(ts($d['timestamp'] ?? 0)) ?></dd>
    <dt>Denunciante</dt><dd><?= h($d['denuncianteNome'] ?? '—') ?></dd>
    <dt>Denunciado</dt><dd><?= h($d['autorNome'] ?? '—') ?></dd>
    <dt>Jogo</dt><dd><?= h($d['jogoNome'] ?? '—') ?></dd>
    <dt>Publicação</dt><dd class="quote"><?= nl2br(h($d['avaliacaoTexto'] ?? '(sem texto)')) ?></dd>
    <?php if (!empty($d['resolucao'])): ?><dt>Resolução</dt><dd><?= h($d['resolucao']) ?></dd><?php endif; ?>
  </dl>
</section>
<?php if (in_array($s, ['pendente', 'em_analise'], true)): ?>
<section class="card">
  <h2>Ações</h2>
  <?php if ($s === 'pendente'): ?>
    <form method="post" class="inline"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="acao" value="aceitar"><button>Aceitar para análise</button></form>
  <?php endif; ?>
  <form method="post" class="inline" onsubmit="return confirm('Arquivar como improcedente?')"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="acao" value="arquivar"><button class="ghost">Arquivar (improcedente)</button></form>
  <hr>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="acao" value="encerrar">
    <h3>Encerrar como procedente</h3>
    <label>Penalidade ao denunciado
      <select name="penalidade"><option value="nenhuma">Nenhuma</option><option value="suspensao">Suspensão</option><option value="banimento">Banimento</option></select></label>
    <label>Dias (suspensão) <input type="number" name="dias" value="7" min="1" max="365"></label>
    <label>Motivo registrado <input name="motivo" maxlength="200" placeholder="<?= h('Denúncia: ' . ($d['motivo'] ?? '')) ?>"></label>
    <label class="chk"><input type="checkbox" name="remover_post" value="1"> Remover a publicação denunciada</label>
    <button onclick="return confirm('Confirmar encerramento e penalidade?')">Encerrar denúncia</button>
  </form>
</section>
<?php endif; ?>
