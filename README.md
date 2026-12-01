# Yppy Productions — portal de quadrinhos

Portal da **Yppy Productions**, editora brasileira de quadrinhos: catálogo e leitor online, área infantil, curadoria editorial e painel da equipe.

Substitui um site em WordPress (tema de mangá + vários plugins) por uma aplicação própria, migrando todo o conteúdo e as contas de leitores sem perda.

🔗 **Site:** https://yppy.com.br
👤 **Desenvolvimento:** [Walter Alves](https://www.linkedin.com/in/walter-alves-datascientist/)

---

## Stack

| Camada        | Tecnologias                                                                |
| ------------- | -------------------------------------------------------------------------- |
| Back-end      | PHP 8.3, Laravel 13, Fortify (login, 2FA, passkeys)                        |
| Front-end     | Vue 3 + TypeScript, Inertia 3, Tailwind CSS 4, Reka UI, Tiptap             |
| Rotas tipadas | Laravel Wayfinder (rotas e formulários do Laravel como funções TypeScript) |
| Qualidade     | PHPUnit, PHPStan/Larastan (nível 7), Pint, Vite+ (lint/format), vue-tsc    |
| CI            | GitHub Actions: lint, tipos e testes a cada push                           |
| Infra         | Hospedagem compartilhada (Hostinger), MySQL, deploy por script via SSH     |

## Destaques

### Migração do WordPress sem perda

- Importador próprio lê o **dump SQL** do WordPress (sem precisar de um MySQL com o banco antigo) e traz obras, capítulos, páginas, autores, gêneros, comentários, notas e leituras. É idempotente: pode rodar de novo sem duplicar nem sobrescrever o que foi editado no site novo.
- **Leitores entram com a mesma senha**: o login aceita os hashes do WordPress (incluindo o formato `$wp$` do WP 6.8) e converte para bcrypt no primeiro acesso.
- **URLs antigas continuam funcionando** (redirecionamentos 301), preservando links salvos e posição no Google.
- Mais de 3 mil páginas de quadrinhos convertidas para **WebP**, com variantes de tamanho e limite de resolução.

### Curadoria e permissões

- Perfis **administrador, curador, editor e autor**, com policies do Laravel.
- Nada vai ao ar sem curadoria: obras, capítulos e alterações em obras publicadas passam por uma fila de aprovação. A recusa leva motivos padronizados e o autor recebe e-mail.
- Formulário de candidatura de autores com envio da obra, coautores e regras para **autores menores de idade** (a obra aprovada é publicada automaticamente aos 18 anos se a autorização dos responsáveis não chegar).

### Proteção de crianças e privacidade

- Classificação indicativa com justificativa exibida **antes** da leitura; confirmação de idade para obras 18+.
- **Área infantil** e **Modo Infantil** com trava por código dos pais (cookie criptografado + middleware que restringe as rotas).
- IPs nunca são gravados: votos e comentários usam **HMAC do IP** para detectar repetição.
- Recomendações personalizadas só para maiores de 18, com opção de desligar.

### Pólen (engajamento)

- Carteira com **livro-razão** (`wallet_entries`) e chave de idempotência por evento: curtir, comentar e compartilhar geram Pólen para o leitor e para cada autor da obra.
- Limites diários contra abuso, estorno quando a moderação remove um comentário, e saldo reservado para autores que ainda não têm conta (transferido quando a autoria é confirmada).
- Funcionalidade atrás de uma _feature flag_.

### Operação

- Comentários com moderação e denúncia (3 denúncias retiram o comentário do ar até a análise).
- Ranking "mais lidas" dos últimos 30 dias, "continuar lendo", modo escuro, SEO (sitemap, Open Graph com imagem por obra), páginas de erro ilustradas.
- Backup do banco **criptografado (AES-256)** enviado para o Google Drive via rclone.
- Deploy com um comando: modo de manutenção, dependências, migrations, cache e conferência final.

## Rodando localmente

Requisitos: PHP 8.3, Composer, Node 22.

```bash
git clone https://github.com/Walter-Alves-602/yppy-site.git
cd yppy-site
touch database/database.sqlite
composer setup     # instala dependências, gera .env e APP_KEY, migra e compila o front
php artisan db:seed
composer dev       # servidor + Vite
```

O banco local usa SQLite e começa vazio. O conteúdo real (obras e imagens) não faz parte do repositório.

### Testes e checagens

```bash
composer ci:check   # lint do front, tipos do front, Pint, PHPStan e PHPUnit (o mesmo do CI)
php artisan test    # só os testes
```

## Estrutura

```
app/
  Console/Commands/   importação do WordPress, conversão de imagens, backup
  Http/Controllers/   site público, painel (Admin/) e configurações da conta
  Policies/           quem pode ver, editar e aprovar o quê
  Support/            regras de negócio: Pólen, curadoria, Modo Infantil, recomendações…
resources/js/
  pages/              páginas Vue (public/, admin/, settings/, auth/)
  components/         componentes de interface
deploy/               scripts de deploy e guia de backup
tests/Feature/        testes de ponta a ponta das funcionalidades
```

## Licença e marca

O código está disponível para consulta como portfólio. **Nome, logotipos, identidade visual e obras da Yppy Productions são de propriedade da editora** e não podem ser reutilizados. As fontes têm licenças próprias, descritas em [resources/fonts/LICENSES.md](resources/fonts/LICENSES.md).
