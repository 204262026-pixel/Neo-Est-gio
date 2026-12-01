function normalizarFiltro(valor) {
  return String(valor || '').normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .replace(/\b(da|de|do|das|dos|e)\b/g, '')
    .replace(/[^a-z0-9]/g, '');
}

function filtrarVagas() {
  const filtros = {
    cidade: normalizarFiltro(document.getElementById('filtro-cidade').value),
    curso: normalizarFiltro(document.getElementById('filtro-curso').value),
    area: normalizarFiltro(document.getElementById('filtro-area').value),
    modalidade: normalizarFiltro(document.getElementById('filtro-modalidade').value)
  };
  const resultado = document.getElementById('resultadoVagas');
  const semResultados = document.getElementById('semResultados');
  let totalVisivel = 0;

  document.querySelectorAll('.vaga-card').forEach((vaga) => {
    const cursos = (vaga.dataset.curso || '')
      .split('|')
      .map(normalizarFiltro);
    const corresponde =
      (!filtros.cidade || normalizarFiltro(vaga.dataset.cidade) === filtros.cidade)
      && (!filtros.curso || cursos.includes(filtros.curso))
      && (!filtros.area || normalizarFiltro(vaga.dataset.area) === filtros.area)
      && (!filtros.modalidade || normalizarFiltro(vaga.dataset.modalidade) === filtros.modalidade);

    vaga.hidden = !corresponde;
    if (corresponde) {
      totalVisivel += 1;
    }
  });

  if (resultado) {
    resultado.textContent = `${totalVisivel} ${totalVisivel === 1 ? 'vaga encontrada' : 'vagas encontradas'}.`;
  }
  if (semResultados) {
    semResultados.hidden = totalVisivel !== 0;
  }
}

function limparFiltros() {
  document.getElementById('filtrosVagas').reset();
  filtrarVagas();
}

const formularioFiltros = document.getElementById('filtrosVagas');
if (formularioFiltros) {
  formularioFiltros.addEventListener('submit', (evento) => {
    evento.preventDefault();
    filtrarVagas();
  });
  formularioFiltros.addEventListener('reset', () => {
    window.setTimeout(filtrarVagas, 0);
  });
  formularioFiltros.querySelectorAll('select').forEach((filtro) => {
    filtro.addEventListener('change', filtrarVagas);
  });
  filtrarVagas();
}
