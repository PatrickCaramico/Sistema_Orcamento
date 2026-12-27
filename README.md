# Sistema de Orçamento V1

![Status](https://img.shields.io/badge/status-concluído-4F7358)
![PHP](https://img.shields.io/badge/PHP-8.x-777BB4)
![License](https://img.shields.io/badge/license-MIT-green)

Gerador de orçamentos simples para freelancers, em PHP, HTML, CSS e JavaScript, sem banco de dados e sem dependências. Projeto de estudo com foco em `$_POST`, cálculo e exibição de dados.

![Formulário preenchido ao lado do resumo do orçamento](docs/orcamento.webp)

## Funcionalidades

- Total calculado automaticamente (`valor por hora × horas`).
- Valor por hora no controle deslizante ou digitado, sempre sincronizados.
- Prazo em dias, contando o primeiro e o último dia.
- Resumo pronto para imprimir ou salvar em PDF pelo navegador.
- Layout para computador e celular, com uso completo pelo teclado.

## Regras

Tudo é validado no servidor. Com qualquer erro, o total e o PDF não aparecem.

| Campo | Regra |
|---|---|
| Cliente e serviço | Obrigatórios, até 100 caracteres |
| Descrição | Opcional, até 200 caracteres |
| Valor por hora | De R$ 0 a R$ 200, de 5 em 5 |
| Horas | Número inteiro, de 1 a 10.000 |
| Datas | Opcionais; a entrega não pode ser anterior ao início |

Nada é salvo: fechou a página, o orçamento some.

## Como executar

Com PHP 8.0 ou mais novo:

```bash
git clone https://github.com/PatrickCaramico/Sistema_Orcamento.git
cd Sistema_Orcamento
php -S localhost:8000
```

Abra `http://localhost:8000`.

No XAMPP, clone o projeto dentro de `htdocs`, inicie o Apache e abra `http://localhost/Sistema_Orcamento/`.

## Testes

Em Linux ou macOS (no GitHub, rodam a cada PR):

```bash
php tests/orcamento.php
```

## Estrutura

```text
index.php               # página
orcamento.php           # validação e cálculo
assets/                 # CSS e JavaScript
docs/                   # captura de tela e protótipo
tests/orcamento.php
CHANGELOG.md
```

## Status

Concluído. Não recebe novas funcionalidades.

## Autor

**Patrick Souza**: [GitHub](https://github.com/PatrickCaramico) · [LinkedIn](https://www.linkedin.com/in/patrickcaramico/)

## Licença

[MIT](LICENSE)
