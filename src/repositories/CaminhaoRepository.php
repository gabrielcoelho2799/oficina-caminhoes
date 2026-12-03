<?php
// src/Repositories/CaminhaoRepository.php

class CaminhaoRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function listar(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, placa, marca, modelo, ano_fabricacao, cliente_nome, cliente_telefone
             FROM caminhoes
             ORDER BY placa'
        );

        return $stmt->fetchAll();
    }
}