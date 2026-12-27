const slider = document.getElementById("valor_hora");
const display = document.getElementById("display_valor");
const valorHoraInput = document.getElementById("valor_hora_input");

if (slider && display && valorHoraInput) {
  const min = Number(slider.min);
  const max = Number(slider.max);
  const step = Number(slider.step) || 1;

  const atualizarValor = () => {
    display.innerText = "R$ " + slider.value;
    valorHoraInput.value = slider.value;
  };

  const atualizarPreviewPeloInput = () => {
    const valorDigitado = Number(valorHoraInput.value);

    if (!Number.isNaN(valorDigitado)) {
      const valorLimitado = Math.min(max, Math.max(min, valorDigitado));
      slider.value = String(valorLimitado);
      display.innerText = "R$ " + slider.value;
    }
  };

  const normalizarInput = () => {
    let valor = Number(valorHoraInput.value);

    if (Number.isNaN(valor)) {
      valor = min;
    }

    if (valor < min) {
      valor = min;
    }

    if (valor > max) {
      valor = max;
    }

    // Mantem o valor alinhado com o step do controle principal.
    valor = Math.round(valor / step) * step;

    slider.value = String(valor);
    valorHoraInput.value = String(valor);
    display.innerText = "R$ " + slider.value;
  };

  slider.addEventListener("input", atualizarValor);
  valorHoraInput.addEventListener("input", atualizarPreviewPeloInput);
  valorHoraInput.addEventListener("change", normalizarInput);
  valorHoraInput.addEventListener("blur", normalizarInput);
  atualizarValor();
}

const btnPdf = document.getElementById("btn_pdf");
const resultado = document.getElementById("resultado");
const descricaoServico = document.getElementById("descricao_servico");
const contadorDescricao = document.getElementById("contador_descricao");

if (descricaoServico && contadorDescricao) {
  const limite = Number(descricaoServico.maxLength) || 200;

  const atualizarContadorDescricao = () => {
    const tamanhoAtual = descricaoServico.value.length;
    contadorDescricao.innerText = `${tamanhoAtual}/${limite} caracteres`;

    if (tamanhoAtual >= limite * 0.9) {
      contadorDescricao.classList.add("limite");
    } else {
      contadorDescricao.classList.remove("limite");
    }
  };

  descricaoServico.addEventListener("input", atualizarContadorDescricao);
  atualizarContadorDescricao();
}

// O CSS de impressão (@media print) deixa só o resumo na folha.
btnPdf?.addEventListener("click", () => window.print());

// Depois do envio, leva o foco ao erro ou ao resumo.
(document.getElementById("erro_geral") ?? resultado)?.focus();
