<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
$pdo = db();
$page = $_GET['page'] ?? 'home';
$categories = ['Notícia', 'Convocação', 'Comunicado', 'Transparência'];

if ($page === 'logout') {
    $_SESSION = [];
    session_destroy();
    redirect('index.php');
}
if ($page === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([trim((string)($_POST['username'] ?? ''))]);
    $user = $stmt->fetch();
    if ($user && password_verify((string)($_POST['password'] ?? ''), $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        redirect('index.php?page=admin');
    }
    flash('Usuário ou senha incorretos.', 'error');
    redirect('index.php?page=login');
}

if ($page === 'admin') {
    require_login();
    $posts = $pdo->query('SELECT * FROM posts ORDER BY created_at DESC')->fetchAll();
    $docs = $pdo->query('SELECT * FROM documents ORDER BY created_at DESC')->fetchAll();
}
if ($page === 'save-post' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login(); verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $title = trim((string)($_POST['title'] ?? ''));
    $category = trim((string)($_POST['category'] ?? 'Notícia'));
    $summary = trim((string)($_POST['summary'] ?? ''));
    $body = trim((string)($_POST['body'] ?? ''));
    $source = trim((string)($_POST['source_url'] ?? ''));
    $status = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
    if ($title === '' || !in_array($category, $categories, true)) {
        flash('Informe um título e uma categoria válida.', 'error'); redirect('index.php?page=admin');
    }
    if ($source !== '' && !filter_var($source, FILTER_VALIDATE_URL)) {
        flash('O link da fonte precisa ser uma URL válida.', 'error'); redirect('index.php?page=admin');
    }
    $slug = slugify($title) . '-' . bin2hex(random_bytes(3));
    if ($id > 0) {
        $stmt = $pdo->prepare('UPDATE posts SET title=?, slug=?, category=?, summary=?, body=?, source_url=?, status=?, updated_at=CURRENT_TIMESTAMP WHERE id=?');
        $stmt->execute([$title,$slug,$category,$summary,$body,$source,$status,$id]);
        flash('Publicação atualizada.');
    } else {
        $stmt = $pdo->prepare('INSERT INTO posts(title,slug,category,summary,body,source_url,status) VALUES(?,?,?,?,?,?,?)');
        $stmt->execute([$title,$slug,$category,$summary,$body,$source,$status]);
        flash('Publicação criada.');
    }
    redirect('index.php?page=admin');
}
if ($page === 'delete-post' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login(); verify_csrf();
    $pdo->prepare('DELETE FROM posts WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
    flash('Publicação excluída.'); redirect('index.php?page=admin');
}
if ($page === 'upload-doc' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login(); verify_csrf();
    try {
        $title = trim((string)($_POST['title'] ?? ''));
        if ($title === '') throw new RuntimeException('Informe o título do documento.');
        [$filename, $original] = upload_document($_FILES['file'] ?? []);
        $stmt = $pdo->prepare('INSERT INTO documents(title,category,description,filename,original_name) VALUES(?,?,?,?,?)');
        $stmt->execute([$title, trim((string)($_POST['category'] ?? 'Documento')), trim((string)($_POST['description'] ?? '')), $filename, $original]);
        flash('Documento enviado com sucesso.');
    } catch (Throwable $ex) { flash($ex->getMessage(), 'error'); }
    redirect('index.php?page=admin');
}
if ($page === 'delete-doc' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login(); verify_csrf();
    $stmt = $pdo->prepare('SELECT filename FROM documents WHERE id=?');
    $stmt->execute([(int)($_POST['id'] ?? 0)]);
    $doc = $stmt->fetch();
    if ($doc) {
        $path = UPLOAD_DIR . '/' . basename($doc['filename']);
        if (is_file($path)) unlink($path);
        $pdo->prepare('DELETE FROM documents WHERE id=?')->execute([(int)$_POST['id']]);
    }
    flash('Documento excluído.'); redirect('index.php?page=admin');
}

$flash = take_flash();
$editPost = null;
if ($page === 'admin' && isset($_GET['edit'])) {
    require_login();
    $stmt = $pdo->prepare('SELECT * FROM posts WHERE id=?'); $stmt->execute([(int)$_GET['edit']]); $editPost = $stmt->fetch() ?: null;
}
$publicPosts = $pdo->query("SELECT * FROM posts WHERE status='published' ORDER BY created_at DESC LIMIT 30")->fetchAll();
$publicDocs = $pdo->query('SELECT * FROM documents ORDER BY created_at DESC LIMIT 30')->fetchAll();

function header_html(string $title): void { ?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#07552d"><title><?=e($title)?> | Cadastro Reserva Petrolina</title><link rel="stylesheet" href="assets/css/style.css"></head><body>
<div class="color-line"></div><div class="utility"><div class="container utility-inner"><span>INFORMAÇÃO · ACOMPANHAMENTO · TRANSPARÊNCIA</span><span>Petrolina — Pernambuco</span></div></div>
<header><div class="container header-inner"><a class="brand" href="index.php"><img src="assets/img/logo-cadastro-reserva.png" alt="Slogan oficial"><span><b>PORTAL CADASTRO RESERVA</b><small>PETROLINA · PERNAMBUCO</small></span></a><a class="instagram" href="https://www.instagram.com/cadastroreservapetrolina/" target="_blank" rel="noopener">INSTAGRAM @CADASTRORESERVAPETROLINA ↗</a></div></header>
<nav><div class="container nav-inner"><a href="index.php">INÍCIO</a><a href="index.php#noticias">NOTÍCIAS</a><a href="index.php#convocacoes">CONVOCAÇÕES</a><a href="index.php#documentos">DOCUMENTOS</a><a href="index.php#transparencia">TRANSPARÊNCIA</a></div></nav>
<?php }
function footer_html(): void { ?><footer><div class="container footer"><div><b>PORTAL CADASTRO RESERVA DE PETROLINA</b><p>Portal independente de notícias, informações e acompanhamento.</p></div><div><b>REDES E CONTATO</b><p>@cadastroreservapetrolina</p><p>Petrolina · Pernambuco</p></div></div><div class="container copyright">© <?=date('Y')?> Cadastro Reserva de Petrolina. Portal independente.</div></footer></body></html><?php }

if ($page === 'login') {
    header_html('Acesso administrativo'); ?>
    <main class="container narrow"><section class="panel login-panel"><h1>Painel administrativo</h1><p>Entre com seu usuário e senha para gerenciar o portal.</p>
    <?php if ($flash): ?><div class="flash <?=e($flash['type'])?>"><?=e($flash['message'])?></div><?php endif; ?>
    <form method="post" action="index.php?page=login"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>Usuário<input name="username" required autocomplete="username"></label><label>Senha<input type="password" name="password" required autocomplete="current-password"></label><button class="button" type="submit">ENTRAR</button></form>
    <p class="muted"><a href="index.php">← Voltar ao portal</a></p></section></main><?php footer_html(); exit;
}
if ($page === 'admin') {
    require_login(); header_html('Administração'); ?>
    <main class="container admin-main"><div class="admin-title"><div><span class="eyebrow">ÁREA RESTRITA</span><h1>Painel administrativo</h1><p>Olá, <?=e($_SESSION['username'] ?? 'administrador')?>. Gerencie as publicações e os documentos do portal.</p></div><a class="button button-outline" href="index.php?page=logout">SAIR</a></div>
    <?php if ($flash): ?><div class="flash <?=e($flash['type'])?>"><?=e($flash['message'])?></div><?php endif; ?>
    <section class="panel"><h2><?= $editPost ? 'Editar publicação' : 'Nova publicação' ?></h2>
    <form method="post" action="index.php?page=save-post" class="form-grid"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="id" value="<?=e((string)($editPost['id'] ?? 0))?>">
    <label class="wide">Título<input name="title" required maxlength="180" value="<?=e($editPost['title'] ?? '')?>"></label>
    <label>Categoria<select name="category"><?php foreach ($categories as $cat): ?><option <?=($editPost['category'] ?? '')===$cat?'selected':''?>><?=e($cat)?></option><?php endforeach; ?></select></label>
    <label>Status<select name="status"><option value="published" <?=($editPost['status'] ?? 'published')==='published'?'selected':''?>>Publicado</option><option value="draft" <?=($editPost['status'] ?? '')==='draft'?'selected':''?>>Rascunho</option></select></label>
    <label class="wide">Resumo<textarea name="summary" rows="2"><?=e($editPost['summary'] ?? '')?></textarea></label>
    <label class="wide">Conteúdo<textarea name="body" rows="6"><?=e($editPost['body'] ?? '')?></textarea></label>
    <label class="wide">Link da fonte oficial (opcional)<input type="url" name="source_url" placeholder="https://..." value="<?=e($editPost['source_url'] ?? '')?>"></label>
    <div class="wide"><button class="button" type="submit"><?= $editPost ? 'SALVAR ALTERAÇÕES' : 'PUBLICAR CONTEÚDO' ?></button> <?php if ($editPost): ?><a class="button button-muted" href="index.php?page=admin">Cancelar</a><?php endif; ?></div></form></section>
    <section class="panel"><h2>Publicações cadastradas</h2><?php if (!$posts): ?><p class="muted">Nenhuma publicação cadastrada ainda.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>Título</th><th>Categoria</th><th>Status</th><th>Ações</th></tr></thead><tbody><?php foreach($posts as $post): ?><tr><td><?=e($post['title'])?></td><td><?=e($post['category'])?></td><td><?=e($post['status']==='published'?'Publicado':'Rascunho')?></td><td class="actions"><a href="index.php?page=admin&edit=<?=(int)$post['id']?>">Editar</a><form method="post" action="index.php?page=delete-post" onsubmit="return confirm('Excluir esta publicação?')"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="id" value="<?=(int)$post['id']?>"><button class="link-danger">Excluir</button></form></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
    <section class="panel"><h2>Enviar documento</h2><p class="muted">Formatos aceitos: PDF, JPG, PNG e WEBP. Limite: 12 MB por arquivo.</p><form method="post" enctype="multipart/form-data" action="index.php?page=upload-doc" class="form-grid"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>Título<input name="title" required></label><label>Categoria<input name="category" value="Edital / Documento"></label><label class="wide">Descrição<textarea name="description" rows="2"></textarea></label><label class="wide">Arquivo<input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.webp" required></label><div class="wide"><button class="button" type="submit">ENVIAR DOCUMENTO</button></div></form>
    <?php if ($docs): ?><h3>Documentos enviados</h3><div class="table-wrap"><table><thead><tr><th>Documento</th><th>Arquivo</th><th>Ação</th></tr></thead><tbody><?php foreach($docs as $doc): ?><tr><td><?=e($doc['title'])?></td><td><?=e($doc['original_name'])?></td><td><form method="post" action="index.php?page=delete-doc" onsubmit="return confirm('Excluir este documento?')"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="id" value="<?=(int)$doc['id']?>"><button class="link-danger">Excluir</button></form></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
    <p class="muted small">Dica de segurança: use uma senha forte, mantenha o PHP atualizado e faça backup periódico da pasta storage e dos uploads.</p></main><?php footer_html(); exit;
}

header_html('Início'); ?>
<main class="container">
<section class="hero"><div><span class="eyebrow">PORTAL DE INFORMAÇÃO INDEPENDENTE</span><h1>O Cadastro Reserva em pauta. Informação para acompanhar cada etapa.</h1><p>Notícias, convocações, documentos e atualizações reunidos em um só lugar para facilitar a consulta dos candidatos.</p><a class="button" href="#noticias">ACOMPANHE AS ATUALIZAÇÕES</a></div><aside><b>Informação acessível e organizada</b><p>Consulte conteúdos por assunto e acompanhe as publicações relacionadas ao Cadastro Reserva de Petrolina.</p></aside></section>
<section id="noticias" class="section"><div class="section-title"><h2>Últimas notícias e atualizações</h2><small>PUBLICAÇÕES RECENTES</small></div>
<?php if (!$publicPosts): ?><div class="panel"><p>As notícias e atualizações serão publicadas aqui. Volte em breve para acompanhar as novidades.</p></div><?php else: ?><div class="cards"><?php foreach($publicPosts as $post): ?><article><div class="stripe"></div><div class="cardbody"><span class="tag"><?=e($post['category'])?></span><h3><?=e($post['title'])?></h3><?php if ($post['summary']): ?><p><?=nl2br(e($post['summary']))?></p><?php endif; ?><?php if ($post['body']): ?><details><summary>Leia mais</summary><p><?=nl2br(e($post['body']))?></p></details><?php endif; ?><?php if ($post['source_url']): ?><a class="text-link" href="<?=e($post['source_url'])?>" target="_blank" rel="noopener">CONSULTAR FONTE ↗</a><?php endif; ?><small class="date"><?=e(date('d/m/Y', strtotime($post['created_at'])))?></small></div></article><?php endforeach; ?></div><?php endif; ?></section>
<section id="convocacoes" class="section"><div class="section-title"><h2>Convocações</h2></div><div class="panel"><p>As publicações classificadas como “Convocação” aparecem automaticamente na área de notícias. Consulte também os documentos relacionados abaixo.</p></div></section>
<section id="documentos" class="section"><div class="section-title"><h2>Central de documentos</h2></div><?php if (!$publicDocs): ?><div class="panel"><p>Os documentos oficiais e arquivos de consulta serão disponibilizados nesta área.</p></div><?php else: ?><div class="document-list"><?php foreach($publicDocs as $doc): ?><div class="document-item"><div><b><?=e($doc['title'])?></b><p><?=e($doc['description'])?></p><small><?=e($doc['category'])?> · <?=e($doc['original_name'])?></small></div><a class="button button-small" href="uploads/<?=rawurlencode($doc['filename'])?>" target="_blank" rel="noopener">ABRIR ARQUIVO</a></div><?php endforeach; ?></div><?php endif; ?></section>
<section id="transparencia" class="section"><div class="section-title"><h2>Transparência e acompanhamento</h2></div><div class="panel"><h3>Fontes identificadas, informação responsável</h3><p>Este portal é independente. As publicações devem distinguir notícias, análises e opiniões de documentos oficiais. Sempre que possível, os conteúdos serão acompanhados de links para as fontes originais.</p></div></section>
<div class="notice"><b>Nota de transparência:</b> Este portal é independente e não representa a Prefeitura de Petrolina nem a Secretaria Municipal de Educação. Atos, prazos e convocações devem ser confirmados nos canais oficiais.</div>
</main><?php footer_html(); ?>
