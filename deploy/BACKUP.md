# Backup extra no Google Drive

Redundância do backup automático da Hostinger. Roda o comando `backup:run`:

- **Banco**: cópia completa, compactada e **criptografada** (AES-256). O banco tem dados
  pessoais dos leitores, então nunca sai do servidor sem criptografia.
- **Imagens** (`--images`): espelho de `storage/app/public` (capas e páginas das obras).
- No Drive ficam os últimos 90 dias de backups do banco (`BACKUP_KEEP_DAYS`).
- Se falhar, envia e-mail para `NOTIFY_BACKUP_EMAIL`.

## Configuração (uma vez)

1. **Autorizar o Drive** (no computador, com a conta Google da empresa):
    - instalar o rclone: `winget install Rclone.Rclone`
    - rodar `rclone authorize "drive" "eyJzY29wZSI6ImRyaXZlLmZpbGUifQ"`
      (escopo `drive.file`: o rclone só enxerga os arquivos que ele mesmo criar);
    - entrar na conta Google no navegador e autorizar;
    - copiar o texto `{"access_token":...}` que aparece no terminal.
2. **No servidor**: instalar o rclone em `~/bin`, criar o remoto `gdrive` com esse token e
   preencher no `.env`:
    ```
    BACKUP_PASSPHRASE=...        # senha longa; guardar cópia FORA do servidor
    BACKUP_RCLONE_BIN=/home/USUARIO/bin/rclone
    BACKUP_RCLONE_REMOTE="gdrive:Backups Yppy"
    NOTIFY_BACKUP_EMAIL=contato@yppy.com.br
    ```
3. **Agendar** no hPanel › Avançado › Tarefas Cron (semanal, ex.: domingo 3h):
    ```
    /opt/alt/php83/usr/bin/php /home/USUARIO/domains/yppy.com.br/yppy-site/artisan backup:run --images
    ```
4. Testar: `php artisan backup:run --images` e conferir a pasta "Backups Yppy" no Drive.

## Outras tarefas agendadas

Contas com exclusão pedida ficam suspensas por 30 dias e só então são apagadas. Cadastre
mais uma tarefa no hPanel › Avançado › Tarefas Cron, **uma vez por dia** (ex.: 4h):

```
/opt/alt/php83/usr/bin/php /home/USUARIO/domains/yppy.com.br/yppy-site/artisan accounts:purge
```

Sem essa tarefa, a suspensão e a desistência funcionam normalmente, mas as contas não são
apagadas no fim do prazo.

## Restaurar o banco

```bash
openssl enc -d -aes-256-cbc -pbkdf2 -iter 200000 -in banco-AAAA-MM-DD-HHMMSS.sql.gz.enc -pass pass:"SENHA" \
  | gunzip > banco.sql
mysql -u USUARIO -p NOME_DO_BANCO < banco.sql
```

Faça um teste de restauração num banco vazio antes da virada do site (o "backup verificável"
do briefing).
