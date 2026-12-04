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

        // Atualiza o status da OS, respeitando as regras de transição
    public function alterarStatus(string $numero, string $novoStatus, int $versaoLida): array
    {
        $os = $this->carregarOS($numero);
        $this->verificarEditavel($os);

        if ($novoStatus === 'concluida' && count($this->ordens->buscarItens((int) $os['id'])) === 0) {
            throw new InvalidArgumentException('Não é possível concluir uma OS sem itens.');
        }

        $campos = ['status' => $novoStatus];
        if ($novoStatus === 'concluida') {
            $campos['data_conclusao'] = date('Y-m-d H:i:s');
        }

        return $this->gravar(
            $os,
            $campos,
            $versaoLida,
            'status_alterado',
            ['de' => $os['status'], 'para' => $novoStatus]
        );
    }

    // Substitui a lista de itens da OS e recalcula o total, tudo em uma transação
    public function editarItens(string $numero, array $itens, int $versaoLida): array
    {
        $os = $this->carregarOS($numero);
        $this->verificarEditavel($os);

        [$itensNormalizados, $total] = $this->prepararItens($itens);

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            $this->ordens->excluirItens((int) $os['id']);
            $this->ordens->criarItens((int) $os['id'], $itensNormalizados);

            // Se a versão mudou, lança ConflitoException e o rollBack desfaz os itens apagados acima
            $ok = $this->ordens->atualizarSeVersaoIgual(
                (int) $os['id'],
                ['valor_total' => $total],
                $versaoLida
            );
            if (!$ok) {
                throw new ConflitoException('A OS foi alterada por outra pessoa. Recarregue e tente novamente.');
            }

            $this->ordens->registrarHistorico((int) $os['id'], $os['numero'], 'itens_alterados', [
                'itens' => count($itensNormalizados),
                'valor_total' => $total,
            ]);

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return $this->carregarOS($numero);
    }

    // Exclui a OS. Só é permitido para OS abertas ou canceladas, para preservar o histórico financeiro.
    public function excluir(string $numero, int $versaoLida): void
    {
        $os = $this->carregarOS($numero);

        if (!in_array($os['status'], ['aberta', 'cancelada'], true)) {
            throw new InvalidArgumentException('Só é possível excluir OS abertas ou canceladas.');
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            // A auditoria é gravada antes da exclusão. Se a exclusão falhar, o rollBack desfaz o registro.
            $this->ordens->registrarHistorico((int) $os['id'], $os['numero'], 'excluida', [
                'status' => $os['status'],
                'valor_total' => (float) $os['valor_total'],
            ]);

            if (!$this->ordens->excluirSeVersaoIgual((int) $os['id'], $versaoLida)) {
                throw new ConflitoException('A OS foi alterada por outra pessoa. Recarregue e tente novamente.');
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    // ---------- Métodos auxiliares (privados) ----------

    private function carregarOS(string $numero): array
    {
        $os = $this->ordens->buscarPorNumero($numero);
        if ($os === null) {
            throw new InvalidArgumentException('OS não encontrada.');
        }
        return $os;
    }

    private function verificarEditavel(array $os): void
    {
        if (in_array($os['status'], ['concluida', 'cancelada'], true)) {
            throw new InvalidArgumentException("Uma OS {$os['status']} não pode mais ser alterada.");
        }
    }

    // Normaliza os itens e calcula o total no servidor
    private function prepararItens(array $itens): array
    {
        $normalizados = [];
        $total = 0.0;

        foreach ($itens as $item) {
            $quantidade = (float) $item['quantidade'];
            $valorUnitario = (float) $item['valor_unitario'];

            $normalizados[] = [
                'tipo'           => $item['tipo'],
                'descricao'      => trim($item['descricao']),
                'quantidade'     => $quantidade,
                'valor_unitario' => $valorUnitario,
            ];
            $total += $quantidade * $valorUnitario;
        }

        return [$normalizados, round($total, 2)];
    }

    // Atualiza campos da OS com a verificação de versão e registra o histórico, em transação
    private function gravar(array $os, array $campos, int $versaoLida, string $acao, array $detalhes): array
    {
        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            if (!$this->ordens->atualizarSeVersaoIgual((int) $os['id'], $campos, $versaoLida)) {
                throw new ConflitoException('A OS foi alterada por outra pessoa. Recarregue e tente novamente.');
            }

            $this->ordens->registrarHistorico((int) $os['id'], $os['numero'], $acao, $detalhes);

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return $this->carregarOS($os['numero']);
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