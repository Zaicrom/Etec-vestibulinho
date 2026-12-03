<?php
require_once __DIR__ . '/includes/funcoes.php';

$materia = $_GET['materia'] ?? '';
if ($materia !== '' && !in_array($materia, MATERIAS, true)) {
    $materia = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido()) {
        flash('erro', 'Sessão expirada. Tente de novo.');
        redirecionar('perguntas.php');
    }
    $mat   = $_POST['materia'] ?? '';
    $texto = trim($_POST['texto'] ?? '');
    $autor = usuario() ? usuario()['nome'] : trim($_POST['autor'] ?? '');
    $autor = $autor !== '' ? mb_substr($autor, 0, 80) : 'Anônimo';

    if (!in_array($mat, MATERIAS, true)) {
        flash('erro', 'Escolha uma matéria para a sua pergunta.');
    } elseif (mb_strlen($texto) < 10 || mb_strlen($texto) > 1000) {
        flash('erro', 'A pergunta precisa ter entre 10 e 1000 caracteres.');
    } else {
        $ins = db()->prepare('INSERT INTO perguntas (materia, autor, texto) VALUES (?, ?, ?)');
        $ins->execute([$mat, $autor, $texto]);
        flash('ok', 'Pergunta enviada. Um veterano vai responder assim que possível.');
        redirecionar('pergunta.php?id=' . db()->lastInsertId());
    }
    redirecionar('perguntas.php' . ($materia ? '?materia=' . urlencode($materia) : ''));
}

$sql = 'SELECT p.*, (SELECT COUNT(*) FROM respostas r WHERE r.pergunta_id = p.id) AS total_respostas
        FROM perguntas p';
$params = [];
if ($materia !== '') {
    $sql .= ' WHERE p.materia = ?';
    $params[] = $materia;
}
$sql .= ' ORDER BY p.criado_em DESC LIMIT 30';
$st = db()->prepare($sql);
$st->execute($params);
$perguntas = $st->fetchAll();

$titulo = 'Perguntas e respostas';
$pagina = 'perguntas';
require __DIR__ . '/includes/header.php';
?>
<div class="container">
  <nav class="materias" aria-label="Filtrar por matéria">
    <a href="<?= url('perguntas.php') ?>" class="<?= $materia === '' ? 'ativo' : '' ?>">Todas</a>
    <?php foreach (MATERIAS as $m): ?>
      <a href="<?= url('perguntas.php?materia=' . urlencode($m)) ?>" class="<?= $materia === $m ? 'ativo' : '' ?>"><?= e($m) ?></a>
    <?php endforeach; ?>
  </nav>

  <div class="layout-qa layout-unico">
    <section class="cartao">
      <h1>Perguntas e respostas<?= $materia ? ': ' . e($materia) : '' ?></h1>
      <?php if (!eh_veterano()): ?>
        <p class="pequeno">Quer responder às perguntas? <a href="<?= url('login.php') ?>">Entre com o login</a>.</p>
      <?php endif; ?>

      <details class="nova-pergunta" <?= $_SERVER['REQUEST_METHOD'] === 'POST' ? 'open' : '' ?>>
        <summary class="botao botao-escuro">Faça sua pergunta</summary>
        <form method="post" class="formulario">
          <?= csrf_campo() ?>
          <?php if (!usuario()): ?>
            <label for="autor">Seu nome (opcional)</label>
            <input id="autor" name="autor" maxlength="80">
          <?php endif; ?>
          <label for="materia">Matéria</label>
          <select id="materia" name="materia" required>
            <option value="">Escolha…</option>
            <?php foreach (MATERIAS as $m): ?>
              <option value="<?= e($m) ?>" <?= $m === $materia ? 'selected' : '' ?>><?= e($m) ?></option>
            <?php endforeach; ?>
          </select>
          <label for="texto">Sua pergunta</label>
          <textarea id="texto" name="texto" rows="4" maxlength="1000" required></textarea>
          <button class="botao botao-escuro" type="submit">Enviar pergunta</button>
        </form>
      </details>

      <?php if (!$perguntas): ?>
        <p class="vazio">Nenhuma pergunta por aqui ainda. Faça a primeira.</p>
      <?php endif; ?>

      <?php foreach ($perguntas as $q): ?>
        <article class="pergunta">
          <p class="meta">
            <strong><?= e($q['autor']) ?></strong>
            <span class="etiqueta"><?= e($q['materia']) ?></span>
            <?= e(tempo_atras($q['criado_em'])) ?>
            <?php if ((int)$q['total_respostas'] === 0): ?><span class="etiqueta etiqueta-aberta">Sem resposta</span><?php endif; ?>
          </p>
          <p class="pergunta-texto"><a href="<?= url('pergunta.php?id=' . (int)$q['id']) ?>"><?= e(resumo($q['texto'], 220)) ?></a></p>
          <p class="pergunta-rodape">
            <span class="meta"><?= (int)$q['total_respostas'] ?> resposta(s)</span>
            <a class="botao botao-contorno" href="<?= url('pergunta.php?id=' . (int)$q['id'] . '#responder') ?>"><?= eh_veterano() ? 'Responder' : 'Ver respostas' ?></a>
          </p>
        </article>
      <?php endforeach; ?>
    </section>

  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
