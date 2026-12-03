<?php
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const MATERIAS = ['Português', 'Matemática', 'Ciências', 'História', 'Geografia', 'Inglês', 'Outras'];

/* ---------- Básicos ---------- */
function e($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function url(string $caminho = ''): string
{
    return BASE_URL . '/' . ltrim($caminho, '/');
}

function redirecionar(string $caminho): void
{
    header('Location: ' . url($caminho));
    exit;
}

function flash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'][] = [$tipo, $mensagem];
}

function pegar_flash(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Login e permissões ---------- */
function usuario(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function eh_veterano(): bool
{
    $u = usuario();
    return $u !== null && in_array($u['papel'], ['veterano', 'admin'], true);
}

function eh_admin(): bool
{
    $u = usuario();
    return $u !== null && $u['papel'] === 'admin';
}

function exigir_login(): void
{
    if (usuario() === null) {
        flash('erro', 'Entre com o seu login especial para continuar.');
        redirecionar('login.php');
    }
}

function exigir_admin(): void
{
    exigir_login();
    if (!eh_admin()) {
        http_response_code(403);
        exit('Acesso negado: esta área é só para administradores.');
    }
}

/* ---------- Proteção de formulários (CSRF) ---------- */
function csrf_campo(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function csrf_valido(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
}

/* ---------- Texto e datas ---------- */
function tempo_atras(string $data): string
{
    $d = time() - strtotime($data);
    if ($d < 60)      return 'agora há pouco';
    if ($d < 3600)    return 'há ' . floor($d / 60) . ' min';
    if ($d < 86400)   return 'há ' . floor($d / 3600) . ' h';
    if ($d < 2592000) return 'há ' . floor($d / 86400) . ' dias';
    return date('d/m/Y', strtotime($data));
}

function resumo(string $texto, int $max = 180): string
{
    return mb_strlen($texto) > $max ? mb_substr($texto, 0, $max) . '…' : $texto;
}

function texto_com_quebras(string $texto): string
{
    return nl2br(e($texto));
}

/* ---------- Provas ---------- */
function rotulo_prova(array $p): string
{
    return '1º semestre de ' . $p['ano'];
}

function link_arquivo(string $valor): string
{
    return preg_match('#^https?://#i', $valor) ? $valor : url('uploads/' . $valor);
}

function salvar_pdf(string $campo): ?string
{
    if (empty($_FILES[$campo]['name']) || $_FILES[$campo]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($_FILES[$campo]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Não foi possível enviar o arquivo. Tente de novo.');
    }
    if ($_FILES[$campo]['size'] > 10 * 1024 * 1024) {
        throw new RuntimeException('O PDF deve ter no máximo 10 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES[$campo]['tmp_name']);
    if ($mime !== 'application/pdf') {
        throw new RuntimeException('Envie apenas arquivos em PDF.');
    }
    $dir = __DIR__ . '/../uploads';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $nome = bin2hex(random_bytes(8)) . '.pdf';
    if (!move_uploaded_file($_FILES[$campo]['tmp_name'], $dir . '/' . $nome)) {
        throw new RuntimeException('Não foi possível salvar o arquivo no servidor.');
    }
    return $nome;
}

function apagar_arquivo_local(?string $valor): void
{
    if ($valor && !preg_match('#^https?://#i', $valor)) {
        $caminho = __DIR__ . '/../uploads/' . basename($valor);
        if (is_file($caminho)) {
            unlink($caminho);
        }
    }
}
