<?php

/*
 * Processo auxiliar do ConcorrenciaReservaTest: faz o papel da "requisição A"
 * no meio do caminho. Com uma conexão própria ao MySQL, abre uma transação,
 * trava a linha (do veículo ou do motorista) como o UsoVeiculoController faz,
 * grava uma reserva, avisa "TRAVADO" na saída e só confirma depois de alguns
 * segundos. Enquanto isso, o teste tenta a "requisição B" pela API.
 *
 * Tudo vem por variáveis de ambiente, para não depender do .env:
 *   CR_DSN, CR_USUARIO, CR_SENHA   conexão
 *   CR_TRAVAR                      "veiculos_conta" ou "motoristas"
 *   CR_TRAVAR_ID                   id da linha travada
 *   CR_CONTA, CR_VEICULO, CR_MOTORISTA
 *   CR_INICIO, CR_FIM              período da reserva (como fica gravado)
 *   CR_SEGURAR                     segundos com a trava antes do commit
 */

$env = fn (string $nome) => getenv($nome) === false ? null : getenv($nome);

$tabela = $env('CR_TRAVAR');
if (!in_array($tabela, ['veiculos_conta', 'motoristas'], true)) {
    fwrite(STDERR, "CR_TRAVAR inválido\n");
    exit(2);
}

$pdo = new PDO($env('CR_DSN'), $env('CR_USUARIO'), $env('CR_SENHA') ?? '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

$pdo->beginTransaction();

$trava = $pdo->prepare("select id from {$tabela} where id = ? for update");
$trava->execute([(int) $env('CR_TRAVAR_ID')]);

$agora = gmdate('Y-m-d H:i:s');
$insere = $pdo->prepare(
    'insert into usos_veiculo (conta_id, veiculo_conta_id, motorista_id, inicio_previsto, fim_previsto, status, origem, finalidade, created_at, updated_at)
     values (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$insere->execute([
    (int) $env('CR_CONTA'),
    (int) $env('CR_VEICULO'),
    $env('CR_MOTORISTA') ? (int) $env('CR_MOTORISTA') : null,
    $env('CR_INICIO'),
    $env('CR_FIM'),
    'agendado',
    'agenda',
    'requisição A (teste de concorrência)',
    $agora,
    $agora,
]);

echo "TRAVADO\n";
fflush(STDOUT);

sleep((int) ($env('CR_SEGURAR') ?? 2));

$pdo->commit();

echo "CONFIRMADO\n";
