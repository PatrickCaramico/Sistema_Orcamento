<?php

const LIMITE_NOME = 100;
const LIMITE_DESCRICAO = 200;
const VALOR_HORA_MAXIMO = 200;
const VALOR_HORA_PASSO = 5;
const HORAS_MAXIMO = 10000;

/**
 * Valida os campos enviados.
 * 'dados' guarda o que foi digitado, para preencher o formulário de novo.
 * 'erros' guarda uma mensagem por campo. 'resumo' só existe quando não há erros.
 */
function montarOrcamento(array $post): array
{
    $dados = [];
    foreach (['cliente', 'servico', 'descricao_servico', 'valor_hora', 'horas', 'data_inicio', 'data_fim'] as $campo) {
        $valor = $post[$campo] ?? '';
        // O navegador envia quebras de linha como \r\n, mas conta cada uma como 1 caractere.
        $dados[$campo] = is_string($valor) ? trim(str_replace("\r\n", "\n", $valor)) : '';
    }

    $inicio = lerData($dados['data_inicio']);
    $fim = lerData($dados['data_fim']);

    $erros = array_filter([
        'cliente' => erroDeTexto($dados['cliente'], LIMITE_NOME, 'Informe o nome do cliente.'),
        'servico' => erroDeTexto($dados['servico'], LIMITE_NOME, 'Informe o nome do serviço.'),
        'descricao_servico' => erroDeTexto($dados['descricao_servico'], LIMITE_DESCRICAO),
        'valor_hora' => inteiroEntre($dados['valor_hora'], 0, VALOR_HORA_MAXIMO) && $dados['valor_hora'] % VALOR_HORA_PASSO === 0
            ? null
            : 'Escolha um valor por hora de R$ 0 a R$ ' . VALOR_HORA_MAXIMO . ', de ' . VALOR_HORA_PASSO . ' em ' . VALOR_HORA_PASSO . '.',
        'horas' => inteiroEntre($dados['horas'], 1, HORAS_MAXIMO)
            ? null
            : 'Informe as horas em número inteiro, de 1 a ' . number_format(HORAS_MAXIMO, 0, ',', '.') . '.',
        'data_inicio' => $inicio === false ? 'Informe uma data de início válida.' : null,
        'data_fim' => $fim === false
            ? 'Informe uma data de entrega válida.'
            : ($inicio && $fim && $fim < $inicio ? 'A data de entrega não pode ser anterior ao início.' : null),
    ]);

    return ['dados' => $dados, 'erros' => $erros, 'resumo' => $erros ? null : [
        'valor_hora' => emReais((int) $dados['valor_hora']),
        'horas' => (int) $dados['horas'],
        'total' => emReais((int) $dados['valor_hora'] * (int) $dados['horas']),
        'inicio' => $inicio ? $inicio->format('d/m/Y') : null,
        'fim' => $fim ? $fim->format('d/m/Y') : null,
        'prazo_dias' => $inicio && $fim ? $inicio->diff($fim)->days + 1 : null,
    ]];
}

function erroDeTexto(string $texto, int $limite, ?string $seVazio = null): ?string
{
    if ($texto === '') {
        return $seVazio;
    }
    $tamanho = preg_match_all('/./su', $texto); // false quando o texto não é UTF-8
    if ($tamanho === false) {
        return 'O texto contém caracteres inválidos.';
    }
    return $tamanho > $limite ? "Use no máximo $limite caracteres." : null;
}

function inteiroEntre(string $texto, int $minimo, int $maximo): bool
{
    return preg_match('/^\d{1,9}$/D', $texto) === 1 && (int) $texto >= $minimo && (int) $texto <= $maximo;
}

/** null para campo vazio, false para data inválida (como 2026-02-30). */
function lerData(string $texto): DateTimeImmutable|false|null
{
    if ($texto === '') {
        return null;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $texto)) {
        return false;
    }
    $data = DateTimeImmutable::createFromFormat('!Y-m-d', $texto);
    return $data && $data->format('Y-m-d') === $texto ? $data : false;
}

function emReais(int $valor): string
{
    return 'R$ ' . number_format($valor, 2, ',', '.');
}
