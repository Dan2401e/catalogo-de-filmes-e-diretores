<?php
require_once dirname(__DIR__) . '/config/funcoes.php';
require_once dirname(__DIR__) . '/config/autenticacao.php';

auth_restore_remembered_session();

if (empty($_SESSION['usuario_id'])) {
    mensagem('erro', 'Faça login para acessar o sistema.');
    redirecionar('login.php');
}
