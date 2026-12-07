<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/dominio.php';

function render(string $view, array $v = []): never
{
    extract($v);
    $admin = $_SESSION['admin'] ?? null;
    $flash = flash();
    ob_start();
    require __DIR__ . "/../views/$view.php";
    $content = ob_get_clean();
    require __DIR__ . '/../views/layout.php';
    exit;
}

$p = $_GET['p'] ?? 'dashboard';
$post = $_SERVER['REQUEST_METHOD'] === 'POST';

try {
    if ($p === 'login') {
        if ($post) {
            csrf_check();
            if (Auth::login(trim($_POST['email'] ?? ''), $_POST['senha'] ?? '')) redirect('index.php');
            flash('E-mail/senha inválidos ou conta sem permissão de administrador.', 'erro');
            redirect('index.php?p=login');
        }
        render('login');
    }
    if ($p === 'logout') { if ($post) { csrf_check(); Auth::logout(); } redirect('index.php?p=login'); }

    $admin = Auth::exigir();

    switch ($p) {
        case 'dashboard':
            $dias = (int)($_GET['dias'] ?? 30); if (!in_array($dias, [7, 30, 90], true)) $dias = 30;
            render('dashboard', ['m' => calcularMetricas($dias)]);

        case 'denuncias':
            $filtro = $_GET['status'] ?? '';
            $todas = db()->query('denuncias', [], 'timestamp', true, 500);
            if ($filtro !== '') $todas = array_values(array_filter($todas, fn($d) => normStatus($d['status'] ?? null) === $filtro));
            render('denuncias', ['lista' => $todas, 'filtro' => $filtro]);

        case 'denuncia':
            $id = preg_replace('/[^A-Za-z0-9]/', '', $_GET['id'] ?? '');
            $d = $id ? db()->get("denuncias/$id") : null;
            if (!$d) { flash('Denúncia não encontrada.', 'erro'); redirect('index.php?p=denuncias'); }
            if ($post) {
                csrf_check();
                $acao = $_POST['acao'] ?? '';
                $agora = (int)(microtime(true) * 1000);
                if ($acao === 'aceitar') {
                    db()->update("denuncias/$id", ['status' => 'em_analise', 'adminId' => $admin['uid'], 'atualizadoEm' => $agora]);
                    flash('Denúncia aceita para análise.');
                } elseif ($acao === 'arquivar') {
                    db()->update("denuncias/$id", ['status' => 'arquivada', 'adminId' => $admin['uid'], 'atualizadoEm' => $agora]);
                    flash('Denúncia arquivada (improcedente).');
                } elseif ($acao === 'encerrar') {
                    $tipo = $_POST['penalidade'] ?? 'nenhuma';
                    $dias = max(1, min(365, (int)($_POST['dias'] ?? 7)));
                    $motivo = trim($_POST['motivo'] ?? '') ?: ('Denúncia: ' . ($d['motivo'] ?? ''));
                    if (!empty($_POST['remover_post']) && !empty($d['avaliacaoId']))
                        db()->delete('avaliacoes/' . preg_replace('/[^A-Za-z0-9]/', '', $d['avaliacaoId']));
                    if (in_array($tipo, ['suspensao', 'banimento'], true) && !empty($d['autorId']))
                        aplicarPenalidade($admin, $d['autorId'], $tipo, $motivo, $dias, $id);
                    db()->update("denuncias/$id", ['status' => 'encerrada', 'adminId' => $admin['uid'], 'atualizadoEm' => $agora,
                        'resolucao' => $tipo . (!empty($_POST['remover_post']) ? '+post_removido' : '')]);
                    flash('Denúncia encerrada.');
                }
                redirect('index.php?p=denuncia&id=' . $id);
            }
            render('denuncia', ['d' => $d]);

        case 'usuarios':
            $q = mb_strtolower(trim($_GET['q'] ?? ''));
            $us = db()->query('usuarios', [], null, true, 500);
            $contagem = [];
            foreach (db()->query('denuncias', [], null, true, 1000) as $d)
                if (!empty($d['autorId'])) $contagem[$d['autorId']] = ($contagem[$d['autorId']] ?? 0) + 1;
            $pres = db()->presenca();
            if ($q !== '') $us = array_values(array_filter($us, fn($u) =>
                str_contains(mb_strtolower(($u['nome'] ?? '') . ' ' . ($u['email'] ?? '')), $q)));
            if (($_GET['export'] ?? '') === 'csv') {
                enviarCsv('usuarios.csv', ['uid', 'nome', 'email', 'statusConta', 'denuncias'],
                    array_map(fn($u) => [$u['id'], $u['nome'] ?? '', $u['email'] ?? '', $u['statusConta'] ?? 'ativo',
                        $contagem[$u['id']] ?? 0], $us));
            }
            render('usuarios', ['lista' => $us, 'contagem' => $contagem, 'pres' => $pres, 'q' => $q]);

        case 'usuario_acao':
            if (!$post) redirect('index.php?p=usuarios');
            csrf_check();
            $uid = preg_replace('/[^A-Za-z0-9]/', '', $_POST['uid'] ?? '');
            $acao = $_POST['acao'] ?? '';
            $motivo = trim($_POST['motivo'] ?? '') ?: 'Ação administrativa';
            if ($acao === 'suspender') aplicarPenalidade($admin, $uid, 'suspensao', $motivo, max(1, min(365, (int)($_POST['dias'] ?? 7))));
            elseif ($acao === 'banir') aplicarPenalidade($admin, $uid, 'banimento', $motivo);
            elseif ($acao === 'reativar') aplicarPenalidade($admin, $uid, 'reativacao', $motivo);
            flash('Ação aplicada.');
            redirect('index.php?p=usuarios');

        case 'export_metricas':
            $dias = (int)($_GET['dias'] ?? 30); if (!in_array($dias, [7, 30, 90], true)) $dias = 30;
            $m = calcularMetricas($dias);
            $rows = [];
            foreach ($m['cadastrosPorDia'] as $d => $n)
                $rows[] = [date('d/m/Y', strtotime($d)), $n, $m['acessosPorDia'][$d], $m['unicosPorDia'][$d]];
            enviarCsv("metricas_{$dias}d.csv", ['data', 'novos_cadastros', 'acessos', 'usuarios_unicos'], $rows);

        case 'export_denuncias':
            $rows = db()->query('denuncias', [], 'timestamp', true, 1000);
            enviarCsv('denuncias.csv', ['id', 'data', 'status', 'motivo', 'denunciante', 'denunciado', 'jogo', 'texto'],
                array_map(fn($d) => [$d['id'], ts($d['timestamp'] ?? 0), normStatus($d['status'] ?? null), $d['motivo'] ?? '',
                    $d['denuncianteNome'] ?? '', $d['autorNome'] ?? '', $d['jogoNome'] ?? '', $d['avaliacaoTexto'] ?? ''], $rows));

        default: redirect('index.php');
    }
} catch (Throwable $e) {
    error_log('[idle_admin] ' . $e->getMessage());
    http_response_code(500);
    render('erro', ['msg' => $e->getMessage()]);
}
