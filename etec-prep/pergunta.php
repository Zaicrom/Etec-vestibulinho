<?php
require_once __DIR__ . '/includes/funcoes.php';

$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT * FROM perguntas WHERE id = ?');
$st->execute([$id]);
$pergunta = $st->fetch();
if (!$pergunta) {
    http_response_code(404);
    exit('Pergunta não encontrada.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido()) {
        flash('erro', 'Sessão expirada. Tente de novo.');
        redirecionar('pergunta.php?id=' . $id);
    }
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'responder') {
        if (!eh_veterano()) {
            exigir_login();
        }
        $texto = trim($_POST['texto'] ?? '');
        if (mb_strlen($texto) < 5 || mb_strlen($texto) > 2000) {
            flash('erro', 'A resposta precisa ter entre 5 e 2000 caracteres.');
        } else {
            $ins = db()->prepare('INSERT INTO respostas (pergunta_id, usuario_id, texto) VALUES (?, ?, ?)');
            $ins->execute([$id, usuario()['id'], $texto]);
            flash('ok', 'Resposta publicada. Obrigado por ajudar!');
        }
        redirecionar('pergunta.php?id=' . $id . '#respostas');
    }

    if ($acao === 'excluir_pergunta' && eh_admin()) {
        $del = db()->prepare('DELETE FROM perguntas WHERE id = ?');
        $del->execute([$id]);
        flash('ok', 'Pergunta removida.');
        redirecionar('perguntas.php');
    }

    if ($acao === 'excluir_resposta' && eh_admin()) {
        $del = db()->prepare('DELETE FROM respostas WHERE id = ? AND pergunta_id = ?');
        $del->execute([(int)($_POST['resposta_id'] ?? 0), $id]);
        flash('ok', 'Resposta removida.');
        redirecionar('pergunta.php?id=' . $id . '#respostas');
    }
    redirecionar('pergunta.php?id=' . $id);
}

$st = db()->prepare(
    'SELECT r.*, u.nome, u.ano_prova, u.papel
     FROM respostas r JOIN usuarios u ON u.id = r.usuario_id
     WHERE r.pergunta_id = ? ORDER BY r.criado_em ASC'
);
$st->execute([$id]);
$respostas = $st->fetchAll();

$titulo = 'Pergunta de ' . $pergunta['materia'];
$pagina = 'perguntas';
require __DIR__ . '/includes/header.php';
?>
<div class="container estreito">
  <p><a href="<?= url('perguntas.php?materia=' . urlencode($pergunta['materia'])) ?>">Voltar para perguntas de <?= e($pergunta['materia']) ?></a></p>

  <article class="cartao">
    <p class="meta">
      <strong><?= e($pergunta['autor']) ?></strong>
      <span class="etiqueta"><?= e($pergunta['materia']) ?></span>
      <?= e(tempo_atras($pergunta['criado_em'])) ?>
    </p>
    <p class="pergunta-destaque"><?= texto_com_quebras($pergunta['texto']) ?></p>
    <?php if (eh_admin()): ?>
      <form method="post" onsubmit="return confirm('Remover esta pergunta e todas as respostas?');">
        <?= csrf_campo() ?>
        <input type="hidden" name="acao" value="excluir_pergunta">
        <button class="botao-texto" type="submit">Remover pergunta</button>
      </form>
    <?php endif; ?>
  </article>

  <section id="respostas">
    <h2><?= count($respostas) ?> resposta(s)</h2>
    <?php if (!$respostas): ?>
      <p class="vazio">Esta pergunta ainda não foi respondida. Um veterano vai ver em breve.</p>
    <?php endif; ?>

    <?php foreach ($respostas as $r): ?>
      <article class="resposta">
        <p class="meta">
          <strong><?= e($r['nome']) ?></strong>
          <span class="etiqueta etiqueta-veterano"><?= $r['papel'] === 'admin' ? 'Equipe' : 'Veterano' ?><?= $r['ano_prova'] ? ', prova de ' . (int)$r['ano_prova'] : '' ?></span>
          <?= e(tempo_atras($r['criado_em'])) ?>
        </p>
        <p><?= texto_com_quebras($r['texto']) ?></p>
        <?php if (eh_admin()): ?>
          <form method="post" onsubmit="return confirm('Remover esta resposta?');">
            <?= csrf_campo() ?>
            <input type="hidden" name="acao" value="excluir_resposta">
            <input type="hidden" name="resposta_id" value="<?= (int)$r['id'] ?>">
            <button class="botao-texto" type="submit">Remover resposta</button>
          </form>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </section>

  <section id="responder">
    <?php if (eh_veterano()): ?>
      <h2>Sua resposta</h2>
      <form method="post" class="formulario">
        <?= csrf_campo() ?>
        <input type="hidden" name="acao" value="responder">
        <label for="texto">Conte o que você sabe</label>
        <textarea id="texto" name="texto" rows="5" maxlength="2000" required></textarea>
        <button class="botao botao-escuro" type="submit">Publicar resposta</button>
      </form>
    <?php else: ?>
      <p class="aviso aviso-info">Só veteranos (quem já fez a prova) podem responder.
        <a href="<?= url('login.php') ?>">Entrar</a>.</p>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
