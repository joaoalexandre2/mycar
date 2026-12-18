<?php

use App\Http\Controllers\AbastecimentoController;
use App\Http\Controllers\AcessosFrotaController;
use App\Http\Controllers\AdminConteudoController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AtendimentoEsteticaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogoEsteticaController;
use App\Http\Controllers\CatalogoPecasController;
use App\Http\Controllers\CentroCustoController;
use App\Http\Controllers\ChecklistModeloController;
use App\Http\Controllers\ChecklistUsoController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CodigoPecaController;
use App\Http\Controllers\ComparadorController;
use App\Http\Controllers\ConfiguracaoController;
use App\Http\Controllers\ContaController;
use App\Http\Controllers\ContaVeiculoController;
use App\Http\Controllers\DespesaAvulsaController;
use App\Http\Controllers\DespesaController;
use App\Http\Controllers\DocumentoController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\FichaTecnicaContaController;
use App\Http\Controllers\FichaTecnicaController;
use App\Http\Controllers\FinanceiroEsteticaController;
use App\Http\Controllers\FipeController;
use App\Http\Controllers\FotoEsteticaController;
use App\Http\Controllers\FotoServirController;
use App\Http\Controllers\FotoVeiculoContaController;
use App\Http\Controllers\GrupoUsuarioController;
use App\Http\Controllers\HistoricoEsteticaController;
use App\Http\Controllers\ImagemModeloController;
use App\Http\Controllers\ImplementoController;
use App\Http\Controllers\LeituraHodometroController;
use App\Http\Controllers\ManutencaoController;
use App\Http\Controllers\MeusMycarsController;
use App\Http\Controllers\ModeloGrupoController;
use App\Http\Controllers\MotivoTrocaCentroController;
use App\Http\Controllers\MotoristaController;
use App\Http\Controllers\MultaController;
use App\Http\Controllers\OcorrenciaController;
use App\Http\Controllers\OcorrenciaFotoController;
use App\Http\Controllers\OrdemServicoController;
use App\Http\Controllers\PainelFrotaController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PessoaFrotaController;
use App\Http\Controllers\PneuController;
use App\Http\Controllers\QrVeiculoController;
use App\Http\Controllers\RefrigeracaoCorretivaController;
use App\Http\Controllers\RefrigeracaoEquipamentoController;
use App\Http\Controllers\RefrigeracaoEstoqueController;
use App\Http\Controllers\RefrigeracaoFabricanteController;
use App\Http\Controllers\RefrigeracaoModeloController;
use App\Http\Controllers\RefrigeracaoPlanoPreventivoController;
use App\Http\Controllers\RefrigeracaoPreventivaController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\RelatorioController;
use App\Http\Controllers\SeguroController;
use App\Http\Controllers\ServicoController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\SugestaoController;
use App\Http\Controllers\UsoVeiculoController;
use App\Http\Controllers\UsoVeiculoImportController;
use App\Http\Controllers\VeiculoController;
use App\Http\Controllers\VeiculoFichaController;
use App\Http\Controllers\VeiculoPecaController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Autenticação
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// Healthcheck usado pelo deploy (scripts/deploy.sh): confirma que a app responde e que o banco está acessível.
Route::get('/health', function () {
    try {
        DB::select('select 1');

        return response()->json(['status' => 'ok']);
    } catch (Throwable) {
        return response()->json(['status' => 'erro', 'motivo' => 'banco'], 503);
    }
})->name('health');

// Login com Google/Facebook: o redirect devolve a URL do provedor; o callback
// volta para o frontend com um código de uso único, trocado por token.
Route::get('/auth/{provedor}/redirect', [SocialAuthController::class, 'redirecionar'])
    ->where('provedor', 'google|facebook')->middleware('throttle:20,1');
Route::get('/auth/{provedor}/callback', [SocialAuthController::class, 'callback'])
    ->where('provedor', 'google|facebook')->middleware('throttle:20,1');
Route::post('/auth/social/trocar', [SocialAuthController::class, 'trocar'])->middleware('throttle:20,1');

// Cadastro de uma nova conta + usuário dela: oficina (padrão), pessoa ou frota.
Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:5,1');
Route::post('/email/reenviar', [RegisterController::class, 'reenviar'])->middleware('throttle:5,1');

