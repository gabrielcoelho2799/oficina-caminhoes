<?php
// src/Services/AuthService.php

class AuthService
{
    private UsuarioRepository $usuarios;

    public function __construct()
    {
        $this->usuarios = new UsuarioRepository();
    }

    // Confere e-mail e senha. Em caso de sucesso, grava o usuário na sessão.
    public function login(string $email, string $senha): array
    {
        $usuario = $this->usuarios->buscarPorEmail($email);

        // A mensagem é a mesma para e-mail inexistente e senha errada, para não revelar quais e-mails existem
        if ($usuario === null || !password_verify($senha, $usuario['senha_hash'])) {
            throw new InvalidArgumentException('E-mail ou senha incorretos.');
        }

        if (!(bool) $usuario['ativo']) {
            throw new InvalidArgumentException('Usuário desativado. Procure a administração.');
        }

        // Troca o identificador da sessão. Impede que alguém reaproveite um cookie anterior.
        session_regenerate_id(true);

        $dados = [
            'id'     => (int) $usuario['id'],
            'nome'   => $usuario['nome'],
            'perfil' => $usuario['perfil'],
        ];
        $_SESSION['usuario'] = $dados;

        return $dados;
    }
}