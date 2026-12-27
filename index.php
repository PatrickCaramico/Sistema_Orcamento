<?php

require __DIR__ . '/orcamento.php';

date_default_timezone_set('America/Sao_Paulo');

function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$enviado = $_SERVER['REQUEST_METHOD'] === 'POST';
['dados' => $dados, 'erros' => $erros, 'resumo' => $resumo] = montarOrcamento($enviado ? $_POST : []);

if (!$enviado) {
    $erros = [];
} elseif ($erros) {
    http_response_code(422);
}

$valor_hora = isset($erros['valor_hora']) ? 0 : (int) $dados['valor_hora'];

// Liga o campo à mensagem de erro, para leitores de tela.
function atributosDeErro(string $campo, array $erros): string
{
    return isset($erros[$campo]) ? " aria-invalid=\"true\" aria-describedby=\"erro_$campo\"" : '';
}

function mensagemDeErro(string $campo, array $erros): string
{
    return isset($erros[$campo]) ? "<p class=\"erro-campo\" id=\"erro_$campo\">" . e($erros[$campo]) . '</p>' : '';
}

?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="./assets/css/style.css">
    <!-- O navegador sugere o título como nome do PDF. -->
    <title><?= $resumo ? 'Orçamento - ' . e($dados['cliente']) . ' - ' . date('d-m-Y') : 'Sistema de Orçamento | Patrick Souza' ?></title>
</head>

<body>
    <main class="card <?= $resumo ? 'card-com-resultado' : '' ?>">
        <h1>Sistema de Orçamento - V1</h1>

        <section class="formulario">
            <?php if ($erros): ?>
                <p class="erro-geral" id="erro_geral" role="alert" tabindex="-1">Orçamento não gerado. Corrija os campos marcados.</p>
            <?php endif; ?>

            <form action="index.php" method="post">
                <div class="campo_usuario">
                    <label for="cliente">Nome do Cliente</label>
                    <input type="text" name="cliente" id="cliente" required maxlength="<?= LIMITE_NOME ?>" placeholder="Digite o nome do cliente" value="<?= e($dados['cliente']) ?>"<?= atributosDeErro('cliente', $erros) ?>>
                    <?= mensagemDeErro('cliente', $erros) ?>
                </div>

                <div class="campo_usuario">
                    <label for="servico">Nome do Serviço</label>
                    <input type="text" name="servico" id="servico" required maxlength="<?= LIMITE_NOME ?>" placeholder="Digite o nome do serviço" value="<?= e($dados['servico']) ?>"<?= atributosDeErro('servico', $erros) ?>>
                    <?= mensagemDeErro('servico', $erros) ?>
                </div>

                <div class="campo_usuario">
                    <label for="descricao_servico">Breve descrição do serviço</label>
                    <textarea name="descricao_servico" id="descricao_servico" rows="3" maxlength="<?= LIMITE_DESCRICAO ?>" placeholder="Descreva resumidamente o que será entregue"<?= atributosDeErro('descricao_servico', $erros) ?>><?= e($dados['descricao_servico']) ?></textarea>
                    <small id="contador_descricao" class="contador-descricao">Até <?= LIMITE_DESCRICAO ?> caracteres</small>
                    <?= mensagemDeErro('descricao_servico', $erros) ?>
                </div>

                <div class="campo_usuario">
                    <label for="valor_hora">Valor por Hora (R$)</label>
                    <div class="campo-valor-hora">
                        <input type="range" name="valor_hora" id="valor_hora" min="0" max="<?= VALOR_HORA_MAXIMO ?>" step="<?= VALOR_HORA_PASSO ?>" value="<?= $valor_hora ?>"<?= atributosDeErro('valor_hora', $erros) ?>>
                        <div class="valor-hora-digitado">
                            <span aria-hidden="true">R$</span>
                            <input type="number" id="valor_hora_input" min="0" max="<?= VALOR_HORA_MAXIMO ?>" step="<?= VALOR_HORA_PASSO ?>" value="<?= $valor_hora ?>" aria-label="Digite o valor por hora">
                        </div>
                    </div>
                    <output id="display_valor" for="valor_hora valor_hora_input">R$ <?= $valor_hora ?></output>
                    <?= mensagemDeErro('valor_hora', $erros) ?>
                </div>

                <div class="campo-duplo">
                    <div>
                        <label for="data_inicio">Data de Início</label>
                        <input type="date" name="data_inicio" id="data_inicio" value="<?= e($dados['data_inicio']) ?>"<?= atributosDeErro('data_inicio', $erros) ?>>
                        <?= mensagemDeErro('data_inicio', $erros) ?>
                    </div>
                    <div>
                        <label for="data_fim">Data de Entrega</label>
                        <input type="date" name="data_fim" id="data_fim" value="<?= e($dados['data_fim']) ?>"<?= atributosDeErro('data_fim', $erros) ?>>
                        <?= mensagemDeErro('data_fim', $erros) ?>
                    </div>
                </div>

                <div class="campo_usuario">
                    <label for="horas">Horas Estimadas</label>
                    <input type="number" name="horas" id="horas" min="1" max="<?= HORAS_MAXIMO ?>" step="1" placeholder="Ex: 20" required value="<?= e($dados['horas']) ?>"<?= atributosDeErro('horas', $erros) ?>>
                    <?= mensagemDeErro('horas', $erros) ?>
                </div>

                <div class="acoes-form">
                    <button type="submit">Gerar Orçamento</button>
                    <a href="index.php" class="botao-secundario">Limpar</a>
                </div>
            </form>
        </section>

        <?php if ($resumo): ?>
            <section id="resultado" class="resultado" tabindex="-1" aria-labelledby="resultado_titulo">
                <h2 class="resultado-titulo" id="resultado_titulo">Resumo do Orçamento</h2>
                <p><strong>Emitido em:</strong> <?= date('d/m/Y') ?></p>
                <p><strong>Cliente:</strong> <?= e($dados['cliente']) ?></p>
                <p><strong>Serviço:</strong> <?= e($dados['servico']) ?></p>
                <?php if ($dados['descricao_servico'] !== ''): ?>
                    <p><strong>Descrição:</strong><br><?= nl2br(e($dados['descricao_servico'])) ?></p>
                <?php endif; ?>
                <p><strong>Valor/Hora:</strong> <?= $resumo['valor_hora'] ?></p>
                <p><strong>Horas Estimadas:</strong> <?= $resumo['horas'] ?>h</p>
                <?php if ($resumo['inicio']): ?>
                    <p><strong>Início:</strong> <?= $resumo['inicio'] ?></p>
                <?php endif; ?>
                <?php if ($resumo['fim']): ?>
                    <p><strong>Entrega:</strong> <?= $resumo['fim'] ?></p>
                <?php endif; ?>
                <?php if ($resumo['prazo_dias']): ?>
                    <p><strong>Prazo:</strong> <?= $resumo['prazo_dias'] ?> <?= $resumo['prazo_dias'] === 1 ? 'dia' : 'dias' ?></p>
                <?php endif; ?>
                <p class="resultado-total">Total: <?= $resumo['total'] ?></p>
                <button type="button" id="btn_pdf" class="botao-pdf">Imprimir ou salvar em PDF</button>
            </section>
        <?php endif; ?>
    </main>

    <footer class="rodape-site">&copy; 2026 Feito por Patrick Souza</footer>
    <script src="./assets/js/script.js"></script>
</body>

</html>