// Link clicado a partir do e-mail de confirmação (assinado, sem precisar de token).
Route::get('/email/verificar/{id}/{hash}', [EmailVerificationController::class, 'confirmar'])
    ->middleware('signed')
    ->name('verificacao.confirmar');

// Esqueci minha senha
Route::post('/password/esqueci', [PasswordResetController::class, 'enviar'])->middleware('throttle:5,1');
Route::post('/password/redefinir', [PasswordResetController::class, 'redefinir'])->middleware('throttle:5,1');

// Foto do álbum de um veículo: link assinado e temporário (o <img> não manda token).
Route::get('/fotos/{foto}/{tipo}', [FotoServirController::class, 'mostrar'])
    ->middleware(['signed:relative', 'throttle:120,1'])
    ->name('fotos.mostrar');

// Foto livre de um modelo do catálogo (Wikimedia): pública, sem dado de usuário.
Route::get('/imagens-modelos/{slug}', [ImagemModeloController::class, 'mostrar'])
    ->where('slug', '[a-z0-9-]+')
    ->middleware('throttle:240,1');

// Foto do hodômetro de um uso da frota: também por link assinado e temporário.
Route::get('/hodometros/{uso}/{momento}', [FotoServirController::class, 'hodometro'])
    ->where('momento', 'saida|chegada')
    ->middleware(['signed:relative', 'throttle:120,1'])
    ->name('hodometros.mostrar');

// Nota fiscal ou recibo de um serviço: também por link assinado e temporário.
Route::get('/servicos/anexos/{anexo}', [FotoServirController::class, 'servicoAnexo'])
    ->middleware(['signed:relative', 'throttle:120,1'])
    ->name('servicos.anexos.mostrar');

// Comprovante e foto do hodômetro de um abastecimento: também por link assinado e temporário.
Route::get('/abastecimentos/{abastecimento}/{tipo}', [FotoServirController::class, 'abastecimento'])
    ->where('tipo', 'comprovante|hodometro')
    ->middleware(['signed:relative', 'throttle:120,1'])
    ->name('abastecimentos.fotos.mostrar');

// Foto de uma ocorrência da frota: também por link assinado e temporário.
Route::get('/ocorrencias/fotos/{foto}', [FotoServirController::class, 'ocorrencia'])
    ->middleware(['signed:relative', 'throttle:120,1'])
    ->name('ocorrencias.fotos.mostrar');

// Imagem anexada a uma sugestão: também por link assinado e temporário.
Route::get('/sugestoes/anexos/{anexo}', [FotoServirController::class, 'anexoDeSugestao'])
    ->middleware(['signed:relative', 'throttle:120,1'])
    ->name('sugestoes.anexo');

// Painel do operador da plataforma: só quem foi promovido por `admin:promover`.
Route::middleware(['auth.token', 'super.admin'])->prefix('admin')->group(function () {
    Route::get('/sugestoes', [SugestaoController::class, 'todas']);
    Route::put('/sugestoes/{id}', [SugestaoController::class, 'atualizar']);
    Route::get('/resumo', [AdminController::class, 'resumo']);
    Route::get('/contas', [AdminController::class, 'contas']);
    Route::get('/contas/{id}/conteudo', [AdminConteudoController::class, 'mostrar'])->middleware('throttle:60,1');
    Route::get('/acessos', [AdminConteudoController::class, 'acessos']);
    Route::post('/contas/{id}/reenviar-confirmacao', [AdminController::class, 'reenviarConfirmacao'])
        ->middleware('throttle:10,1');
});

