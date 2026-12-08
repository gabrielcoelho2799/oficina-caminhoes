<?php
// src/Core/Auth.php
// Controle de sessão e de acesso: login obrigatório e perfis.

class Auth
{
    // Inicia a sessão com cookies seguros. Deve ser chamada antes de usar $_SESSION.
    public static function iniciarSessao(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'httponly' => true,                       // o JavaScript não consegue ler o cookie
                'samesite' => 'Lax',                      // envia o cookie em navegações normais entre páginas do site
                'secure'   => !empty($_SERVER['HTTPS']),  // true quando o site estiver em HTTPS
            ]);
            session_start();
        }
    }

    // Devolve o usuário logado ou null
    public static function usuario(): ?array
    {
        self::iniciarSessao();
        return $_SESSION['usuario'] ?? null;
    }

    // Bloqueia o endpoint se não houver login
    public static function exigirLogin(): array
    {
        $usuario = self::usuario();
        if ($usuario === null) {
            Response::erro('Não autenticado. Faça login para continuar.', 401);
        }
        return $usuario;
    }

    // Bloqueia o endpoint se o perfil do usuário não estiver na lista permitida
    public static function exigirPerfil(string ...$perfis): array
    {
        $usuario = self::exigirLogin();
        if (!in_array($usuario['perfil'], $perfis, true)) {
            Response::erro('Você não tem permissão para esta operação.', 403);
        }
        return $usuario;
    }

    // Encerra a sessão
    public static function encerrar(): void
    {
        self::iniciarSessao();
        $_SESSION = [];
        session_destroy();
    }
}