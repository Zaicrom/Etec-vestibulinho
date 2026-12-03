<?php
require_once __DIR__ . '/../includes/funcoes.php';
exigir_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido()) {
        flash('erro', 'Sessão expirada. Tente de novo.');
        redirecionar('admin/trocar-senha.php');
    }
    $atual = $_POST['atual'] ?? '';
    $nova  = $_POST['nova'] ?? '';
    $conf  = $_POST['confirmar'] ?? '';

    $st = db()->prepare('SELECT senha_hash FROM usuarios WHERE id = ?');
    $st->execute([usuario()['id']]);
    $hash = $st->fetchColumn();

    if (!$hash || !password_verify($atual, $hash)) {
        flash('erro', 'A senha atual está incorreta.');
    } elseif (strlen($nova) < 8) {
        flash('erro', 'A nova senha precisa ter pelo menos 8 caracteres.');
    } elseif ($nova !== $conf) {
        flash('erro', 'A confirmação não é igual à nova senha.');
    } else {
        $up = db()->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?');
        $up->execute([password_hash($nova, PASSWORD_DEFAULT), usuario()['id']]);
        flash('ok', 'Senha alterada.');
    }
    redirecionar('admin/trocar-senha.php');
}

$titulo = 'Trocar senha';
$pagina = 'senha';
require __DIR__ . '/../includes/header.php';
?>
<div class="container estreito">
  <h1>Trocar senha</h1>
  <form method="post" class="formulario">
    <?= csrf_campo() ?>
    <label for="atual">Senha atual</label>
    <input id="atual" type="password" name="atual" required autocomplete="current-password">
    <label for="nova">Nova senha (mínimo 8 caracteres)</label>
    <input id="nova" type="password" name="nova" required autocomplete="new-password">
    <label for="confirmar">Repita a nova senha</label>
    <input id="confirmar" type="password" name="confirmar" required autocomplete="new-password">
    <button class="botao botao-escuro" type="submit">Salvar nova senha</button>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
