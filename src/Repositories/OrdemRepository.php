<?php
// src/Repositories/OrdemRepository.php

class OrdemRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    // Gera o próximo número do ano (OS-2026-0001). Deve ser chamado dentro de uma transação.
    public function proximoNumero(int $ano): string
    {
        // Cria a linha do ano, se ainda não existir
        $this->pdo->prepare(
            'INSERT INTO contadores_os (ano, ultimo_numero) VALUES (:ano, 0)
             ON DUPLICATE KEY UPDATE ano = ano'
        )->execute([':ano' => $ano]);

        // O UPDATE trava a linha até o commit, então duas aberturas simultâneas não recebem o mesmo número
        $this->pdo->prepare(
            'UPDATE contadores_os SET ultimo_numero = ultimo_numero + 1 WHERE ano = :ano'
        )->execute([':ano' => $ano]);

        $stmt = $this->pdo->prepare('SELECT ultimo_numero FROM contadores_os WHERE ano = :ano');
        $stmt->execute([':ano' => $ano]);

        return sprintf('OS-%d-%04d', $ano, (int) $stmt->fetchColumn());
    }

    public function criar(array $dados): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO ordens_servico
                (numero, caminhao_id, aberta_por, km_entrada, relato_cliente, data_previsao, valor_total)
             VALUES
                (:numero, :caminhao_id, :aberta_por, :km_entrada, :relato_cliente, :data_previsao, :valor_total)'
        );

        $stmt->execute([
            ':numero'         => $dados['numero'],
            ':caminhao_id'    => $dados['caminhao_id'],
            ':aberta_por'     => $dados['aberta_por'],
            ':km_entrada'     => $dados['km_entrada'],
            ':relato_cliente' => $dados['relato_cliente'],
            ':data_previsao'  => $dados['data_previsao'],
            ':valor_total'    => $dados['valor_total'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function criarItens(int $osId, array $itens): void
    {
        // O subtotal não é gravado: o próprio MySQL calcula (coluna gerada)
        $stmt = $this->pdo->prepare(
            'INSERT INTO itens_os (os_id, tipo, descricao, quantidade, valor_unitario)
             VALUES (:os_id, :tipo, :descricao, :quantidade, :valor_unitario)'
        );

        foreach ($itens as $item) {
            $stmt->execute([
                ':os_id'          => $osId,
                ':tipo'           => $item['tipo'],
                ':descricao'      => $item['descricao'],
                ':quantidade'     => $item['quantidade'],
                ':valor_unitario' => $item['valor_unitario'],
            ]);
        }
    }

    public function registrarHistorico(int $osId, string $numero, string $acao, array $detalhes): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO historico_os (os_id, os_numero, acao, detalhes)
             VALUES (:os_id, :os_numero, :acao, :detalhes)'
        );

        $stmt->execute([
            ':os_id'    => $osId,
            ':os_numero' => $numero,
            ':acao'     => $acao,
            ':detalhes' => json_encode($detalhes, JSON_UNESCAPED_UNICODE),
        ]);
    }
}