<?php
session_start();
require_once 'config.php';

// Verifica login
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

// Estado e cidade selecionados (via GET)
$estadoSelecionado = $_GET['estado'] ?? '';
$cidadeSelecionada = $_GET['cidade'] ?? '';
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8" />
<title>Fila Zero - Home</title>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.3/dist/leaflet.css" />

<!-- Bootstrap CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />

<style>
  #map { height: 450px; margin-top: 15px; }
</style>
</head>
<body>
<div class="container mt-3">
    <h2>Olá, <?php echo htmlspecialchars($_SESSION['usuario_nome']); ?>! Selecione sua cidade:</h2>

    <form method="GET" class="mb-3">
        <div class="row g-2">
            <div class="col-md-3">
                <select name="estado" class="form-select" required onchange="this.form.submit()">
                    <option value="">Escolha o Estado</option>
                    <option value="AL" <?= $estadoSelecionado == 'AL' ? 'selected' : '' ?>>Alagoas</option>
                    <option value="SP" <?= $estadoSelecionado == 'SP' ? 'selected' : '' ?>>São Paulo</option>
                    <option value="RJ" <?= $estadoSelecionado == 'RJ' ? 'selected' : '' ?>>Rio de Janeiro</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="cidade" class="form-select" required onchange="this.form.submit()">
                    <option value="">Escolha a Cidade</option>
                    <?php
                    $cidadesPorEstado = [
                        'AL' => ['Maceió', 'Arapiraca', 'Palmeira dos Índios'],
                        'SP' => ['São Paulo', 'Campinas', 'Santos'],
                        'RJ' => ['Rio de Janeiro', 'Niterói', 'Petropolis'],
                    ];
                    if ($estadoSelecionado && isset($cidadesPorEstado[$estadoSelecionado])) {
                        foreach ($cidadesPorEstado[$estadoSelecionado] as $cidade) {
                            $sel = ($cidadeSelecionada == $cidade) ? 'selected' : '';
                            echo "<option value=\"$cidade\" $sel>$cidade</option>";
                        }
                    }
                    ?>
                </select>
            </div>
        </div>
    </form>

    <div id="map"></div>

    <!-- Modal -->
    <div class="modal fade" id="lotericaModal" tabindex="-1" aria-labelledby="lotericaModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="lotericaModalLabel">Detalhes da Lotérica</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
          </div>
          
          <div class="modal-body">
            <p><strong>Nome:</strong> <span id="modalNome"></span></p>
            <p><strong>Endereço:</strong> <span id="modalEndereco">Não disponível</span></p>
            <p><strong>Tempo estimado da fila:</strong> <span id="modalFila">Desconhecido</span></p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-success" id="btnAgendar">Agendar</button>
            <button type="button" class="btn btn-danger" id="btnCancelar">Cancelar</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
          </div>
        </div>
      </div>
    </div>
