<?php
require_once __DIR__ . '/includes/auth.php';

$statement = auth_pdo()->prepare('SELECT usuario, email, criado_em FROM usuarios WHERE id = ? LIMIT 1');
$statement->execute([(int) $_SESSION['usuario_id']]);
$perfil = $statement->fetch();
if (!$perfil) {
    http_response_code(404);
    exit('Perfil não encontrado.');
}

$pageTitle = 'Perfil';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-heading">
    <div><p class="eyebrow">SUA CONTA</p><h1>Perfil</h1><p class="muted">Informações da sua conta CineCatalog.</p></div>
</div>
<section class="panel profile-card">
    <div class="profile-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $perfil['usuario'], 0, 1, 'UTF-8'), 'UTF-8')) ?></div>
    <dl>
        <div><dt>Usuário</dt><dd><?= e((string) $perfil['usuario']) ?></dd></div>
        <div><dt>E-mail</dt><dd><?= e((string) ($perfil['email'] ?: 'Não informado')) ?></dd></div>
        <div><dt>Membro desde</dt><dd><?= e(date('d/m/Y', strtotime((string) $perfil['criado_em']))) ?></dd></div>
    </dl>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
