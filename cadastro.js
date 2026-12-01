const formularioCadastro = document.getElementById('form-cadastro');

if (formularioCadastro) {
    const senha = document.getElementById('senha');
    const confirmarSenha = document.getElementById('confirmar-senha');
    const statusConfirmacao = document.getElementById('senha-confirmacao');
    const camposResumo = [
        ['nome', 'resumo-nome', 'Ainda não informado'],
        ['email', 'resumo-email', 'Ainda não informado'],
        ['telefone', 'resumo-telefone', 'Ainda não informado'],
        ['cidade', 'resumo-cidade', 'Ainda não informada']
    ];

    function validarComprimentoSenha() {
        const senhaSuficiente = Array.from(senha.value).length >= 8;
        senha.setCustomValidity(senha.value.length > 0 && !senhaSuficiente
            ? 'A senha deve ter pelo menos 8 caracteres.'
            : '');
        return senhaSuficiente;
    }

    function atualizarResumoDados() {
        camposResumo.forEach(([campoId, resumoId, textoVazio]) => {
            const valor = document.getElementById(campoId).value.trim();
            document.getElementById(resumoId).textContent = valor || textoVazio;
        });
    }

    function validarConfirmacaoSenha() {
        const preenchida = confirmarSenha.value.length > 0;
        const corresponde = preenchida && confirmarSenha.value === senha.value;
        const divergente = preenchida && !corresponde;

        confirmarSenha.setCustomValidity(divergente ? 'As senhas não coincidem.' : '');
        statusConfirmacao.hidden = !preenchida;
        statusConfirmacao.textContent = corresponde
            ? 'As senhas coincidem.'
            : divergente ? 'As senhas não coincidem.' : '';
        statusConfirmacao.classList.toggle('cumprido', corresponde);
        statusConfirmacao.classList.toggle('invalida', divergente);
    }

    senha.addEventListener('input', () => {
        validarComprimentoSenha();
        validarConfirmacaoSenha();
    });
    confirmarSenha.addEventListener('input', validarConfirmacaoSenha);
    camposResumo.forEach(([campoId]) => {
        const campo = document.getElementById(campoId);
        campo.addEventListener('input', atualizarResumoDados);
        campo.addEventListener('change', atualizarResumoDados);
    });
    validarComprimentoSenha();
    validarConfirmacaoSenha();
    atualizarResumoDados();

    document.querySelectorAll('[data-password-toggle]').forEach((botao) => {
        const campo = document.getElementById(botao.dataset.passwordToggle);
        if (!campo) {
            return;
        }

        botao.addEventListener('click', () => {
            const mostrar = campo.type === 'password';
            campo.type = mostrar ? 'text' : 'password';
            botao.textContent = mostrar ? 'Ocultar' : 'Mostrar';
            botao.setAttribute('aria-pressed', String(mostrar));
        });
    });

    formularioCadastro.addEventListener('submit', (evento) => {
        const senhaSuficiente = validarComprimentoSenha();
        validarConfirmacaoSenha();
        if (!senhaSuficiente) {
            evento.preventDefault();
            senha.reportValidity();
        } else if (!confirmarSenha.validity.valid) {
            evento.preventDefault();
            confirmarSenha.reportValidity();
        }
    });
}
