<?php
/**
 * Script PHP para funcionalidades do sistema integrado
 * Este arquivo contém funções PHP para processamento de dados
 */

// Corrigir acesso ao servidor e garantir segurança de execução

// Permite que apenas requisições via HTTP/HTTPS acessem este arquivo diretamente
if (php_sapi_name() === 'cli-server') {
    // ok (modo servidor embutido do PHP)
} elseif (!isset($_SERVER['REQUEST_METHOD'])) {
    // previne execução via CLI ou chamadas indevidas
    header('HTTP/1.0 403 Forbidden');
    exit('Acesso não autorizado.');
}

// Inicializar sessão de forma segura se não estiver iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Função para validar dados de entrada
function validarDados($nome, $idade) {
    $erros = array();

    if (empty($nome) && empty($idade)) {
        $erros[] = "Pelo menos um campo (nome ou idade) deve ser preenchido";
    }

    if (!empty($idade)) {
        if (!is_numeric($idade)) {
            $erros[] = "A idade deve ser um número";
        } else {
            $idadeInt = intval($idade);
            if ($idadeInt < 0 || $idadeInt > 150) {
                $erros[] = "A idade deve estar entre 0 e 150 anos";
            }
        }
    }

    if (!empty($nome) && mb_strlen($nome, "UTF-8") > 100) {
        $erros[] = "O nome deve ter no máximo 100 caracteres";
    }

    return $erros;
}

// Função para classificar categoria por idade
function classificarCategoria($idade) {
    $idade = intval($idade);
    if ($idade < 12) {
        return array(
            'categoria' => 'Criança',
            'classe' => 'crianca',
            'descricao' => 'Período de desenvolvimento e aprendizado',
            'cor' => '#f39c12'
        );
    } elseif ($idade < 18) {
        return array(
            'categoria' => 'Adolescente',
            'classe' => 'adolescente',
            'descricao' => 'Fase de transição e descobertas',
            'cor' => '#3498db'
        );
    } elseif ($idade < 60) {
        return array(
            'categoria' => 'Adulto',
            'classe' => 'adulto',
            'descricao' => 'Vida produtiva e responsabilidades',
            'cor' => '#27ae60'
        );
    } else {
        return array(
            'categoria' => 'Idoso',
            'classe' => 'idoso',
            'descricao' => 'Experiência e sabedoria',
            'cor' => '#9b59b6'
        );
    }
}

// Função para gerar estatísticas do sistema
function gerarEstatisticas() {
    return array(
        'data_atual' => date('d/m/Y H:i:s'),
        'versao_php' => phpversion(),
        'servidor' => isset($_SERVER['SERVER_SOFTWARE']) ? $_SERVER['SERVER_SOFTWARE'] : 'Desconhecido',
        'usuario' => isset($_SERVER['REMOTE_USER']) && $_SERVER['REMOTE_USER'] != '' ? $_SERVER['REMOTE_USER'] : 'Visitante',
        'ip' => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'Desconhecido'
    );
}

// Função para processar dados do formulário GET
function processarFormularioGET() {
    $nome = isset($_GET['nome']) ? $_GET['nome'] : '';
    $idade = isset($_GET['idade']) ? $_GET['idade'] : '';

    $resultado = array(
        'nome' => htmlspecialchars($nome, ENT_QUOTES, 'UTF-8'),
        'idade' => htmlspecialchars($idade, ENT_QUOTES, 'UTF-8'),
        'erros' => array(),
        'categoria' => null,
        'valido' => false
    );

    // Validar dados
    $erros = validarDados($nome, $idade);
    $resultado['erros'] = $erros;
    $resultado['valido'] = empty($erros);

    // Se válido e tem idade, classificar categoria
    if ($resultado['valido'] && !empty($idade) && is_numeric($idade)) {
        $resultado['categoria'] = classificarCategoria($idade);
    }

    return $resultado;
}

