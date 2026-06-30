<?php

require_once __DIR__ . '/includes/auth.php';

// Arquivo inicial do projeto.
// Quem estiver logado vai direto para o dashboard do proprio perfil.
if (estaLogado()) {
    if (precisaAlterarSenha()) {
        redirecionar('alterar_senha.php');
    }

    redirecionar(paginaInicialPorPerfil(usuarioLogado()['perfil']));
}

// Visitantes sem sessao sao enviados para a tela de login.
redirecionar('login.php');
