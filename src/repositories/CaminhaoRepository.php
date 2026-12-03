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

    public function criar(array $dados): int
    {
        $sql = 'INSERT INTO caminhoes (placa, marca, modelo, ano_fabricacao, cliente_nome, cliente_telefone)
                VALUES (:placa, :marca, :modelo, :ano_fabricacao, :cliente_nome, :cliente_telefone)';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':placa'            => $dados['placa'],
            ':marca'            => $dados['marca'],
            ':modelo'           => $dados['modelo'],
            ':ano_fabricacao'   => $dados['ano_fabricacao'],
            ':cliente_nome'     => $dados['cliente_nome'],
            ':cliente_telefone' => $dados['cliente_telefone'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }
    
    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, placa FROM caminhoes WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->fetch() ?: null;
    }
}

    