<div class="head"><h1>Denúncias</h1>
  <form method="get"><input type="hidden" name="p" value="denuncias">
    <select name="status" onchange="this.form.submit()"><option value="">Todos os status</option>
      <?php foreach (STATUS_DENUNCIA as $k => $l): ?><option value="<?= $k ?>" <?= $filtro === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
    </select></form>
</div>
<table class="card"><thead><tr><th>Data</th><th>Motivo</th><th>Denunciado</th><th>Denunciante</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($lista as $d): $s = normStatus($d['status'] ?? null); ?>
  <tr><td><?= h(ts($d['timestamp'] ?? 0)) ?></td><td><?= h($d['motivo'] ?? '') ?></td>
    <td><?= h($d['autorNome'] ?? '—') ?></td><td><?= h($d['denuncianteNome'] ?? '—') ?></td>
    <td><span class="tag <?= h($s) ?>"><?= h(STATUS_DENUNCIA[$s]) ?></span></td>
    <td><a href="index.php?p=denuncia&id=<?= h(urlencode($d['id'])) ?>">Abrir</a></td></tr>
<?php endforeach; if (!$lista): ?><tr><td colspan="6" class="muted">Nenhuma denúncia.</td></tr><?php endif; ?>
</tbody></table>
