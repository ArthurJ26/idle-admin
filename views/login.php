<form method="post" class="card login">
  <h1>idle<span>.</span> admin</h1>
  <p class="muted">Acesso restrito a administradores.</p>
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
  <label>E-mail <input type="email" name="email" required autofocus autocomplete="username"></label>
  <label>Senha <input type="password" name="senha" required autocomplete="current-password"></label>
  <button>Entrar</button>
</form>