Route::middleware('auth.token')->group(function () {
    // Comum a todos os perfis
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/me', [ConfiguracaoController::class, 'atualizarPerfil']);
    Route::put('/me/aparencia', [ConfiguracaoController::class, 'atualizarAparencia']);
    Route::put('/me/foto', [ConfiguracaoController::class, 'atualizarFoto'])->middleware('throttle:20,1');
    Route::delete('/me/foto', [ConfiguracaoController::class, 'removerFoto']);

    // Sugestões para a equipe do MyCar (todos os perfis)
    Route::get('/sugestoes', [SugestaoController::class, 'index']);
    Route::post('/sugestoes', [SugestaoController::class, 'store'])->middleware('throttle:10,1');
    Route::put('/me/senha', [ConfiguracaoController::class, 'alterarSenha'])->middleware('throttle:10,1');

    // Os vários MyCar do mesmo e-mail (oficina, pessoa, frota): listar, criar e trocar.
    Route::get('/meus-mycars', [MeusMycarsController::class, 'index']);
    Route::post('/meus-mycars', [MeusMycarsController::class, 'store'])->middleware('throttle:10,1');
    Route::post('/meus-mycars/{id}/ativar', [MeusMycarsController::class, 'ativar'])
        ->where('id', 'principal|[0-9]+');

    // Tabela FIPE (consulta pública, sem dados de nenhuma conta)
    Route::get('/fipe/marcas', [FipeController::class, 'marcas']);
    Route::get('/fipe/marcas/{marca}/modelos', [FipeController::class, 'modelos']);
    // Ano antes do modelo: anos da marca e, escolhido o ano, só os modelos dele.
    Route::get('/fipe/marcas/{marca}/anos', [FipeController::class, 'anosDaMarca']);
    Route::get('/fipe/marcas/{marca}/anos/{ano}/modelos', [FipeController::class, 'modelosDoAno'])
        ->where('ano', '[0-9]{4,5}-[0-9]');
    Route::get('/fipe/marcas/{marca}/modelos/{modelo}/anos', [FipeController::class, 'anos']);
    Route::get('/fipe/marcas/{marca}/modelos/{modelo}/anos/{ano}', [FipeController::class, 'valor']);

    // Perfil OFICINA: gestão da oficina e dos clientes dela
    Route::middleware('perfil:oficina')->group(function () {
        Route::get('/oficina', [ConfiguracaoController::class, 'mostrarOficina']);
        Route::put('/oficina', [ConfiguracaoController::class, 'atualizarOficina']);

        // Clientes
        Route::post('/clientes', [ClienteController::class, 'store']);
        Route::get('/clientes', [ClienteController::class, 'index']);
        Route::get('/clientes/{id}', [ClienteController::class, 'show']);
        Route::put('/clientes/{id}', [ClienteController::class, 'update']);
        Route::delete('/clientes/{id}', [ClienteController::class, 'destroy']);

        // Veiculos
        Route::post('/veiculos', [VeiculoController::class, 'store']);
        Route::get('/veiculos', [VeiculoController::class, 'index']);
        Route::get('/veiculos/{id}', [VeiculoController::class, 'show']);
        Route::put('/veiculos/{id}', [VeiculoController::class, 'update']);
        Route::delete('/veiculos/{id}', [VeiculoController::class, 'destroy']);
        Route::post('/veiculos/{id}/fipe', [VeiculoController::class, 'consultarFipe']);
        Route::get('/veiculos/{id}/historico', [VeiculoController::class, 'historico']);
        Route::get('/veiculos/{id}/ficha-tecnica', [FichaTecnicaController::class, 'show']);
        Route::put('/veiculos/{id}/ficha-tecnica', [FichaTecnicaController::class, 'update']);
        Route::get('/veiculos/{id}/pecas', [VeiculoPecaController::class, 'index']);
        Route::post('/veiculos/{id}/pecas', [VeiculoPecaController::class, 'store']);
        Route::delete('/veiculos/{id}/pecas/{pecaId}', [VeiculoPecaController::class, 'destroy']);

        // Ordem de Serviços
        Route::post('/ordens-servico', [OrdemServicoController::class, 'store']);
        Route::get('/ordens-servico/{id}', [OrdemServicoController::class, 'show']);
        Route::get('/ordens-servico', [OrdemServicoController::class, 'index']);
        Route::put('/ordens-servico/{id}', [OrdemServicoController::class, 'update']);
        Route::delete('/ordens-servico/{id}', [OrdemServicoController::class, 'destroy']);

        // Manutenções
        Route::get('/manutencoes', [ManutencaoController::class, 'index']);
        Route::post('/manutencoes', [ManutencaoController::class, 'store']);
        Route::get('/manutencoes/{id}', [ManutencaoController::class, 'show']);
        Route::put('/manutencoes/{id}', [ManutencaoController::class, 'update']);
        Route::delete('/manutencoes/{id}', [ManutencaoController::class, 'destroy']);
    });

    // Perfis PESSOA e FROTA, qualquer papel (o motorista da frota só consulta os veículos)
    Route::middleware('perfil:pessoa,frota')->prefix('conta')->group(function () {
        Route::get('/veiculos', [ContaVeiculoController::class, 'index']);
        Route::get('/veiculos/{id}', [ContaVeiculoController::class, 'show']);
    });

    // Perfis PESSOA (Cuidados com seu carro) e FROTA (administrador e gestor): veículos da própria conta
    Route::middleware(['perfil:pessoa,frota', 'papel:administrador,gestor'])->prefix('conta')->group(function () {
        Route::get('/resumo', [ContaController::class, 'resumo']);
        Route::get('/preferencias', [ContaController::class, 'preferencias']);
        Route::put('/preferencias', [ContaController::class, 'atualizarPreferencias']);

        Route::post('/veiculos', [ContaVeiculoController::class, 'store']);
        Route::put('/veiculos/{id}', [ContaVeiculoController::class, 'update']);
        Route::delete('/veiculos/{id}', [ContaVeiculoController::class, 'destroy']);
        Route::post('/veiculos/{id}/fipe', [ContaVeiculoController::class, 'consultarFipe']);

        Route::get('/despesas', [DespesaController::class, 'index']);
        Route::get('/despesas/avulsas', [DespesaAvulsaController::class, 'index']);
        Route::post('/despesas/avulsas', [DespesaAvulsaController::class, 'store']);
        Route::put('/despesas/avulsas/{id}', [DespesaAvulsaController::class, 'update']);
        Route::delete('/despesas/avulsas/{id}', [DespesaAvulsaController::class, 'destroy']);
        Route::get('/despesas/categorias', [DespesaAvulsaController::class, 'categorias']);
        Route::post('/despesas/categorias', [DespesaAvulsaController::class, 'criarCategoria']);
        Route::put('/despesas/categorias/{id}', [DespesaAvulsaController::class, 'atualizarCategoria']);
        Route::get('/comparador', [ComparadorController::class, 'index'])->middleware('throttle:20,1');
        Route::get('/pecas-catalogo', [CatalogoPecasController::class, 'index']);
        Route::get('/veiculos/{id}/fotos', [FotoVeiculoContaController::class, 'index']);
        Route::post('/veiculos/{id}/fotos', [FotoVeiculoContaController::class, 'store'])->middleware('throttle:60,1');
        Route::delete('/veiculos/{id}/fotos/{fotoId}', [FotoVeiculoContaController::class, 'destroy']);
        Route::put('/veiculos/{id}/fotos/{fotoId}/capa', [FotoVeiculoContaController::class, 'capa']);

        Route::get('/veiculos/{id}/ficha-tecnica', [FichaTecnicaContaController::class, 'show']);
        Route::put('/veiculos/{id}/ficha-tecnica', [FichaTecnicaContaController::class, 'update']);
        Route::post('/veiculos/{id}/codigos-pecas', [CodigoPecaController::class, 'store']);
        Route::delete('/veiculos/{id}/codigos-pecas/{codigoId}', [CodigoPecaController::class, 'destroy']);

        Route::get('/servicos', [ServicoController::class, 'index']);
        Route::post('/servicos', [ServicoController::class, 'store']);
        Route::put('/servicos/{id}', [ServicoController::class, 'update']);
        Route::delete('/servicos/{id}', [ServicoController::class, 'destroy']);
        Route::post('/servicos/{id}/anexos', [ServicoController::class, 'anexar']);
        Route::delete('/servicos/anexos/{anexo}', [ServicoController::class, 'removerAnexo']);

        Route::get('/veiculos/{id}/documentos', [DocumentoController::class, 'index']);
        Route::post('/veiculos/{id}/documentos', [DocumentoController::class, 'store']);
        Route::delete('/veiculos/{id}/documentos/{documentoId}', [DocumentoController::class, 'destroy']);

        Route::get('/veiculos/{id}/seguros', [SeguroController::class, 'index']);
        Route::post('/veiculos/{id}/seguros', [SeguroController::class, 'store']);
        Route::put('/veiculos/{id}/possui-seguro', [SeguroController::class, 'possui']);
        Route::delete('/veiculos/{id}/seguros/{seguroId}', [SeguroController::class, 'destroy']);

        Route::get('/veiculos/{id}/abastecimentos', [AbastecimentoController::class, 'index']);
        Route::post('/veiculos/{id}/abastecimentos', [AbastecimentoController::class, 'store']);
        Route::delete('/veiculos/{id}/abastecimentos/{abastecimentoId}', [AbastecimentoController::class, 'destroy']);
    });

    // FROTA, qualquer papel: o motorista só enxerga e opera as próprias reservas (filtrado no controller)
    Route::middleware('perfil:frota')->prefix('conta')->group(function () {
        Route::get('/usos', [UsoVeiculoController::class, 'index']);
        Route::post('/usos', [UsoVeiculoController::class, 'store']);
        Route::get('/usos/{id}', [UsoVeiculoController::class, 'show'])->whereNumber('id');
        // Ficha do veículo (motorista atual, manual de revisões, inventário): todos da frota leem.
        Route::get('/veiculos/{id}/ficha', [VeiculoFichaController::class, 'show']);
        Route::post('/usos/{id}/cancelar', [UsoVeiculoController::class, 'cancelar']);
        Route::post('/usos/{id}/saida', [UsoVeiculoController::class, 'saida'])->middleware('throttle:60,1');
        Route::post('/usos/{id}/chegada', [UsoVeiculoController::class, 'chegada'])->middleware('throttle:60,1');
        Route::post('/usos/{id}/foto/{momento}', [UsoVeiculoController::class, 'foto'])->middleware('throttle:60,1');
        // Leitura do km na foto com IA: só sugere o número, quem registra confirma.
        Route::post('/hodometro/leitura', [LeituraHodometroController::class, 'ler'])->middleware('throttle:20,1');
    });

    // Pessoas da frota e seus papéis: só o administrador
    Route::middleware(['perfil:frota', 'papel:administrador'])->prefix('conta')->group(function () {
        Route::get('/pessoas', [PessoaFrotaController::class, 'index']);
        Route::post('/pessoas', [PessoaFrotaController::class, 'store'])->middleware('throttle:10,1');
        Route::put('/pessoas/{id}/papel', [PessoaFrotaController::class, 'papel']);
        // Reenvia o convite (link novo para definir a senha) a quem ainda não entrou no sistema
        Route::post('/pessoas/{id}/convite', [PessoaFrotaController::class, 'reenviarConvite'])->middleware('throttle:20,1');
        // Liga o login (papel motorista) a um cadastro de motorista existente ou cria o cadastro a partir da pessoa
        Route::post('/pessoas/{id}/motorista', [PessoaFrotaController::class, 'ligarMotorista'])->middleware('throttle:20,1');
        // Trilha de quem mudou grupos, membros e papéis
        Route::get('/acessos-frota', [AcessosFrotaController::class, 'index']);
    });

    // FROTA: cada bloco exige uma permissão, dada pelo papel (administrador e gestor) ou por um grupo de usuários
    Route::middleware(['perfil:frota', 'permissao:grupos', 'menu:cadastros'])->prefix('conta')->group(function () {
        Route::get('/grupos-usuarios', [GrupoUsuarioController::class, 'index']);
        Route::post('/grupos-usuarios', [GrupoUsuarioController::class, 'store']);
        Route::put('/grupos-usuarios/{id}', [GrupoUsuarioController::class, 'update']);
        Route::delete('/grupos-usuarios/{id}', [GrupoUsuarioController::class, 'destroy']);

        // Modelos salvos pela frota para reusar na criação de grupos
        Route::get('/modelos-grupo', [ModeloGrupoController::class, 'index']);
        Route::post('/modelos-grupo', [ModeloGrupoController::class, 'store']);
        Route::delete('/modelos-grupo/{id}', [ModeloGrupoController::class, 'destroy']);
    });

    Route::middleware(['perfil:frota', 'permissao:centros_custo'])->prefix('conta')->group(function () {
        Route::get('/centros-custo', [CentroCustoController::class, 'index']);
        // A lista (GET) continua livre: os formulários de uso precisam dela mesmo com o menu escondido.
        // Relatório das trocas de centro de custo
        Route::get('/centros-custo/historico', [CentroCustoController::class, 'historico'])->middleware('menu:cadastros');
        Route::post('/centros-custo', [CentroCustoController::class, 'store'])->middleware('menu:cadastros');
        Route::put('/centros-custo/{id}', [CentroCustoController::class, 'update'])->middleware('menu:cadastros');
        Route::delete('/centros-custo/{id}', [CentroCustoController::class, 'destroy'])->middleware('menu:cadastros');
    });

    Route::middleware(['perfil:frota', 'permissao:motoristas'])->prefix('conta')->group(function () {
        Route::get('/motoristas', [MotoristaController::class, 'index']);
        Route::post('/motoristas', [MotoristaController::class, 'store'])->middleware('menu:cadastros');
        Route::put('/motoristas/{id}', [MotoristaController::class, 'update'])->middleware('menu:cadastros');
        Route::delete('/motoristas/{id}', [MotoristaController::class, 'destroy'])->middleware('menu:cadastros');
        // Convida o motorista a entrar no sistema (cria o login e envia o link para definir a senha)
        Route::post('/motoristas/{id}/acesso', [MotoristaController::class, 'convidar'])->middleware(['throttle:20,1', 'menu:cadastros']);
    });

    // Planilha de utilização: rotas fixas antes das com {id}
    Route::middleware(['perfil:frota', 'permissao:usos_importar'])->prefix('conta')->group(function () {
        Route::get('/usos/planilha-modelo', [UsoVeiculoImportController::class, 'modelo']);
        Route::post('/usos/importar', [UsoVeiculoImportController::class, 'importar'])->middleware('throttle:10,1');
    });

    Route::middleware(['perfil:frota', 'permissao:usos_corrigir'])->prefix('conta')->group(function () {
        Route::get('/usos/{id}/eventos', [UsoVeiculoController::class, 'eventos']);
        // Motivos de troca de centro de custo, cadastrados pela frota (o select da troca)
        Route::get('/motivos-troca-centro', [MotivoTrocaCentroController::class, 'index']);
        Route::post('/motivos-troca-centro', [MotivoTrocaCentroController::class, 'store']);
        Route::put('/motivos-troca-centro/{id}', [MotivoTrocaCentroController::class, 'update']);
        // Troca o centro de custo (inclusive de uso concluído); o anterior fica no histórico
        Route::put('/usos/{id}/centro-custo', [UsoVeiculoController::class, 'trocarCentro']);
        Route::get('/usos/{id}/centros-historico', [UsoVeiculoController::class, 'historicoDeCentros']);
    });

    // Editar, apagar uso e ajustar o km são só do administrador e do gestor (não passam por grupo)
    Route::middleware(['perfil:frota', 'papel:administrador,gestor'])->prefix('conta')->group(function () {
        Route::put('/usos/{id}', [UsoVeiculoController::class, 'update']);
        Route::delete('/usos/{id}', [UsoVeiculoController::class, 'destroy']);
        Route::put('/veiculos/{id}/km', [UsoVeiculoController::class, 'definirKm']);
        Route::put('/veiculos/{id}/ficha', [VeiculoFichaController::class, 'update']);
        Route::post('/veiculos/{id}/inventario', [VeiculoFichaController::class, 'criarItem']);
        Route::put('/veiculos/{id}/inventario/{itemId}', [VeiculoFichaController::class, 'atualizarItem']);
        Route::delete('/veiculos/{id}/inventario/{itemId}', [VeiculoFichaController::class, 'removerItem']);
    });

    // Ocorrências da frota: qualquer usuário da frota registra e acompanha (o motorista só as dele).
    Route::middleware('perfil:frota')->prefix('conta')->group(function () {
        Route::get('/ocorrencias', [OcorrenciaController::class, 'index']);
        Route::post('/ocorrencias', [OcorrenciaController::class, 'store']);
        Route::post('/ocorrencias/{id}/fotos', [OcorrenciaFotoController::class, 'store']);
    });

    // Checklist de saída e de devolução: o motorista faz o da própria reserva
    Route::middleware('perfil:frota')->prefix('conta')->group(function () {
        Route::get('/usos/{id}/checklist', [ChecklistUsoController::class, 'index']);
        Route::post('/usos/{id}/checklist', [ChecklistUsoController::class, 'store']);
        // QR Code do veículo: quem escaneia vê as reservas de hoje
        Route::get('/qr/{token}', [QrVeiculoController::class, 'resolver']);
    });

    // Pneus (Fase 3): leitura para toda a frota; cadastro, montagem, rodízio e medição só para administrador e gestor.
    Route::middleware('perfil:frota')->prefix('conta/pneus')->group(function () {
        Route::get('/', [PneuController::class, 'index']);
        Route::get('/{id}', [PneuController::class, 'show'])->whereNumber('id');

        Route::middleware('papel:administrador,gestor')->group(function () {
            Route::post('/', [PneuController::class, 'store']);
            Route::put('/{id}', [PneuController::class, 'update'])->whereNumber('id');

            Route::middleware('throttle:60,1')->group(function () {
                Route::post('/{id}/montar', [PneuController::class, 'montar'])->whereNumber('id');
                Route::post('/{id}/rodizio', [PneuController::class, 'rodizio'])->whereNumber('id');
                Route::post('/{id}/desmontar', [PneuController::class, 'desmontar'])->whereNumber('id');
                Route::post('/{id}/retorno-recapagem', [PneuController::class, 'retornoDaRecapagem'])->whereNumber('id');
                Route::post('/{id}/medicoes', [PneuController::class, 'medir'])->whereNumber('id');
            });
        });
    });

    // Refrigeração (Fase 1): leitura para toda a frota; cadastro e transferência só para administrador e gestor.
    Route::middleware('perfil:frota')->prefix('conta/refrigeracao')->group(function () {
        Route::get('/fabricantes', [RefrigeracaoFabricanteController::class, 'index']);
        Route::get('/modelos', [RefrigeracaoModeloController::class, 'index']);
        Route::get('/equipamentos', [RefrigeracaoEquipamentoController::class, 'index']);
        Route::get('/equipamentos/{id}', [RefrigeracaoEquipamentoController::class, 'show'])->whereNumber('id');
        Route::get('/planos', [RefrigeracaoPlanoPreventivoController::class, 'index']);
        Route::get('/preventivas', [RefrigeracaoPreventivaController::class, 'index']);

        Route::middleware('papel:administrador,gestor')->group(function () {
            Route::post('/planos', [RefrigeracaoPlanoPreventivoController::class, 'store']);
            Route::put('/planos/{id}', [RefrigeracaoPlanoPreventivoController::class, 'update'])->whereNumber('id');
            Route::post('/equipamentos/{id}/execucoes', [RefrigeracaoPreventivaController::class, 'registrarExecucao'])->whereNumber('id');
            Route::put('/equipamentos/{id}/execucoes/{execucaoId}', [RefrigeracaoPreventivaController::class, 'atualizarExecucao'])->whereNumber(['id', 'execucaoId']);
            Route::post('/equipamentos/{id}/corretivas', [RefrigeracaoCorretivaController::class, 'store'])->whereNumber('id');
            Route::put('/equipamentos/{id}/corretivas/{corretivaId}', [RefrigeracaoCorretivaController::class, 'update'])->whereNumber(['id', 'corretivaId']);
            Route::post('/equipamentos/{id}/estoque', [RefrigeracaoEstoqueController::class, 'store'])->whereNumber('id');
            Route::put('/equipamentos/{id}/estoque/{itemId}', [RefrigeracaoEstoqueController::class, 'update'])->whereNumber(['id', 'itemId']);
            Route::post('/fabricantes', [RefrigeracaoFabricanteController::class, 'store']);
            Route::put('/fabricantes/{id}', [RefrigeracaoFabricanteController::class, 'update'])->whereNumber('id');
            Route::post('/modelos', [RefrigeracaoModeloController::class, 'store']);
            Route::put('/modelos/{id}', [RefrigeracaoModeloController::class, 'update'])->whereNumber('id');
            Route::post('/equipamentos', [RefrigeracaoEquipamentoController::class, 'store']);
            Route::put('/equipamentos/{id}', [RefrigeracaoEquipamentoController::class, 'update'])->whereNumber('id');
            Route::post('/equipamentos/{id}/transferir', [RefrigeracaoEquipamentoController::class, 'transferir'])
                ->whereNumber('id')
                ->middleware('throttle:30,1');
        });
    });

    // Implementos (baú, carroceria...) presos a caminhões: a lista é livre; cadastrar é só de administrador e gestor.
    Route::middleware('perfil:frota')->prefix('conta')->group(function () {
        Route::get('/implementos', [ImplementoController::class, 'index']);
        Route::middleware('papel:administrador,gestor')->group(function () {
            Route::post('/implementos', [ImplementoController::class, 'store']);
            Route::put('/implementos/{id}', [ImplementoController::class, 'update']);
            Route::delete('/implementos/{id}', [ImplementoController::class, 'destroy']);
        });
    });

    // QR, multas, alertas e painel: só administrador e gestor
    Route::middleware(['perfil:frota', 'papel:administrador,gestor'])->prefix('conta')->group(function () {
        Route::post('/veiculos/{id}/qr', [QrVeiculoController::class, 'gerar']);
        Route::get('/multas', [MultaController::class, 'index']);
        Route::get('/multas/sugerir-responsavel', [MultaController::class, 'sugerir']);
        Route::post('/multas', [MultaController::class, 'store']);
        Route::put('/multas/{id}', [MultaController::class, 'update']);
        Route::delete('/multas/{id}', [MultaController::class, 'destroy']);
        Route::get('/alertas', [PainelFrotaController::class, 'alertas']);
        Route::get('/painel-frota', [PainelFrotaController::class, 'disponibilidade']);
        Route::get('/checklists/modelos', [ChecklistModeloController::class, 'index']);
        Route::post('/checklists/modelos', [ChecklistModeloController::class, 'store']);
        Route::put('/checklists/modelos/{id}', [ChecklistModeloController::class, 'update']);
        Route::delete('/checklists/modelos/{id}', [ChecklistModeloController::class, 'destroy']);
        Route::get('/relatorios', [RelatorioController::class, 'index']);
        Route::get('/relatorios/{tipo}', [RelatorioController::class, 'mostrar']);
        Route::get('/relatorios/{tipo}/csv', [RelatorioController::class, 'exportar']);
        Route::put('/ocorrencias/{id}', [OcorrenciaController::class, 'update']);
        Route::delete('/ocorrencias/{id}', [OcorrenciaController::class, 'destroy']);
        Route::delete('/ocorrencias/fotos/{foto}', [OcorrenciaFotoController::class, 'destroy']);
    });

    // Estética: pátio em etapas, serviços, pacotes, histórico por placa e financeiro
    Route::middleware('perfil:estetica')->prefix('estetica')->group(function () {
        Route::get('/servicos', [CatalogoEsteticaController::class, 'servicos']);
        Route::post('/servicos', [CatalogoEsteticaController::class, 'criarServico']);
        Route::put('/servicos/{id}', [CatalogoEsteticaController::class, 'atualizarServico']);
        Route::get('/pacotes', [CatalogoEsteticaController::class, 'pacotes']);
        Route::post('/pacotes', [CatalogoEsteticaController::class, 'criarPacote']);
        Route::delete('/pacotes/{id}', [CatalogoEsteticaController::class, 'removerPacote']);

        Route::get('/atendimentos', [AtendimentoEsteticaController::class, 'index']);
        Route::post('/atendimentos', [AtendimentoEsteticaController::class, 'store']);
        Route::get('/atendimentos/{id}', [AtendimentoEsteticaController::class, 'show']);
        Route::put('/atendimentos/{id}', [AtendimentoEsteticaController::class, 'atualizar']);
        Route::post('/atendimentos/{id}/avancar', [AtendimentoEsteticaController::class, 'avancar']);
        Route::delete('/atendimentos/{id}', [AtendimentoEsteticaController::class, 'destroy']);
        Route::post('/atendimentos/{id}/fotos', [FotoEsteticaController::class, 'store'])->middleware('throttle:60,1');

        Route::get('/placas/{placa}', [HistoricoEsteticaController::class, 'show']);
        Route::get('/financeiro', [FinanceiroEsteticaController::class, 'index']);
    });
});

// Foto do carro na estética: também por link assinado e temporário.
Route::get('/estetica/fotos/{foto}', [FotoEsteticaController::class, 'mostrar'])
    ->middleware(['signed:relative', 'throttle:120,1'])
    ->name('estetica.fotos.mostrar');
