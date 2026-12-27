<?php

// Sobe o servidor embutido do PHP e testa a página como um cliente HTTP.
// Uso: php tests/orcamento.php

const PORTA = 8971;

$servidor = proc_open(
    [PHP_BINARY, '-d', 'display_errors=1', '-S', '127.0.0.1:' . PORTA, '-t', dirname(__DIR__)],
    [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
    $canais
);
register_shutdown_function(fn() => proc_terminate($servidor));
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', PORTA); $i++) {
    usleep(100000);
}

const VALIDO = [
    'cliente' => 'Ana', 'servico' => 'Site', 'descricao_servico' => 'Página única', 'valor_hora' => '50',
    'horas' => '20', 'data_inicio' => '2026-03-01', 'data_fim' => '2026-03-10',
];

function pedir(?array $campos): array
{
    $http = ['ignore_errors' => true];
    if ($campos !== null) {
        $http += ['method' => 'POST', 'header' => 'Content-Type: application/x-www-form-urlencoded', 'content' => http_build_query($campos)];
    }
    $corpo = file_get_contents('http://127.0.0.1:' . PORTA . '/index.php', false, stream_context_create(['http' => $http]));
    preg_match('/ (\d{3})/', $http_response_header[0], $status);
    return [(int) $status[1], $corpo];
}

$falhas = 0;
function conferir(string $nome, bool $ok): void
{
    global $falhas;
    $falhas += $ok ? 0 : 1;
    echo $ok ? 'ok     ' : 'FALHOU ', $nome, PHP_EOL;
}

function aceita(string $nome, array $mudancas, array $textos, array $ausentes = []): void
{
    [$status, $corpo] = pedir(array_merge(VALIDO, $mudancas));
    $ok = $status === 200 && !str_contains($corpo, 'erro-campo') && !str_contains($corpo, 'Warning');
    foreach ($textos as $texto) {
        $ok = $ok && str_contains($corpo, $texto);
    }
    foreach ($ausentes as $texto) {
        $ok = $ok && !str_contains($corpo, $texto);
    }
    conferir($nome, $ok);
}

function rejeita(string $nome, array $mudancas, string $campo): void
{
    [$status, $corpo] = pedir(array_merge(VALIDO, $mudancas));
    conferir($nome, $status === 422
        && substr_count($corpo, 'class="erro-campo"') === 1
        && str_contains($corpo, "id=\"erro_$campo\"")
        && str_contains($corpo, 'role="alert"')
        && !str_contains($corpo, 'Total:')
        && !str_contains($corpo, 'btn_pdf')
        && !str_contains($corpo, 'Warning'));
}

[$status, $corpo] = pedir(null);
conferir('página inicial sem erro nem resumo', $status === 200 && !str_contains($corpo, 'erro-') && !str_contains($corpo, 'id="resultado"'));

aceita('orçamento completo', [], ['Total: R$ 1.000,00', 'R$ 50,00', '01/03/2026', '10/03/2026', '10 dias', '<title>Orçamento - Ana - ']);
aceita('sem datas', ['data_inicio' => '', 'data_fim' => ''], ['Total: R$ 1.000,00'], ['Início:', 'Entrega:', 'Prazo:']);
aceita('só a data de início', ['data_fim' => ''], ['Início:</strong> 01/03/2026'], ['Entrega:', 'Prazo:']);
aceita('só a data de entrega', ['data_inicio' => ''], ['Entrega:</strong> 10/03/2026'], ['Início:', 'Prazo:']);
aceita('início e entrega no mesmo dia', ['data_fim' => '2026-03-01'], ['1 dia<']);
aceita('descrição com 200 caracteres acentuados', ['descricao_servico' => str_repeat('ç', 200)], ['Total:']);
aceita('quebra de linha conta como 1 caractere', ['descricao_servico' => str_repeat('a', 99) . "\r\n" . str_repeat('b', 100)], ['<br']);
aceita('HTML digitado aparece como texto', ['cliente' => '<script>alert(1)</script>'], ['&lt;script&gt;alert(1)'], ['<script>alert(1)']);

rejeita('cliente vazio', ['cliente' => '   '], 'cliente');
rejeita('cliente longo', ['cliente' => str_repeat('a', 101)], 'cliente');
rejeita('cliente enviado como lista', ['cliente' => ['x']], 'cliente');
rejeita('serviço vazio', ['servico' => ''], 'servico');
rejeita('descrição com 201 caracteres', ['descricao_servico' => str_repeat('a', 201)], 'descricao_servico');
rejeita('descrição fora de UTF-8', ['descricao_servico' => "\xff"], 'descricao_servico');
foreach (['', '-5', '205', '52', '52.5', 'abc'] as $valor) {
    rejeita("valor por hora '$valor'", ['valor_hora' => $valor], 'valor_hora');
}
foreach (['', '0', '-3', '1.5', '1e3', '10001', '99999999999999999999'] as $horas) {
    rejeita("horas '$horas'", ['horas' => $horas], 'horas');
}
foreach (['2026-02-30', 'amanhã', '01/03/2026'] as $data) {
    rejeita("data de início '$data'", ['data_inicio' => $data], 'data_inicio');
}
rejeita('data de entrega inexistente', ['data_fim' => '2026-13-01'], 'data_fim');
rejeita('entrega antes do início', ['data_fim' => '2026-02-01'], 'data_fim');

[$status, $corpo] = pedir([]);
conferir('envio vazio mostra os 4 campos obrigatórios', $status === 422 && substr_count($corpo, 'class="erro-campo"') === 4);
[, $corpo] = pedir(array_merge(VALIDO, ['horas' => '0']));
conferir('campos continuam preenchidos após o erro', str_contains($corpo, 'value="Ana"') && str_contains($corpo, 'value="50"'));

// "--html" mostra as páginas geradas, para conferência visual.
if (in_array('--html', $argv, true)) {
    foreach (['resultado' => VALIDO, 'erro' => ['horas' => '0', 'cliente' => ''] + VALIDO] as $nome => $campos) {
        echo "<<<$nome\n", pedir($campos)[1], "\n>>>$nome\n";
    }
}

echo $falhas ? "$falhas teste(s) falharam." : 'Todos os testes passaram.', PHP_EOL;
exit($falhas ? 1 : 0);