// Função para gerar menu de navegação
function gerarMenuNavegacao() {
    $menu = array(
        array(
            'titulo' => 'Arrays PHP',
            'link' => 'CSS/array.php',
            'icone' => 'fas fa-calculator',
            'descricao' => 'Operações com arrays'
        ),
        array(
            'titulo' => 'Dados Pessoais',
            'link' => 'CSS/pessoa.php',
            'icone' => 'fas fa-user-friends',
            'descricao' => 'Array associativo'
        ),
        array(
            'titulo' => 'Sistema de Notas',
            'link' => 'CSS/notas_alunos.php',
            'icone' => 'fas fa-graduation-cap',
            'descricao' => 'Gerenciamento de alunos'
        ),
        array(
            'titulo' => 'Rede Social',
            'link' => 'index.html',
            'icone' => 'fas fa-share-alt',
            'descricao' => 'Interface Twitter'
        ),
        array(
            'titulo' => 'Twitter X',
            'link' => 'TWITER/twiterxnovo.html',
            'icone' => 'fas fa-twitter',
            'descricao' => 'Versão atualizada'
        )
    );

    return $menu;
}

// Função para gerar informações do projeto
function gerarInfoProjeto() {
    return array(
        'aluno' => 'Maria Laura',
        'periodo' => '5º Período',
        'disciplina' => 'Atividade Prática I',
        'professor' => 'Marcelo Guedes',
        'instituicao' => 'AlfaUnipac',
        'data' => date('d/m/Y'),
        'hora' => date('H:i:s')
    );
}

// Função para sanitizar dados de entrada
function sanitizarEntrada($dados) {
    if (is_array($dados)) {
        foreach ($dados as $key => $value) {
            $dados[$key] = sanitizarEntrada($value);
        }
        return $dados;
    }
    return htmlspecialchars(trim($dados), ENT_QUOTES, 'UTF-8');
}

// Função para gerar resposta JSON
function gerarRespostaJSON($dados, $status = 'success') {
    if (!headers_sent()) {
        header('Content-Type: application/json');
    }
    return json_encode(array(
        'status' => $status,
        'data' => $dados,
        'timestamp' => time()
    ));
}

// Função para log de atividades
function logAtividade($acao, $dados = array()) {
    $log = array(
        'timestamp' => date('Y-m-d H:i:s'),
        'acao' => $acao,
        'dados' => $dados,
        'ip' => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'Desconhecido',
        'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : 'Desconhecido'
    );

    // Em um sistema real, você salvaria isso em um arquivo ou banco de dados
    error_log('Atividade: ' . json_encode($log));
}

// Função para verificar se é uma requisição AJAX
function isAjaxRequest() {
    return (
        !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
    );
}

// Função para redirecionar com mensagem
function redirecionarComMensagem($url, $mensagem, $tipo = 'info') {
    $_SESSION['mensagem'] = $mensagem;
    $_SESSION['tipo_mensagem'] = $tipo;
    header("Location: $url");
    exit;
}

// Função para exibir mensagem da sessão
function exibirMensagemSessao() {
    if (isset($_SESSION['mensagem'])) {
        $mensagem = $_SESSION['mensagem'];
        $tipo = isset($_SESSION['tipo_mensagem']) ? $_SESSION['tipo_mensagem'] : 'info';
        unset($_SESSION['mensagem'], $_SESSION['tipo_mensagem']);

        return array(
            'mensagem' => $mensagem,
            'tipo' => $tipo
        );
    }
    return null;
}

// Processar requisições AJAX
if (isAjaxRequest() && isset($_GET['acao'])) {
    $acao = $_GET['acao'];

    switch ($acao) {
        case 'validar':
            $resultado = processarFormularioGET();
            echo gerarRespostaJSON($resultado);
            exit;
        case 'estatisticas':
            $estatisticas = gerarEstatisticas();
            echo gerarRespostaJSON($estatisticas);
            exit;
        case 'menu':
            $menu = gerarMenuNavegacao();
            echo gerarRespostaJSON($menu);
            exit;
    }
}
?>