</div>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.3/dist/leaflet.js"></script>
<!-- Bootstrap JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
const usuarioIdLogado = <?php echo json_encode($_SESSION['usuario_id'] ?? null); ?>;
let agendamentosUsuario = [];
  // Busca endereço reverso pelo lat/lon usando Nominatim
  async function buscarEndereco(lat, lon) {
    try {
      const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lon}`);
      const data = await res.json();
      return data.display_name || 'Endereço não encontrado';
    } catch {
      return 'Erro ao obter endereço';
    }
  }

  // Carrega agendamentos para uma lotérica pelo api_id
  // ... (código anterior de buscarEndereco e carregarAgendamentos mantido, mas altere carregarAgendamentos para não atualizar modalFila)

async function carregarAgendamentos(api_id) {
    try {
        const res = await fetch(`buscar_agendamentos.php?api_id=${api_id}`);
        if (!res.ok) {
            const errorText = await res.text();
            console.error('Resposta do servidor:', errorText);
            throw new Error('Resposta não OK: ' + res.status + ' - ' + errorText);
        }
        const data = await res.json();
        if (data.success) {
            atualizarListaAgendamentos(data.data);
            return data.data;
        } else {
            throw new Error(data.error || 'Erro desconhecido');
        }
    } catch (error) {
        console.error('Erro em carregarAgendamentos:', error);
        atualizarListaAgendamentos([]);
        return [];
    }
}

  let map;
  let markers = [];
  let lotericaSelecionada = null;
  let pollingInterval = null;

  function limparMarkers() {
    markers.forEach(m => map.removeLayer(m));
    markers = [];
  }

  // Atualiza lista HTML de agendamentos no modal
  function atualizarListaAgendamentos(agendamentos) {
    agendamentoUsuario = null; // Reseta
    let listaHTML = '<ul style="max-height:150px; overflow-y:auto; padding-left: 20px;">';
    if (agendamentos.length === 0) {
        listaHTML += '<li>Nenhum agendamento na fila.</li>';
    } else {
        agendamentos.forEach((a, i) => {
            const isUsuarioLogado = a.usuario_id === usuarioIdLogado;
            if (isUsuarioLogado) {
                agendamentoUsuario = a; // Armazena o agendamento do usuário
            }
            listaHTML += `<li>#${i + 1} - ${a.usuario_nome} (agendado para ${new Date(a.horario).toLocaleString()})${isUsuarioLogado ? ' <strong>(Você)</strong>' : ''}</li>`;
        });
    }
    listaHTML += '</ul>';

    let divAgendamentos = document.getElementById('listaAgendamentos');
    if (!divAgendamentos) {
        divAgendamentos = document.createElement('div');
        divAgendamentos.id = 'listaAgendamentos';
        divAgendamentos.style = "margin-top:10px; border:1px solid #ccc; padding:10px; border-radius:4px;";
        document.querySelector('#lotericaModal .modal-body').appendChild(divAgendamentos);
    }
    divAgendamentos.innerHTML = `<h6>Agendamentos na Fila:</h6>${listaHTML}`;

    // Habilita/desabilita botão Cancelar
    const btnCancelar = document.getElementById('btnCancelar');
    btnCancelar.disabled = !agendamentoUsuario; // Desativa se não houver agendamento do usuário
}

  // Inicia polling para atualizar agendamentos a cada 10s
  function iniciarPollingAgendamentos(api_id) {
    if (pollingInterval) clearInterval(pollingInterval);
    pollingInterval = setInterval(async () => {
      const agendamentos = await carregarAgendamentos(api_id);
      atualizarListaAgendamentos(agendamentos);
    }, 10000);
  }

  // Para o polling dos agendamentos
  function pararPolling() {
    if (pollingInterval) {
      clearInterval(pollingInterval);
      pollingInterval = null;
    }
  }

  // Carrega lotéricas da API e coloca no mapa
  function carregarMapaComLotericas(estado, cidade) {
    fetch(`buscar_loterias_api.php?estado=${estado}&cidade=${encodeURIComponent(cidade)}`)
      .then(res => res.json())
      .then(data => {
        if (data.error) {
          alert('Erro na API: ' + data.error);
          return;
        }
        if (!data.length) {
          alert('Nenhuma lotérica encontrada nesta cidade.');
          return;
        }

        if (map) {
          map.setView([data[0].lat, data[0].lon], 13);
          limparMarkers();
        } else {
          map = L.map('map').setView([data[0].lat, data[0].lon], 13);
          L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
          }).addTo(map);
        }

        data.forEach(lot => {
          const marker = L.marker([lot.lat, lot.lon]).addTo(map);
          marker.on('click', async () => {
            lotericaSelecionada = lot;
            document.getElementById('modalNome').textContent = lot.name || 'Sem nome';
            document.getElementById('modalEndereco').textContent = 'Carregando endereço...';
            document.getElementById('modalFila').textContent = 'Carregando fila...';

            try {
              const endereco = await buscarEndereco(lot.lat, lot.lon);
              document.getElementById('modalEndereco').textContent = endereco;
              const agendamentos = await carregarAgendamentos(lot.id);
              atualizarListaAgendamentos(agendamentos);
              iniciarPollingAgendamentos(lot.id);
            } catch (error) {
              console.error('Erro ao carregar dados:', error);
              document.getElementById('modalEndereco').textContent = 'Erro ao obter endereço';
              document.getElementById('modalFila').textContent = 'Erro ao carregar fila';
            }

            const modal = new bootstrap.Modal(document.getElementById('lotericaModal'));
            modal.show();
          });

          markers.push(marker);
        });
      })
      .catch(() => alert('Erro ao carregar lotéricas'));
  }

  // Evento para recarregar mapa ao mudar a cidade
  document.querySelector('select[name="cidade"]').addEventListener('change', function () {
    const estado = document.querySelector('select[name="estado"]').value;
    const cidade = this.value;
    if (estado && cidade) {
      carregarMapaComLotericas(estado, cidade);
    }
  });

  // Inicializa mapa e busca lotéricas na carga da página
  window.addEventListener('load', () => {
    const estado = "<?php echo $estadoSelecionado; ?>";
    const cidade = "<?php echo $cidadeSelecionada; ?>";
    if (estado && cidade) {
      carregarMapaComLotericas(estado, cidade);
    } else {
      map = L.map('map').setView([-14.235, -51.9253], 4);
      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
      }).addTo(map);
    }
  });

  // Evento para agendar horário na lotérica selecionada
