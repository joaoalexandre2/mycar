<?php

/*
 * Processo auxiliar do ConcorrenciaPneuTest: faz o papel da "requisição A" de uma
 * montagem de pneu. Com uma conexão própria ao MySQL, repete o que o PneuController::montar
 * faz (trava o pneu, confere se a posição está ocupada, também com FOR UPDATE), avisa
 * "TRAVADO" e só grava a montagem e confirma depois de alguns segundos. Enquanto isso, o
 * teste tenta a "requisição B" (outro pneu, mesma posição do mesmo veículo) pela API.
 *
 * Tudo vem por variáveis de ambiente: CR_DSN, CR_USUARIO, CR_SENHA, CR_PNEU, CR_VEICULO,
 * CR_POSICAO, CR_CONTA e CR_SEGURAR (segundos entre a conferência e a gravação).
 * Como o controller, grava o histórico (movimentação) antes de mudar o pneu: isso deixa a
 * transação de A "mais pesada" que a de B, e é B (a API) que o MySQL derruba num deadlock.
 * Se o banco derrubar a transação (deadlock), a saída é "ERRO: ..." e o código de saída 0:
 * o teste decide se isso é aceitável.
 */

$env = fn (string $nome) => getenv($nome) === false ? null : getenv($nome);

$pdo = new PDO($env('CR_DSN'), $env('CR_USUARIO'), $env('CR_SENHA') ?? '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

try {
    $pdo->beginTransaction();

    $trava = $pdo->prepare('select id from pneus where id = ? for update');
    $trava->execute([(int) $env('CR_PNEU')]);

    $ocupada = $pdo->prepare("select id from pneus where veiculo_conta_id = ? and situacao = 'em_uso' and posicao = ? for update");
    $ocupada->execute([(int) $env('CR_VEICULO'), $env('CR_POSICAO')]);

    if ($ocupada->fetch()) {
        $pdo->rollBack();
        echo "OCUPADA\n";
        exit(0);
    }

    $agora = gmdate('Y-m-d H:i:s');
    $historico = $pdo->prepare("insert into pneu_movimentacoes (conta_id, pneu_id, veiculo_conta_id, tipo, posicao, realizado_em, created_at, updated_at) values (?, ?, ?, 'montagem', ?, ?, ?, ?)");
    // Várias linhas de histórico: a transação de A fica bem mais pesada que a de B.
    for ($i = 0; $i < 20; $i++) {
        $historico->execute([(int) $env('CR_CONTA'), (int) $env('CR_PNEU'), (int) $env('CR_VEICULO'), $env('CR_POSICAO'), $agora, $agora, $agora]);
    }

    echo "TRAVADO\n";
    fflush(STDOUT);

    sleep((int) ($env('CR_SEGURAR') ?? 2));

    $monta = $pdo->prepare("update pneus set situacao = 'em_uso', veiculo_conta_id = ?, posicao = ?, updated_at = ? where id = ?");
    $monta->execute([(int) $env('CR_VEICULO'), $env('CR_POSICAO'), gmdate('Y-m-d H:i:s'), (int) $env('CR_PNEU')]);

    $pdo->commit();

    echo "CONFIRMADO\n";
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo 'ERRO: ' . $e->getMessage() . "\n";
}
