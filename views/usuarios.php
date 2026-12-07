<div class="head"><h1>Usuários</h1>
  <form method="get" class="row"><input type="hidden" name="p" value="usuarios">
    <input name="q" value="<?= h($q) ?>" placeholder="Buscar nome ou e-mail"><button>Buscar</button>
    <a class="btn ghost" href="index.php?p=usuarios&export=csv&q=<?= h(urlencode($q)) ?>">CSV</a></form>
</div>
<table class="card"><thead><tr><th></th><th>Nome</th><th>E-mail</th><th>Conta</th><th>Denúncias</th><th>Ações</th></tr></thead><tbody>
<?php foreach ($lista as $u): $st = $u['statusConta'] ?? 'ativo';
  if ($st === 'suspenso' && ($u['suspensoAte'] ?? 0) && $u['suspensoAte'] < time() * 1000) $st = 'ativo'; // suspensão expirada
  $on = ($pres[$u['id']]['state'] ?? '') === 'online'; ?>
  <tr><td><span class="dot <?= $on ? 'on' : '' ?>" title="<?= $on ? 'online' : 'offline' ?>"></span></td>
    <td><?= h($u['nome'] ?? '—') ?></td><td><?= h($u['email'] ?? '') ?></td>
    <td><span class="tag <?= h($st) ?>"><?= h(ucfirst($st)) ?></span><?php if ($st === 'suspenso'): ?> <small>até <?= h(ts($u['suspensoAte'] ?? 0)) ?></small><?php endif; ?></td>
    <td><?= (int)($contagem[$u['id']] ?? 0) ?></td>
    <td>
      <form method="post" action="index.php?p=usuario_acao" class="inline" onsubmit="return acao(this)">
        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="uid" value="<?= h($u['id']) ?>">
        <input type="hidden" name="motivo"><input type="hidden" name="dias" value="7">
        <?php if ($st === 'ativo'): ?>
          <button name="acao" value="suspender" class="ghost">Suspender</button>
          <button name="acao" value="banir" class="danger">Banir</button>
        <?php else: ?><button name="acao" value="reativar">Reativar</button><?php endif; ?>
      </form></td></tr>
<?php endforeach; if (!$lista): ?><tr><td colspan="6" class="muted">Nenhum usuário.</td></tr><?php endif; ?>
</tbody></table>
<script>
function acao(f){
  var a=document.activeElement.value;
  var m=prompt('Motivo ('+a+'):','');
  if(m===null) return false;
  f.motivo.value=m;
  if(a==='suspender'){var d=prompt('Dias de suspensão:','7'); if(d===null) return false; f.dias.value=d;}
  return true;
}
</script>
