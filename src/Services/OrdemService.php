<?php
// src/Services/OrdemService.php

class OrdemService
{
    private OrdemRepository $ordens;
    private CaminhaoRepository $caminhoes;

    public function __construct()
    {
        $this->ordens = new OrdemRepository();
        $this->caminhoes = new CaminhaoRepository();
    }

    // Abre a OS com seus itens. Tudo acontece em uma transação: ou grava tudo, ou nada.
    public function abrir(array $entrada): array
    {
        $caminhao = $this->caminhoes->buscarPorId((int) $entrada['caminhao_id']);
        if ($caminhao === null) {
            throw new InvalidArgumentException('Caminhão não encontrado.');
        }

        // Normaliza os itens e calcula o total no servidor, nunca confiando no total enviado pelo cliente
        $itens = [];
        $total = 0.0;

        foreach ($entrada['itens'] as $item) {
            $quantidade = (float) $item['quantidade'];
            $valorUnitario = (float) $item['valor_unitario'];

            $itens[] = [
                'tipo'           => $item['tipo'],
                'descricao'      => trim($item['descricao']),
                'quantidade'     => $quantidade,
                'valor_unitario' => $valorUnitario,
            ];
            $total += $quantidade * $valorUnitario;
        }

        $total = round($total, 2);

        $km = $entrada['km_entrada'] ?? '';
        $previsao = $entrada['data_previsao'] ?? '';
        $relato = is_string($entrada['relato_cliente'] ?? null) ? trim($entrada['relato_cliente']) : '';

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            $numero = $this->ordens->proximoNumero((int) date('Y'));

            $osId = $this->ordens->criar([
                'numero'          => $numero,
                'caminhao_id'     => (int) $caminhao['id'],
                'aberta_por'      => null, // será preenchido quando o login (RF4) estiver integrado
                'km_entrada'      => $km === '' ? null : (int) $km,
                'relato_cliente'  => $relato === '' ? null : $relato,
                'data_previsao'   => $previsao === '' ? null : $previsao,
                'valor_total'     => $total,
            ]);

            $this->ordens->criarItens($osId, $itens);

            $this->ordens->registrarHistorico($osId, $numero, 'criada', [
                'valor_total' => $total,
                'itens'       => count($itens),
            ]);

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return [
            'id'          => $osId,
            'numero'      => $numero,
            'placa'       => $caminhao['placa'],
            'valor_total' => $total,
        ];
    }

    public function listar(array $filtros): array
    {
        return $this->ordens->buscar([
            'placa'       => strtoupper(str_replace(['-', ' '], '', $filtros['placa'] ?? '')),
            'modelo'      => $filtros['modelo'] ?? '',
            'status'      => $filtros['status'] ?? '',
            'data_inicio' => $filtros['data_inicio'] ?? '',
            'data_fim'    => $filtros['data_fim'] ?? '',
        ]);
    }
}