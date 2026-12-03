<?php
require_once __DIR__ . '/includes/funcoes.php';

if (usuario()) {
    redirecionar('perguntas.php');
}

$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido()) {
        $erro = 'Sessão expirada. Tente de novo.';
    } else {
        $login = trim($_POST['login'] ?? '');
        $senha = $_POST['senha'] ?? '';
        $st = db()->prepare('SELECT * FROM usuarios WHERE login = ?');
        $st->execute([$login]);
        $u = $st->fetch();

        if ($u && password_verify($senha, $u['senha_hash'])) {
            session_regenerate_id(true);
            $_SESSION['usuario'] = ['id' => (int)$u['id'], 'nome' => $u['nome'], 'papel' => $u['papel']];
            flash('ok', 'Bem-vindo(a), ' . $u['nome'] . '!');
            redirecionar('perguntas.php');
        }
        $erro = 'ID ou senha incorretos.';
    }
}

$titulo = 'Entrar';
$pagina = 'login';
require __DIR__ . '/includes/header.php';
?>
<div class="container estreito">
  <h1>Entrar</h1>
  <p class="intro">O login é só para quem responde às perguntas e gerencia as provas. Para consultar provas e perguntar, não precisa de login.</p>

  <?php if ($erro): ?><div class="aviso aviso-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>

  <form method="post" class="formulario">
    <?= csrf_campo() ?>
    <label for="login">ID de acesso</label>
    <input id="login" name="login" value="<?= e($_POST['login'] ?? '') ?>" required autocomplete="username">
    <label for="senha">Senha</label>
    <input id="senha" type="password" name="senha" required autocomplete="current-password">
    <button class="botao botao-escuro" type="submit">Entrar</button>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
