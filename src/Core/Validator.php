<?php
// src/Core/Validator.php
// Regras de validação dos dados recebidos do cliente.

class Validator
{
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