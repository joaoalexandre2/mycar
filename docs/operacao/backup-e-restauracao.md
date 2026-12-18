# Backup e restauração do banco de produção

Produção roda em MySQL no VPS. Este documento vale para qualquer alteração de dados ou de schema em produção.

## Como o backup funciona

`scripts/backup.sh` faz tudo:

1. Gera o dump com `mysqldump --no-tablespaces`, compacta com gzip e valida com `gzip -t`.
2. Guarda o arquivo em `storage/app/backups/<rótulo>-<data>-<commit>.sql.gz` e mantém só os 10 mais recentes de cada rótulo (`BACKUPS_MANTER`).
3. Se `BACKUP_REMOTE` estiver no `.env`, copia o arquivo para fora do servidor com `rclone`, confirma que ele chegou e apaga do remoto os dumps com mais de 30 dias (`BACKUP_REMOTE_DIAS`).

Ele roda em dois momentos:

- **Em todo deploy**, com o rótulo `pre-deploy`. Se o backup local falhar, o deploy é abortado antes de mudar qualquer coisa. Se só a cópia externa falhar, o deploy segue e o log mostra um aviso.
- **Todo dia, pelo cron**, com o rótulo `diario` (configuração abaixo).

Códigos de saída: `0` tudo certo, `1` o backup local falhou, `3` o backup local está válido mas a cópia externa falhou.

`--no-tablespaces` é obrigatório: o usuário do banco não tem o privilégio PROCESS, e sem a opção o dump falha.

## Quando fazer um backup à mão

- Antes de qualquer correção de dados (um comando que grava, como `frota:corrigir-fuso-antigo --executar`).
- Antes de uma migration que altera ou remove colunas e tabelas.
- Antes de restaurar qualquer coisa.

```bash
ssh -i $HOME\.ssh\oracle_mycar ubuntu@136.248.114.50 'cd /var/www/mycar && bash scripts/backup.sh manual'
```

## Configurar a cópia externa (uma vez, no servidor)

O backup só no VPS some junto com o VPS. A cópia externa usa o **rclone** com um remoto **criptografado** (`crypt`) sobre um bucket. Sugestão de baixo custo: **Oracle Object Storage**, que entra no Always Free (20 GB) da mesma conta Oracle Cloud do VPS, acessado pela API compatível com S3.

As credenciais ficam **só** no `rclone.conf` do servidor (`/home/ubuntu/.config/rclone/rclone.conf`). Nunca no repositório, nunca no `.env`.

### 1. Criar o bucket e a chave na Oracle Cloud

No console da Oracle Cloud:

1. **Storage > Buckets > Create Bucket**: nome `mycar-backups`, visibilidade **privada**.
2. Anote o **namespace** do Object Storage (aparece na página do bucket) e a **região** (ex.: `sa-saopaulo-1`).
3. **Perfil do usuário > Customer Secret Keys > Generate Secret Key**. Guarde o *Access Key* e o *Secret Key*. O secret só aparece uma vez.

### 2. Instalar o rclone no VPS

```bash
sudo apt-get update && sudo apt-get install -y rclone
```

### 3. Criar os dois remotos

Rode `rclone config` no servidor, como o usuário `ubuntu` (o mesmo que roda o deploy e o cron), e crie:

**Remoto `oci`** (o bucket):
- tipo `s3`, provider `Other`;
- `access_key_id` e `secret_access_key`: a Customer Secret Key;
- `region`: a região, ex. `sa-saopaulo-1`;
- `endpoint`: `https://<namespace>.compat.objectstorage.<região>.oraclecloud.com`.

Depois, em *Edit advanced config*, ligue `no_check_bucket = true`: o bucket já existe e o usuário da chave não precisa poder criar buckets.

**Remoto `mycar-cripto`** (a criptografia por cima):
- tipo `crypt`;
- `remote`: `oci:mycar-backups`;
- deixe o rclone gerar as duas senhas (`password` e `password2`).

**Guarde as duas senhas do crypt no seu gerenciador de senhas, fora do servidor.** Sem elas, nenhum backup externo pode ser lido. Se o VPS morrer, é com essas senhas que você monta o `rclone.conf` em outra máquina.

Teste:

```bash
echo teste > /tmp/teste.txt && rclone copy /tmp/teste.txt mycar-cripto: && rclone lsf mycar-cripto: && rclone delete mycar-cripto: --include teste.txt
```

