// Script JavaScript para interatividade do sistema integrado
document.addEventListener('DOMContentLoaded', function() {
    // Animações suaves para os itens do menu
    const menuItems = document.querySelectorAll('.menu-item');
    menuItems.forEach(item => {
        item.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px) scale(1.02)';
        });
        
        item.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });

    // Validação do formulário com integração PHP
    const form = document.querySelector('form[method="GET"]');
    if (form) {
        form.addEventListener('submit', function(e) {
            const nome = document.querySelector('input[name="nome"]').value.trim();
            const idade = document.querySelector('input[name="idade"]').value.trim();
            
            // Validação básica no frontend
            if (!nome && !idade) {
                e.preventDefault();
                mostrarNotificacao('Por favor, preencha pelo menos um campo (nome ou idade)', 'warning');
                return false;
            }
            
            if (idade && (isNaN(idade) || idade < 0 || idade > 150)) {
                e.preventDefault();
                mostrarNotificacao('Por favor, digite uma idade válida (0-150)', 'error');
                return false;
            }
            
            // Validação adicional via PHP (AJAX)
            validarComPHP(nome, idade);
        });
    }

    // Efeito de digitação para o título
    const titulo = document.querySelector('.menu-navegacao h2');
    if (titulo) {
        const textoOriginal = titulo.textContent;
        titulo.textContent = '';
        let i = 0;
        
        function typeWriter() {
            if (i < textoOriginal.length) {
                titulo.textContent += textoOriginal.charAt(i);
                i++;
                setTimeout(typeWriter, 100);
            }
        }
        
        setTimeout(typeWriter, 500);
    }

    // Adicionar efeito de fade-in para elementos
    const elementos = document.querySelectorAll('.questao, .menu-navegacao, .formulario-get, .resultado-get');
    elementos.forEach((elemento, index) => {
        elemento.style.opacity = '0';
        elemento.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            elemento.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            elemento.style.opacity = '1';
            elemento.style.transform = 'translateY(0)';
        }, index * 200);
    });

    // Adicionar tooltips informativos
    const tooltips = [
        { selector: '.menu-item:nth-child(1)', text: 'Operações básicas com arrays em PHP' },
        { selector: '.menu-item:nth-child(2)', text: 'Trabalhando com arrays associativos' },
        { selector: '.menu-item:nth-child(3)', text: 'Sistema completo de gerenciamento de notas' },
        { selector: '.menu-item:nth-child(4)', text: 'Interface de rede social estilo Twitter' },
        { selector: '.menu-item:nth-child(5)', text: 'Versão atualizada do Twitter X' }
    ];

    tooltips.forEach(tooltip => {
        const elemento = document.querySelector(tooltip.selector);
        if (elemento) {
            elemento.setAttribute('title', tooltip.text);
        }
    });

    // Adicionar contador de caracteres para o campo nome
    const campoNome = document.querySelector('input[name="nome"]');
    if (campoNome) {
        const contador = document.createElement('small');
        contador.style.color = '#7f8c8d';
        contador.style.fontSize = '12px';
        contador.style.marginLeft = '10px';
        campoNome.parentNode.appendChild(contador);
        
        campoNome.addEventListener('input', function() {
            const caracteres = this.value.length;
            contador.textContent = `${caracteres} caracteres`;
            
            if (caracteres > 50) {
                contador.style.color = '#e74c3c';
            } else if (caracteres > 30) {
                contador.style.color = '#f39c12';
            } else {
                contador.style.color = '#7f8c8d';
            }
        });
    }

    // Adicionar validação em tempo real para idade
    const campoIdade = document.querySelector('input[name="idade"]');
    if (campoIdade) {
        campoIdade.addEventListener('input', function() {
            const valor = parseInt(this.value);
            if (this.value && (valor < 0 || valor > 150)) {
                this.style.borderColor = '#e74c3c';
                this.style.backgroundColor = '#ffeaea';
            } else {
                this.style.borderColor = '#ddd';
                this.style.backgroundColor = 'white';
            }
        });
    }

    // Carregar estatísticas do sistema
    carregarEstatisticas();
});

// Função para validar dados via PHP (AJAX)
function validarComPHP(nome, idade) {
    const formData = new FormData();
    formData.append('nome', nome);
    formData.append('idade', idade);
    
    fetch('script.php?acao=validar', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success' && data.data.valido) {
            mostrarNotificacao('Dados válidos! Processando...', 'success');
        } else if (data.data.erros && data.data.erros.length > 0) {
            mostrarNotificacao(data.data.erros[0], 'error');
        }
    })
    .catch(error => {
        console.error('Erro na validação:', error);
    });
}

// Função para carregar estatísticas do sistema
function carregarEstatisticas() {
    fetch('script.php?acao=estatisticas')
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            console.log('Estatísticas do sistema:', data.data);
        }
    })
    .catch(error => {
        console.error('Erro ao carregar estatísticas:', error);
    });
}

// Função para mostrar notificação
function mostrarNotificacao(mensagem, tipo = 'info') {
    const notificacao = document.createElement('div');
    notificacao.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        border-radius: 8px;
        color: white;
        font-weight: bold;
        z-index: 1000;
        animation: slideIn 0.3s ease;
        max-width: 300px;
        word-wrap: break-word;
    `;
    
    const cores = {
        'success': '#27ae60',
        'error': '#e74c3c',
        'warning': '#f39c12',
        'info': '#3498db'
    };
    
    notificacao.style.backgroundColor = cores[tipo] || cores.info;
    notificacao.textContent = mensagem;
    
    document.body.appendChild(notificacao);
    
    setTimeout(() => {
        notificacao.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => notificacao.remove(), 300);
    }, 3000);
}

// Função para fazer requisições AJAX
function fazerRequisicao(url, dados = {}) {
    return fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: new URLSearchParams(dados)
    })
    .then(response => response.json())
    .catch(error => {
        console.error('Erro na requisição:', error);
        return { status: 'error', message: 'Erro na comunicação com o servidor' };
    });
}

// Adicionar estilos CSS para animações
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    
    @keyframes slideOut {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
    
    .menu-item {
        transition: all 0.3s ease;
    }
    
    .formulario-get input:focus {
        outline: none;
        border-color: #3498db;
        box-shadow: 0 0 10px rgba(52, 152, 219, 0.3);
    }
    
    .loading {
        opacity: 0.6;
        pointer-events: none;
    }
    
    .loading::after {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 20px;
        height: 20px;
        margin: -10px 0 0 -10px;
        border: 2px solid #f3f3f3;
        border-top: 2px solid #3498db;
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
`;
document.head.appendChild(style);
