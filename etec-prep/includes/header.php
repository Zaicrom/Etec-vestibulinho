<?php
// Variáveis esperadas antes de incluir: $titulo (string) e $pagina (string)
$titulo = $titulo ?? SITE_NOME;
$pagina = $pagina ?? '';
$u = usuario();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo) ?> | <?= e(SITE_NOME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="<?= url('css/style.css') ?>">
</head>
<body>
<header class="topo">
  <div class="container topo-barra">
    <a class="logo" href="<?= url('index.php') ?>"><?= e(SITE_NOME) ?></a>
    <nav class="menu" aria-label="Principal">
      <a href="<?= url('index.php') ?>" class="<?= $pagina === 'inicio' ? 'ativo' : '' ?>">Início</a>
      <a href="<?= url('provas.php') ?>" class="<?= $pagina === 'provas' ? 'ativo' : '' ?>">Provas e gabaritos</a>
      <a href="<?= url('perguntas.php') ?>" class="<?= $pagina === 'perguntas' ? 'ativo' : '' ?>">Perguntas e respostas</a>
      <?php if (eh_admin()): ?>
        <a href="<?= url('admin/provas.php') ?>" class="<?= $pagina === 'admin' ? 'ativo' : '' ?>">Gerenciar provas</a>
        <a href="<?= url('admin/trocar-senha.php') ?>" class="<?= $pagina === 'senha' ? 'ativo' : '' ?>">Trocar senha</a>
      <?php endif; ?>
    </nav>
    <div class="conta">
      <?php if ($u): ?>
        <span class="conta-nome"><?= e($u['nome']) ?></span>
        <a class="botao botao-claro" href="<?= url('sair.php') ?>">Sair</a>
      <?php else: ?>
        <a class="botao botao-escuro" href="<?= url('login.php') ?>">Entrar</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<main>
<?php foreach (pegar_flash() as $f): ?>
  <div class="container"><div class="aviso aviso-<?= e($f[0]) ?>" role="status"><?= e($f[1]) ?></div></div>
<?php endforeach; ?>