No console da Oracle, o arquivo deve aparecer com o nome embaralhado. Isso confirma que a criptografia está ativa.

### 4. Ligar no `.env` do servidor

```
BACKUP_REMOTE=mycar-cripto:
BACKUP_REMOTE_DIAS=30
```

Rode `bash scripts/backup.sh manual` e confira a linha "Cópia externa confirmada.".

### 5. Backup diário (cron)

`crontab -e` como `ubuntu`:

```
15 3 * * * cd /var/www/mycar && bash scripts/backup.sh diario >> storage/logs/backup.log 2>&1
```

O horário do cron é o do servidor. Confira de vez em quando o `storage/logs/backup.log`.

## Baixar um backup

**Do servidor** (o dump ainda está em `storage/app/backups/`):

```bash
scp -i $HOME\.ssh\oracle_mycar ubuntu@136.248.114.50:/var/www/mycar/storage/app/backups/NOME.sql.gz "$HOME\NOME.sql.gz"
```

Não use `>` no PowerShell para gravar o dump: ele regrava o binário como UTF-16 e o arquivo fica inválido.

**Do remoto** (servidor fora do ar): numa máquina com rclone, recrie os remotos `oci` e `mycar-cripto` com as mesmas credenciais e as **mesmas senhas do crypt**. Depois:

```bash
rclone lsf mycar-cripto:
rclone copy mycar-cripto:NOME.sql.gz .
```

O rclone descriptografa na hora da cópia.

Depois de baixar:

1. Confira que o arquivo é um gzip válido: `gzip -t NOME.sql.gz`.
2. Confira que as tabelas estão lá: `gzip -dc NOME.sql.gz | grep "CREATE TABLE"`.
3. O dump tem dados de clientes. Apague as cópias que não forem mais necessárias.

## Como restaurar

**Nunca restaure direto em produção.** Restaure primeiro num banco de teste e confira.

```bash
gunzip -c NOME.sql.gz | mysql -h HOST -u USUARIO -p BANCO_DE_TESTE
```

Depois da restauração de teste, confira:

- contagem de linhas nas tabelas principais (`usos_veiculo`, `multas`, `abastecimentos`, `veiculos_conta`);
- uma consulta conhecida (por exemplo, as reservas corrigidas pelo fuso);
- que a aplicação sobe apontando para o banco de teste.

Só então decida se a restauração em produção é necessária.

### Teste local com Docker (Windows)

Um MySQL 8 descartável, sem instalar nada além do Docker Desktop. O dump é copiado para dentro do contêiner e descompactado lá: no PowerShell, um pipe (`|`) ou `>` com o binário regrava o conteúdo e corrompe o arquivo.

```powershell
docker run -d --name mycar-restore -e MYSQL_ROOT_PASSWORD=teste -e MYSQL_DATABASE=restore mysql:8
docker cp "$HOME\NOME.sql.gz" mycar-restore:/tmp/b.sql.gz
# espere uns 20 segundos o MySQL subir
docker exec mycar-restore sh -c "gunzip -c /tmp/b.sql.gz | mysql -uroot -pteste restore"
docker exec mycar-restore mysql -uroot -pteste restore -e "select count(*) from usos_veiculo; select count(*) from veiculos_conta;"
docker rm -f mycar-restore
```

Antes de restaurar, confira o tamanho e o `gzip -t` do arquivo: um dump de 0 bytes passa despercebido até a hora em que é preciso.

## Estado atual

- Backup antes do deploy funcionando em produção desde 2026-11-30 (dump `pre-deploy-20261130-185954-af96ab8.sql.gz`, gzip íntegro).
- **Cópia externa:** script pronto; falta configurar rclone, bucket, `.env` e cron no servidor (passos acima).
- **Teste de restauração feito em 2026-12-05**, com o procedimento acima (MySQL 8 em Docker), usando o dump de produção `backup-antes-fuso.sql.gz` (2026-11-02, 61 KB). Import sem erros: 51 tabelas, 71 migrations, `users` 18, `veiculos_conta` 23, `abastecimentos` 5, `usos_veiculo` 3, `multas` 0. Ainda não conferido: a aplicação subindo apontada para o banco restaurado.
- **Arquivo inválido encontrado:** `backup-2026-11-02-pre-fase6.sql.gz` tem 0 bytes (dump vazio). Não serve para restaurar; pode ser apagado.
- Os dumps de antes de 2026-11-30 são cópias manuais e não seguem a nomenclatura do `scripts/backup.sh`.
