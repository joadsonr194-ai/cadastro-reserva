<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
$pdo = db();
if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
    http_response_code(403); exit('A configuração inicial já foi concluída. Por segurança, exclua setup.php do servidor.');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm'] ?? '');
    if (!preg_match('/^[a-zA-Z0-9._-]{4,40}$/', $username)) $error = 'O usuário deve ter de 4 a 40 caracteres: letras, números, ponto, hífen ou sublinhado.';
    elseif (strlen($password) < 12) $error = 'A senha precisa ter pelo menos 12 caracteres.';
    elseif ($password !== $confirm) $error = 'As senhas não conferem.';
    else {
        $stmt = $pdo->prepare('INSERT INTO users(username,password_hash) VALUES(?,?)');
        $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
        flash('Administrador criado. Faça login para começar.', 'success');
        redirect('index.php?page=login');
    }
}
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Configuração inicial</title><link rel="stylesheet" href="assets/css/style.css"></head><body><div class="color-line"></div><main class="container narrow"><section class="panel login-panel"><h1>Configuração inicial</h1><p>Crie o usuário administrador do Portal Cadastro Reserva.</p><?php if($error): ?><div class="flash error"><?=e($error)?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>Usuário<input name="username" required minlength="4" maxlength="40" autocomplete="username"></label><label>Senha (mínimo de 12 caracteres)<input type="password" name="password" required minlength="12" autocomplete="new-password"></label><label>Confirme a senha<input type="password" name="confirm" required minlength="12" autocomplete="new-password"></label><button class="button" type="submit">CRIAR ADMINISTRADOR</button></form><p class="muted small">Após criar a conta, remova o arquivo setup.php do servidor.</p></section></main></body></html>
