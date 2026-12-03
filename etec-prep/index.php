<?php
require_once __DIR__ . '/includes/funcoes.php';

$provas = db()->query('SELECT * FROM provas ORDER BY ano DESC LIMIT 5')->fetchAll();
$perguntas = db()->query(
    'SELECT p.*, (SELECT COUNT(*) FROM respostas r WHERE r.pergunta_id = p.id) AS total_respostas
     FROM perguntas p ORDER BY p.criado_em DESC LIMIT 5'
)->fetchAll();

$titulo = 'Início';
$pagina = 'inicio';
require __DIR__ . '/includes/header.php';
?>
<section class="faixa faixa-grande">
  <div class="container">
    <h1>Veja como foi a prova antes de fazer a sua.</h1>
    <p class="faixa-texto">Provas anteriores da Etec, comentários de quem já passou por elas e respostas de veteranos para as suas dúvidas.</p>
    <div class="acoes">
      <a class="botao botao-escuro" href="<?= url('provas.php') ?>">Ver provas anteriores</a>
      <a class="botao botao-claro" href="<?= url('perguntas.php') ?>">Fazer uma pergunta</a>
    </div>
  </div>
</section>

<div class="container duas-colunas">
  <section>
    <h2>Provas mais recentes</h2>
    <?php if (!$provas): ?>
      <p class="vazio">Nenhuma prova cadastrada ainda. Volte em breve.</p>
    <?php else: ?>
      <ul class="lista-simples">
        <?php foreach ($provas as $p): ?>
          <li><a href="<?= url('prova.php?id=' . (int)$p['id']) ?>"><?= e(rotulo_prova($p)) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <a class="link-mais" href="<?= url('provas.php') ?>">Ver todas as provas</a>
    <?php endif; ?>
  </section>

  <section>
    <h2>Últimas perguntas</h2>
    <?php if (!$perguntas): ?>
      <p class="vazio">Ninguém perguntou nada ainda. Seja a primeira pessoa!</p>
    <?php else: ?>
      <ul class="lista-simples">
        <?php foreach ($perguntas as $q): ?>
          <li>
            <a href="<?= url('pergunta.php?id=' . (int)$q['id']) ?>"><?= e(resumo($q['texto'], 90)) ?></a>
            <span class="meta"><?= e($q['materia']) ?>, <?= (int)$q['total_respostas'] ?> resposta(s)</span>
          </li>
        <?php endforeach; ?>
      </ul>
      <a class="link-mais" href="<?= url('perguntas.php') ?>">Ver todas as perguntas</a>
    <?php endif; ?>
  </section>
</div>

<section class="container como-funciona">
  <h2>Como funciona</h2>
  <dl>
    <dt>Quem vai fazer a prova</dt>
    <dd>Consulta as provas e os gabaritos, lê os comentários e pergunta o que quiser, sem precisar de login.</dd>
    <dt>Quem já fez a prova</dt>
    <dd>Entra com o login de veterano para responder perguntas e ajudar quem está chegando agora.</dd>
  </dl>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
