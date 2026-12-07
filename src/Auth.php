<?php
declare(strict_types=1);

/**
 * Login do administrador: e-mail/senha no Firebase Auth (REST) +
 * autorização pela coleção "admins/{uid}" (campo ativo=true), que só a
 * conta de serviço consegue escrever (veja firestore.rules.sugerido).
 */
class Auth
{
    public static function login(string $email, string $senha): bool
    {
        // Freio simples contra tentativa em massa
        $_SESSION['tentativas'] = ($_SESSION['tentativas'] ?? 0) + 1;
        if ($_SESSION['tentativas'] > 5) { usleep(1_500_000); }

        [, $out] = Http::request('POST',
            'https://identitytoolkit.googleapis.com/v1/accounts:signInWithPassword?key=' . urlencode((string)cfg('web_api_key')),
            ['Content-Type: application/json'],
            json_encode(['email' => $email, 'password' => $senha, 'returnSecureToken' => true]));
        $r = json_decode($out, true);
        if (empty($r['localId'])) return false;

        $admin = db()->get('admins/' . $r['localId']);
        if (!$admin || empty($admin['ativo'])) return false;

        session_regenerate_id(true);
        $_SESSION['admin'] = ['uid' => $r['localId'], 'email' => $email,
            'nome' => $admin['nome'] ?? $email, 'nivel' => $admin['nivelAcesso'] ?? 'moderador'];
        $_SESSION['tentativas'] = 0;
        return true;
    }

    public static function exigir(): array
    {
        if (empty($_SESSION['admin'])) redirect('index.php?p=login');
        return $_SESSION['admin'];
    }

    public static function logout(): void { $_SESSION = []; session_destroy(); }
}
