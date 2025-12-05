<?php
require_once __DIR__.'/database.php';
session_start();
if (!isset($_SESSION['usuario']['id'])) {
    header('Location: index.php');
    exit;
}
if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

// Logo: usar foto de "Marcelo" se disponível
$logoFoto = 'https://ui-avatars.com/api/?name='.urlencode('MINHA REDE SOCIAL').'&background=0b3866&color=fff&size=36';
try {
    $logoStmt = $pdo->query("SELECT foto FROM usuarios WHERE nome LIKE '%Marcelo%' OR usuario LIKE '%Marcelo%' ORDER BY id ASC LIMIT 1");
    $logoRow = $logoStmt->fetch();
    if ($logoRow && !empty($logoRow['foto'])) { $logoFoto = $logoRow['foto']; }
    if ($logoFoto === '' || strpos($logoFoto, 'ui-avatars.com') !== false) {
        $marceloPath = 'imagem/MARCELO.jpg';
        if (file_exists(__DIR__.'/'.$marceloPath)) {
            $logoFoto = $marceloPath;
        }
    }
} catch (Throwable $e) { }

function ui_avatar($name, $size) {
    return 'https://ui-avatars.com/api/?name='.urlencode($name).'&background=0b3866&color=fff&size='.$size;
}
function photo_or_avatar($path, $name, $size) {
    $p = trim((string)$path);
    if ($p !== '') {
        if (preg_match('#^https?://#', $p)) return $p;
        $abs = __DIR__.'/'.$p;
        if (file_exists($abs)) return $p;
    }
    return ui_avatar($name, $size);
}

// Helpers
function fmt_br($ts) {
    if (!$ts) return '';
    try { $d = new DateTime($ts); return $d->format('d/m/Y H:i'); } catch (Exception $e) { return $ts; }
}

$user_id = (int)$_SESSION['usuario']['id'];

// CRUD ações via POST (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) die('CSRF');
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $titulo = trim($_POST['titulo'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        if ($titulo === '') { http_response_code(400); echo json_encode(['ok'=>false,'erro'=>'Título obrigatório']); exit; }
        $stmt = $pdo->prepare('INSERT INTO tarefas (user_id, titulo, descricao, status) VALUES (?, ?, ?, "Pendente")');
        $stmt->execute([$user_id, $titulo, $descricao]);
        echo json_encode(['ok'=>true]); exit;
    } elseif ($action === 'concluir') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) { http_response_code(400); echo json_encode(['ok'=>false]); exit; }
        $stmt = $pdo->prepare('UPDATE tarefas SET status="Concluída", updated_at=NOW() WHERE id=? AND user_id=?');
        $stmt->execute([$id, $user_id]);
        echo json_encode(['ok'=>true]); exit;
    } elseif ($action === 'editar') {
        $id = (int)($_POST['id'] ?? 0);
        $titulo = trim($_POST['titulo'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        if ($id <= 0 || $titulo === '') { http_response_code(400); echo json_encode(['ok'=>false]); exit; }
        $stmt = $pdo->prepare('UPDATE tarefas SET titulo=?, descricao=?, updated_at=NOW() WHERE id=? AND user_id=?');
        $stmt->execute([$titulo, $descricao, $id, $user_id]);
        echo json_encode(['ok'=>true]); exit;
    } elseif ($action === 'excluir') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) { http_response_code(400); echo json_encode(['ok'=>false]); exit; }
        $stmt = $pdo->prepare('DELETE FROM tarefas WHERE id=? AND user_id=?');
        $stmt->execute([$id, $user_id]);
        echo json_encode(['ok'=>true]); exit;
    }
}

