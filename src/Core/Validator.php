<?php
// src/Core/Validator.php
// Regras de validação dos dados recebidos do cliente.

class Validator
{
    // ---------- Caminhões ----------

    // Retorna uma lista de mensagens de erro. Lista vazia = dados válidos.
    public static function caminhao(array $entrada): array
    {
        $erros = [];
        $dados = self::normalizar($entrada);

        if ($dados['placa'] === '') {
            $erros[] = 'A placa é obrigatória.';
        } elseif (!preg_match('/^[A-Z]{3}[0-9][A-Z0-9][0-9]{2}$/', $dados['placa'])) {
            $erros[] = 'Placa em formato inválido (ex.: ABC1234 ou ABC1D23).';
        }

        if ($dados['marca'] === '' || mb_strlen($dados['marca']) > 50) {
            $erros[] = 'A marca é obrigatória e pode ter até 50 caracteres.';
        }

        if ($dados['modelo'] === '' || mb_strlen($dados['modelo']) > 80) {
            $erros[] = 'O modelo é obrigatório e pode ter até 80 caracteres.';
        }

        if ($dados['cliente_nome'] === '' || mb_strlen($dados['cliente_nome']) > 120) {
            $erros[] = 'O nome do cliente é obrigatório e pode ter até 120 caracteres.';
        }

        $anoBruto = $entrada['ano_fabricacao'] ?? '';
        if ($anoBruto !== '' && $dados['ano_fabricacao'] === null) {
            $erros[] = 'Ano de fabricação inválido.';
        } elseif ($dados['ano_fabricacao'] !== null && ($dados['ano_fabricacao'] < 1950 || $dados['ano_fabricacao'] > (int) date('Y') + 1)) {
            $erros[] = 'Ano de fabricação fora do intervalo permitido.';
        }

        return $erros;
    }

    // Padroniza os dados: remove espaços, deixa a placa em maiúsculas e sem traço.
    public static function normalizar(array $entrada): array
    {
        return [
            'placa'            => strtoupper(str_replace(['-', ' '], '', self::texto($entrada, 'placa'))),
            'marca'            => self::texto($entrada, 'marca'),
            'modelo'           => self::texto($entrada, 'modelo'),
            'ano_fabricacao'   => self::anoOuNulo($entrada),
            'cliente_nome'     => self::texto($entrada, 'cliente_nome'),
            'cliente_telefone' => self::texto($entrada, 'cliente_telefone') ?: null,
        ];
    }

    // ---------- Ordens de serviço ----------

    // Valida os dados de abertura de OS, incluindo a lista de itens.
    public static function ordem(array $entrada): array
    {
        $erros = [];

        if (filter_var($entrada['caminhao_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            $erros[] = 'Selecione um caminhão válido.';
        }

        $km = $entrada['km_entrada'] ?? '';
        if ($km !== '' && $km !== null && filter_var($km, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false) {
            $erros[] = 'Quilometragem inválida.';
        }

        $previsao = $entrada['data_previsao'] ?? '';
        if ($previsao !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $previsao)) {
            $erros[] = 'Data de previsão inválida (use o formato AAAA-MM-DD).';
        }

        $erros = array_merge($erros, self::itens($entrada['itens'] ?? []));

        return $erros;
    }

    // Valida somente a lista de itens. Usado na abertura e na edição de OS.
    public static function itens($itens): array
    {
        $erros = [];

        if (!is_array($itens) || count($itens) === 0) {
            return ['Informe ao menos um item na OS.'];
        }

        foreach ($itens as $indice => $item) {
            $n = $indice + 1;

            if (!is_array($item)) {
                $erros[] = "Item {$n} inválido.";
                continue;
            }

            if (!in_array($item['tipo'] ?? '', ['servico', 'peca'], true)) {
                $erros[] = "Item {$n}: o tipo deve ser serviço ou peça.";
            }

            $descricao = is_string($item['descricao'] ?? null) ? trim($item['descricao']) : '';
            if ($descricao === '' || mb_strlen($descricao) > 200) {
                $erros[] = "Item {$n}: descrição obrigatória, com até 200 caracteres.";
            }

            $quantidade = filter_var($item['quantidade'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($quantidade === false || $quantidade <= 0) {
                $erros[] = "Item {$n}: quantidade deve ser um número maior que zero.";
            }

            $valor = filter_var($item['valor_unitario'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($valor === false || $valor < 0) {
                $erros[] = "Item {$n}: valor unitário não pode ser negativo.";
            }
        }

        return $erros;
    }

    // Valida os filtros de consulta de OS. Todos são opcionais.
    public static function filtrosOrdem(array $filtros): array
    {
        $erros = [];

        $status = $filtros['status'] ?? '';
        $statusValidos = ['aberta', 'em_andamento', 'aguardando_peca', 'concluida', 'cancelada'];
        if ($status !== '' && !in_array($status, $statusValidos, true)) {
            $erros[] = 'Status inválido.';
        }

        if (mb_strlen($filtros['placa'] ?? '') > 8) {
            $erros[] = 'Placa muito longa.';
        }

        if (mb_strlen($filtros['modelo'] ?? '') > 80) {
            $erros[] = 'Modelo muito longo.';
        }

        foreach (['data_inicio' => 'início', 'data_fim' => 'fim'] as $campo => $rotulo) {
            $valor = $filtros[$campo] ?? '';
            if ($valor !== '' && !self::dataValida($valor)) {
                $erros[] = "Data de {$rotulo} inválida (use AAAA-MM-DD).";
            }
        }

        return $erros;
    }

    // ---------- Auxiliares (privados) ----------

    private static function dataValida(string $data): bool
    {
        $objeto = DateTime::createFromFormat('Y-m-d', $data);
        // O format() confere se a data não foi ajustada pelo PHP (ex.: 2026-02-31)
        return $objeto !== false && $objeto->format('Y-m-d') === $data;
    }

    private static function texto(array $entrada, string $campo): string
    {
        $valor = $entrada[$campo] ?? '';
        return is_string($valor) ? trim($valor) : '';
    }

    private static function anoOuNulo(array $entrada): ?int
    {
        $valor = $entrada['ano_fabricacao'] ?? '';
        if ($valor === '' || $valor === null) {
            return null;
        }
        $ano = filter_var($valor, FILTER_VALIDATE_INT);
        return $ano === false ? null : $ano;
    }
}