document.getElementById('btnAgendar').addEventListener('click', async () => {
    if (!lotericaSelecionada || !lotericaSelecionada.id) {
        console.warn('Nenhuma lotérica selecionada ou ID inválido', lotericaSelecionada);
        alert('Nenhuma lotérica selecionada ou ID inválido');
        return;
    }

    const api_id = lotericaSelecionada.id; // Mantém como string/number original para BIGINT
    if (!api_id || isNaN(Number(api_id))) {
        console.warn('ID da lotérica inválido:', api_id);
        alert('ID da lotérica inválido');
        return;
    }

    try {
        console.log('Enviando agendamento para lotérica (api_id):', api_id);
        const response = await fetch('agendar.php', {
            method: 'POST',
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                api_id: api_id, // Envia como é (string ou number)
                horario: new Date().toISOString()
            })
        });

        const errorText = await response.text(); // Lê texto bruto primeiro
        if (!response.ok) {
            console.error('Resposta do servidor (HTTP ' + response.status + '):', errorText || 'Resposta vazia');
            throw new Error(`Erro HTTP! Status: ${response.status}\nResposta: ${errorText || 'Resposta vazia'}`);
        }

        const data = JSON.parse(errorText); // Tenta parsear como JSON
        if (data.success) {
            alert('Agendamento realizado com sucesso!');
            const agendamentos = await carregarAgendamentos(api_id);
            atualizarListaAgendamentos(agendamentos);
        } else {
            throw new Error(data.error || 'Erro desconhecido ao agendar');
        }
    } catch (error) {
        console.error('Erro ao agendar:', error);
        alert('Erro ao agendar: ' + error.message);
    }
});

  // Botão cancelar fecha modal e para polling
document.getElementById('btnCancelar').addEventListener('click', async () => {
    if (!lotericaSelecionada || !agendamentoUsuario) {
        alert('Você não tem um agendamento para cancelar nesta lotérica');
        return;
    }

    try {
        const response = await fetch('excluir_agendamento.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                agendamento_id: agendamentoUsuario.id
            })
        });

        const errorText = await response.text();
        if (!response.ok) {
            console.error('Resposta do servidor (HTTP ' + response.status + '):', errorText || 'Resposta vazia');
            throw new Error(`Erro HTTP! Status: ${response.status}\nResposta: ${errorText || 'Resposta vazia'}`);
        }

        const data = JSON.parse(errorText);
        if (data.success) {
            alert('Agendamento cancelado com sucesso!');
            const agendamentos = await carregarAgendamentos(lotericaSelecionada.id);
            atualizarListaAgendamentos(agendamentos);
        } else {
            throw new Error(data.error || 'Erro desconhecido ao cancelar');
        }
    } catch (error) {
        console.error('Erro ao cancelar:', error);
        alert('Erro ao cancelar: ' + error.message);
    }
});

  // Para polling quando modal for fechado
  document.getElementById('lotericaModal').addEventListener('hidden.bs.modal', () => {
    pararPolling();
    const divAgendamentos = document.getElementById('listaAgendamentos');
    if (divAgendamentos) divAgendamentos.remove();  // Limpa para próxima abertura
  });
</script>


</body>
</html>