// Retorno JSON com lista (para recarregar via AJAX)
if (isset($_GET['ajax'])) {
    $stmt = $pdo->prepare('SELECT id, titulo, descricao, status, created_at FROM tarefas WHERE user_id=? ORDER BY id DESC');
    $stmt->execute([$user_id]);
    $rows = $stmt->fetchAll();
    $tarefas = array_map(fn($t)=>[
        'id' => (string)$t['id'],
        'titulo' => $t['titulo'],
        'descricao' => $t['descricao'] ?? '',
        'status' => $t['status'],
        'criadoEm' => fmt_br($t['created_at']),
    ], $rows);
    header('Content-Type: application/json');
    echo json_encode(['ok'=>true, 'tarefas'=>$tarefas]);
    exit;
}

// Carregar tarefas no servidor para página inicial
$stmt = $pdo->prepare('SELECT id, titulo, descricao, status, created_at FROM tarefas WHERE user_id=? ORDER BY id DESC');
$stmt->execute([$user_id]);
$rows = $stmt->fetchAll();
$tarefas = array_map(fn($t)=>[
    'id' => (string)$t['id'],
    'titulo' => $t['titulo'],
    'descricao' => $t['descricao'] ?? '',
    'status' => $t['status'],
    'criadoEm' => fmt_br($t['created_at']),
], $rows);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Minhas Tarefas</title>
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <style>
        :root {
            --brand-blue: #0b3866; /* azul escuro da rede */
            --brand-blue-light: #7aa5d6; /* azul claro para contraste */
            --border: #dcdcdc;
            --text: #222;
        }

        body { font-family: Arial, sans-serif; color: var(--text); }
        header { display:flex; align-items:center; gap:16px; padding:8px 12px; border-bottom: 3px solid var(--brand-blue); }
        header img { width: 36px; height: 36px; border-radius: 50%; object-fit: cover; }
        header h1 { font-size: 20px; margin: 0; }
        nav a { margin-right: 12px; color: var(--brand-blue); text-decoration: none; font-weight: bold; }
        nav a:hover { text-decoration: underline; }

        .container { max-width: 920px; margin: 0 auto; padding: 16px; }
        .controls { display:flex; align-items:center; gap: 8px; margin: 8px 0 16px; }
        .controls input[type="text"], .controls select { padding: 6px; border: 1px solid var(--border); border-radius: 4px; }
        .btn { padding: 6px 10px; border: 1px solid var(--border); background: #f5f5f5; border-radius: 4px; cursor: pointer; }
        .btn:hover { background: #ebebeb; }

        .legend { display:flex; align-items:center; gap: 16px; margin-top: 8px; }
        .legend-item { display:flex; align-items:center; gap: 8px; cursor: pointer; }
        .legend-swatch { width: 14px; height: 14px; border-radius: 3px; display:inline-block; }
        .legend-label { font-size: 13px; color: #555; }

        .chart-wrap { max-width: 480px; margin: 8px 0 16px; }
        .chart-actions { display:flex; justify-content:flex-end; gap:8px; margin-bottom:6px; }
        .btn-brand { background: var(--brand-blue); color: #fff; border: 1px solid var(--brand-blue); }
        .btn-brand:hover { background: #0e477f; border-color: #0e477f; }

        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid var(--border); padding: 8px; font-size: 14px; }
        th { background: #fafafa; }
        tbody tr[data-hidden="true"] { display:none; }

        .status-badge { padding: 2px 6px; border-radius: 10px; font-size: 12px; color: white; }
        .status-pendente { background: var(--brand-blue); }
        .status-concluida { background: var(--brand-blue-light); color: #0b1b2e; }

        .add-form { margin-top: 16px; }
        .add-form input[type="text"], .add-form textarea { width: 100%; max-width: 360px; padding: 6px; border: 1px solid var(--border); border-radius: 4px; }
        .add-form textarea { min-height: 80px; }
    </style>
</head>
<body>
    <header data-csrf="<?= htmlspecialchars($_SESSION['csrf']) ?>">
        <img src="<?= htmlspecialchars($logoFoto) ?>" alt="Logo" style="width:36px;height:36px;object-fit:cover;border-radius:50%" />
        <h1>MINHA REDE SOCIAL</h1>
        <nav style="margin-left:auto">
            <a href="tarefas.php">Tarefas</a>
            <a href="logout.php">Sair</a>
        </nav>
    </header>
    <div class="container">
        <h2>Minhas Tarefas</h2>

        <div class="chart-wrap">
            <div class="chart-actions">
                <button id="toggleFiltro" class="btn btn-brand">Alternar: Todos</button>
            </div>
            <canvas id="taskChart" width="480" height="480"></canvas>
            <div class="legend" id="chartLegend">
                <div class="legend-item" data-status="Pendente">
                    <span class="legend-swatch" style="background: var(--brand-blue);"></span>
                    <span class="legend-label">Pendentes</span>
                </div>
                <div class="legend-item" data-status="Concluída">
                    <span class="legend-swatch" style="background: var(--brand-blue-light);"></span>
                    <span class="legend-label">Concluídas</span>
                </div>
            </div>
        </div>

        <div class="controls">
            <label for="filterStatus">Filtrar status:</label>
            <select id="filterStatus">
                <option value="Todos">Todos</option>
                <option value="Pendente">Pendente</option>
                <option value="Concluída">Concluída</option>
            </select>
            <input type="text" id="searchTitle" placeholder="Buscar por título" />
            <button class="btn" id="btnBuscar">Buscar</button>
            <button class="btn" id="btnLimpar">Limpar</button>
        </div>

        <table id="taskTable">
            <thead>
                <tr>
                    <th>Título</th>
                    <th>Descrição</th>
                    <th>Status</th>
                    <th>Data Criação</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <!-- Linhas geradas dinamicamente -->
            </tbody>
        </table>

        <div class="add-form">
            <h3>Adicionar Tarefa</h3>
            <label for="novoTitulo">Título:</label><br />
            <input type="text" id="novoTitulo" /><br /><br />
            <label for="novaDescricao">Descrição:</label><br />
            <textarea id="novaDescricao"></textarea><br /><br />
            <button class="btn" id="btnAdicionar">Adicionar</button>
        </div>
    </div>

    <script>
        // Dados iniciais vindos do servidor
        let tarefas = <?= json_encode($tarefas, JSON_UNESCAPED_UNICODE) ?>;
        const csrf = document.querySelector('header').dataset.csrf;

        // Render da tabela
        const tbody = document.querySelector('#taskTable tbody');
        function renderTable(list) {
            tbody.innerHTML = '';
            list.forEach(t => {
                const tr = document.createElement('tr');
                tr.dataset.status = t.status;
                tr.innerHTML = `
                    <td>${escapeHtml(t.titulo)}</td>
                    <td>${escapeHtml(t.descricao)}</td>
                    <td><span class="status-badge ${t.status === 'Pendente' ? 'status-pendente' : 'status-concluida'}">${t.status}</span></td>
                    <td>${t.criadoEm}</td>
                    <td>
                        ${t.status === 'Pendente' ? `<button class="btn btn-concluir" data-id="${t.id}">Concluir</button>` : ''}
                        <button class="btn btn-editar" data-id="${t.id}">Editar</button>
                        <button class="btn btn-excluir" data-id="${t.id}">Excluir</button>
                    </td>
                `;
                tbody.appendChild(tr);
            });
        }

        function escapeHtml(str) {
            return String(str)
                .replaceAll('&', '&amp;')
                .replaceAll('<', '&lt;')
                .replaceAll('>', '&gt;')
                .replaceAll('"', '&quot;')
                .replaceAll("'", '&#39;');
        }

        // Chart.js configuração
        const ctx = document.getElementById('taskChart').getContext('2d');
        function getCounts(list) {
            const p = list.filter(t => t.status === 'Pendente').length;
            const c = list.filter(t => t.status === 'Concluída').length;
            return { pendentes: p, concluidas: c };
        }

        let chart;
        function renderChart() {
            const { pendentes, concluidas } = getCounts(tarefas);
            const data = {
                labels: ['Pendentes', 'Concluídas'],
                datasets: [{
                    data: [pendentes, concluidas],
                    backgroundColor: ['#0b3866', '#7aa5d6'],
                    hoverBackgroundColor: ['#0e477f', '#8fb5de'],
                    borderColor: ['#0b3866', '#7aa5d6'],
                    borderWidth: 1,
                    cutout: '60%',
                }]
            };
            const options = {
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => {
                                const total = ctx.dataset.data.reduce((a, b) => a + b, 0) || 1;
                                const val = ctx.parsed;
                                const pct = Math.round((val / total) * 100);
                                return `${ctx.label}: ${val} (${pct}%)`;
                            }
                        }
                    }
                },
                onClick: (evt, elements) => {
                    if (!elements.length) return;
                    const idx = elements[0].index;
                    const status = idx === 0 ? 'Pendente' : 'Concluída';
                    filterByStatus(status);
                    document.getElementById('filterStatus').value = status;
                    cycle = status; updateToggleLabel();
                },
                responsive: true,
                maintainAspectRatio: false,
            };
            const centerText = {
                id: 'centerText',
                afterDraw(chart) {
                    const { ctx, chartArea: { left, right, top, bottom } } = chart;
                    const data = chart.data.datasets[0].data;
                    const total = data.reduce((a, b) => a + b, 0);
                    const pend = data[0] || 0;
                    const concl = data[1] || 0;
                    const x = (left + right) / 2;
                    const y = (top + bottom) / 2;
                    ctx.save();
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillStyle = '#0b3866';
                    // Linha 1: Total
                    ctx.font = 'bold 16px Arial';
                    ctx.fillText(`Total: ${total}`, x, y - 10);
                    // Linhas 2 e 3: Pendentes/Concluídas
                    ctx.font = '12px Arial';
                    ctx.fillText(`Pendentes: ${pend}`, x, y + 8);
                    ctx.fillText(`Concluídas: ${concl}`, x, y + 24);
                    ctx.restore();
                }
            };
            if (chart) chart.destroy();
            chart = new Chart(ctx, { type: 'doughnut', data, options, plugins: [centerText] });
        }

        // Filtros
        const selectStatus = document.getElementById('filterStatus');
        const inputSearch = document.getElementById('searchTitle');
        document.getElementById('btnBuscar').addEventListener('click', () => applyFilters());
        document.getElementById('btnLimpar').addEventListener('click', () => {
            selectStatus.value = 'Todos';
            inputSearch.value = '';
            applyFilters();
        });
        selectStatus.addEventListener('change', () => { cycle = selectStatus.value; applyFilters(); updateToggleLabel(); });
        inputSearch.addEventListener('keydown', (e) => { if (e.key === 'Enter') applyFilters(); });

        function filterByStatus(status) {
            Array.from(tbody.querySelectorAll('tr')).forEach(tr => {
                const match = status === 'Todos' || tr.dataset.status === status;
                tr.dataset.hidden = match ? 'false' : 'true';
            });
        }
        function filterByText(text) {
            const q = text.trim().toLowerCase();
            Array.from(tbody.querySelectorAll('tr')).forEach(tr => {
                const title = tr.children[0].textContent.toLowerCase();
                const match = !q || title.includes(q);
                tr.dataset.hidden = match && tr.dataset.hidden !== 'true' ? 'false' : 'true';
            });
        }
        function applyFilters() {
            Array.from(tbody.querySelectorAll('tr')).forEach(tr => tr.dataset.hidden = 'false');
            filterByStatus(selectStatus.value);
            filterByText(inputSearch.value);
        }

        // Legend interativa
        document.getElementById('chartLegend').addEventListener('click', (e) => {
            const item = e.target.closest('.legend-item');
            if (!item) return;
            const status = item.dataset.status;
            filterByStatus(status);
            selectStatus.value = status; cycle = status; updateToggleLabel();
        });

        // Alternar filtro por botão
        let cycle = 'Todos';
        function updateToggleLabel(){ document.getElementById('toggleFiltro').textContent = 'Alternar: ' + cycle; }
        document.getElementById('btnLimpar').addEventListener('click', () => { cycle='Todos'; updateToggleLabel(); });
        document.getElementById('toggleFiltro').addEventListener('click', () => {
            cycle = cycle === 'Todos' ? 'Pendente' : cycle === 'Pendente' ? 'Concluída' : 'Todos';
            selectStatus.value = cycle;
            applyFilters();
            updateToggleLabel();
        });

        // Ações da tabela
        tbody.addEventListener('click', (e) => {
            const btn = e.target.closest('button');
            if (!btn) return;
            const id = btn.dataset.id;
            const idx = tarefas.findIndex(t => t.id === id);
            if (idx < 0) return;
            if (btn.classList.contains('btn-concluir')) {
                tarefas[idx].status = 'Concluída';
                saveTasks(tarefas);
                syncConcluir(id);
            } else if (btn.classList.contains('btn-editar')) {
                const novoTitulo = prompt('Novo título:', tarefas[idx].titulo);
                if (novoTitulo === null) return;
                const novaDesc = prompt('Nova descrição:', tarefas[idx].descricao);
                if (novaDesc === null) return;
                syncEditar(id, novoTitulo.trim(), novaDesc.trim());
            } else if (btn.classList.contains('btn-excluir')) {
                if (confirm('Excluir tarefa?')) {
                    syncExcluir(id);
                }
            }
        });

        // Adicionar tarefa
        document.getElementById('btnAdicionar').addEventListener('click', () => {
            const titulo = document.getElementById('novoTitulo').value.trim();
            const descricao = document.getElementById('novaDescricao').value.trim();
            if (!titulo) { alert('Informe um título.'); return; }
            syncAdd(titulo, descricao);
        });

        // Comunicação com o servidor
        async function reloadFromServer() {
            const r = await fetch('tarefas.php?ajax=1');
            const j = await r.json();
            if (j && j.ok) {
                tarefas = j.tarefas || [];
                renderTable(tarefas);
                renderChart();
                applyFilters();
            }
        }

        async function syncAdd(titulo, descricao) {
            const r = await fetch('tarefas.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: new URLSearchParams({ action:'add', csrf, titulo, descricao }) });
            const j = await r.json().catch(()=>({ok:false}));
            if (!j.ok) { alert('Falha ao adicionar tarefa'); return; }
            document.getElementById('novoTitulo').value='';
            document.getElementById('novaDescricao').value='';
            reloadFromServer();
        }
        async function syncConcluir(id) {
            const r = await fetch('tarefas.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: new URLSearchParams({ action:'concluir', csrf, id }) });
            const j = await r.json().catch(()=>({ok:false}));
            if (!j.ok) { alert('Falha ao concluir tarefa'); return; }
            reloadFromServer();
        }
        async function syncEditar(id, titulo, descricao) {
            if (!titulo) { alert('Título obrigatório'); return; }
            const r = await fetch('tarefas.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: new URLSearchParams({ action:'editar', csrf, id, titulo, descricao }) });
            const j = await r.json().catch(()=>({ok:false}));
            if (!j.ok) { alert('Falha ao editar tarefa'); return; }
            reloadFromServer();
        }
        async function syncExcluir(id) {
            const r = await fetch('tarefas.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: new URLSearchParams({ action:'excluir', csrf, id }) });
            const j = await r.json().catch(()=>({ok:false}));
            if (!j.ok) { alert('Falha ao excluir tarefa'); return; }
            reloadFromServer();
        }

        // Inicialização
        renderTable(tarefas);
        renderChart();
        applyFilters();
        updateToggleLabel();
    </script>
</body>
</html>
