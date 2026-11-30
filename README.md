# CineCatalog — Catálogo de Filmes e Diretores

Aplicação web acadêmica do Grupo 1 do curso Técnico em Desenvolvimento de Sistemas do SENAI. O CineCatalog organiza diretores e suas filmografias, com autenticação, gerenciamento de dados e biblioteca pesquisável.

**Identidade visual:** azul-marinho, azul-elétrico e preto.  
**Tecnologias:** HTML5, CSS3, PHP 8.1+, MySQL 8+, PDO para autenticação, `mysqli` no catálogo, JavaScript e GD.
**Repositório:** https://github.com/Dan2401e/catalogo-de-filmes-e-diretores

## Integração TMDB

O CineCatalog consulta o TMDB para popularidades, lançamentos, melhores avaliações, descoberta, pesquisa, detalhes, elenco, diretores e trailers.

A página inicial redireciona diretamente para a descoberta TMDB. Os módulos de cadastro local continuam disponíveis para atendimento aos requisitos acadêmicos de CRUD, mas não são mais a experiência principal.

1. Crie um token Read Access Token no painel do TMDB.
2. Configure `CINECATALOG_TMDB_TOKEN` no ambiente do Apache ou adicione o novo token Read Access em `config/local.php`, no campo `tmdb_token`.
3. O token nunca é enviado ao HTML ou JavaScript.
4. As respostas são armazenadas em `tmdb_cache` por seis horas.
5. Cada usuário possui favoritos individuais em `favoritos`.

**Atribuição obrigatória:** "This product uses the TMDB API but is not endorsed or certified by TMDB."

## Funcionalidades

- Cadastro com e-mail, nome de usuário e senha forte; autenticação por e-mail ou usuário com `password_hash()` / `password_verify()`.
- Limite de cinco tentativas de login, sessão com cookies protegidos e opção de permanência com token rotativo.
- Redefinição de senha por token de uso único enviado ao e-mail cadastrado.
- Login social por Google e GitHub, habilitado individualmente após configurar credenciais.
- Identidades sociais vinculadas ao ID imutável do provedor; contas não são mescladas automaticamente por e-mail.
- Sessões protegidas e encerramento de sessão.
- CRUD de diretores, incluindo foto, biografia e nacionalidade.
- CRUD de filmes, incluindo diretor relacionado, sinopse, gênero, ano, capa e trailer.
- Bloqueio de exclusão de diretores que possuam filmes vinculados (`ON DELETE RESTRICT`).
- Upload de imagens JPG, PNG e WEBP, com validação de MIME e redimensionamento via GD para até 1600 × 1600 px.
- Descoberta TMDB com busca por título/diretor, filtros combináveis de gênero, ano e categoria, além de combobox de diretores populares.
- Cards com nota, ano, gêneros e sinopse; favoritos com pesquisa, ordenação e desfazer remoção.
- Layout responsivo com tokens visuais compartilhados, menu de conta e atribuição TMDB no rodapé.
- Edição e exclusão a partir da biblioteca, preservando os filtros ativos.
- Consultas preparadas, token CSRF e escape de saída HTML.

## Estrutura

```text
.
├── assets/
│   ├── css/style.css
│   ├── img/sem-imagem.svg
│   └── js/
├── biblioteca/index.php
├── config/
│   ├── config.php
│   ├── conexao.php
│   ├── funcoes.php
│   └── local.example.php
├── database/catalogo_filmes.sql
├── diretores/
├── filmes/
├── includes/
├── uploads/
├── cadastro.php
├── biblioteca-tmdb.php
├── meus-favoritos.php
├── index.php
├── login.php
└── logout.php
```

## Requisitos do ambiente

- Apache instalado e configurado para executar PHP (o projeto não depende do XAMPP).
- MySQL Server ou MariaDB em execução.
- PHP 8.1 ou superior, com extensões `PDO`, `pdo_mysql`, `mysqli`, `curl`, `json`, `mbstring`, `openssl`, `fileinfo` e `gd` habilitadas.
- Composer para instalar a biblioteca de login OpenID Connect.
- MySQL 8.0 ou versão compatível com `InnoDB` e `utf8mb4`.
- Navegador atualizado.

### Conferir o PHP e suas extensões

No `php.ini` utilizado pelo PHP do Apache, habilite `pdo_mysql`, `mysqli`, `curl`, `fileinfo`, `gd` e `openssl`. Reinicie o Apache após alterar o arquivo. Confirme com `php -m` no terminal (garanta que o PHP do terminal e o PHP carregado pelo Apache usem a mesma configuração). A extensão GD é necessária para redimensionar imagens; cURL e OpenSSL são necessários para TMDB e login social.

## Instalação local

1. Inicie o Apache instalado no computador e o serviço MySQL.
2. Clone ou extraia o projeto dentro do DocumentRoot configurado no Apache (por exemplo, `C:\Apache\htdocs\catalogo-de-filmes-e-diretores`, se esse for o DocumentRoot do seu servidor):

   ```bash
   git clone https://github.com/Dan2401e/catalogo-de-filmes-e-diretores.git
   ```

3. Importe `database/catalogo_filmes.sql` no MySQL Workbench ou por linha de comando e confirme a criação do banco `catalogo_filmes`. O phpMyAdmin é opcional. O script não cria credenciais padrão.
4. Copie `config/local.example.php` para `config/local.php` e ajuste host, usuário, senha, banco e porta conforme seu MySQL. O arquivo `local.php` é ignorado pelo Git e não deve ser compartilhado.
5. Instale as dependências PHP executando `composer install` na pasta do projeto.
6. Confirme que `uploads/diretores` e `uploads/filmes` possuem permissão de escrita para o usuário do serviço Apache.
7. Em banco já existente, aplique uma única vez `database/migrations/002_auth_security.sql` para adicionar e-mail, limitação de tentativas, sessões persistentes e redefinição de senha. Esta migração remove apenas a conta de demonstração original se ela ainda estiver inalterada.
8. Aplique também `database/migrations/003_favorites_metadata.sql` para adicionar campos de nota e gêneros aos favoritos no banco existente.
9. Acesse `http://localhost/catalogo-de-filmes-e-diretores/cadastro.php` para criar uma conta; depois entre por `login.php`.

> O projeto deve ser executado pelo Apache com PHP habilitado. O Live Server do VS Code não interpreta PHP.

## Configurar login social

**Importante:** gere credenciais novas se as antigas já foram compartilhadas ou incluídas em um ZIP/repositório. Nunca reutilize segredos expostos.

1. Defina `base_url` em `config/local.php` para a URL pública exata da aplicação, terminando com `/`. Para o exemplo local: `http://localhost/catalogo-de-filmes-e-diretores/`. Em produção, use HTTPS.
2. Crie uma aplicação OAuth/OIDC no provedor desejado e cadastre como callback a URL formada por `base_url` + `oauth-callback.php?provider=<provedor>`. Exemplos:
   - Google: `.../oauth-callback.php?provider=google` (cliente OAuth do tipo Web).
   - GitHub: `.../oauth-callback.php?provider=github` (OAuth App).
3. Copie os IDs e segredos somente para os campos correspondentes em `config/local.php` (`oauth.google`, `oauth.github`). Nunca coloque segredos no Git nem os envie pelo chat.
4. Os botões aparecem somente para provedores configurados. No primeiro acesso é criada uma conta local com senha aleatória, sem acesso por senha local. Uma conta existente com o mesmo e-mail não é vinculada: entre pela conta original e use apenas o provedor ao qual ela já está associada.
5. O fluxo valida `state` e `nonce` (OIDC), assinatura e claims do ID token; no GitHub exige e-mail verificado quando houver e-mail associado. Em banco já instalado, aplique `database/migrations/001_oauth_accounts.sql`; instalações novas já criam a tabela pelo script principal.

### Recuperação de senha por e-mail

Configure um endereço válido em `email_from` dentro de `config/local.php` e configure o transporte de e-mail do PHP (`mail()`) no servidor. O link de redefinição expira em 30 minutos, só pode ser usado uma vez e requer HTTPS fora de `localhost`. A resposta da solicitação não revela se o e-mail está cadastrado. Em XAMPP, `mail()` normalmente exige configuração adicional; sem ela, o sistema registra o erro no log e não cria um link utilizável.

## Banco de dados

O script SQL cria as tabelas:

- `usuarios`: nome de usuário, e-mail opcional para contas sociais e hash de senha.
- `auth_login_attempts`, `auth_remember_tokens` e `auth_password_resets`: limitação e tokens temporários de autenticação.
- `diretores`: dados biográficos e fotografia.
- `filmes`: dados cinematográficos, capa, trailer e chave estrangeira `diretor_id`.
- `oauth_accounts`: associação de usuários às identidades dos provedores sociais.
- `favoritos` e `tmdb_cache`: favoritos individuais e cache da API TMDB.

A relação é de um diretor para muitos filmes. A chave estrangeira usa `ON DELETE RESTRICT` para preservar a integridade referencial.

## Segurança implementada

- Senhas com `password_hash()` e `password_verify()`; consultas de autenticação usam PDO com prepared statements nativos.
- Regeneração do identificador de sessão após autenticação.
- Cookies de sessão `HttpOnly`, `SameSite=Lax` e `Secure` quando HTTPS está ativo.
- Modo estrito e uso exclusivo de cookies na sessão.
- Tokens CSRF nos formulários de alteração.
- Bloqueio temporário após cinco falhas de login e mensagens que não revelam se uma conta existe.
- Tokens de permanência e redefinição armazenados apenas como hashes.
- Prepared statements em operações com dados recebidos.
- Validação de arquivos por MIME real, limite de tamanho e dimensões.
- Redimensionamento de imagens com GD e nomes aleatórios.
- Bloqueio de execução de scripts dentro de `uploads/` e acesso direto às pastas internas.
- Credenciais fora do repositório por arquivo local ou variáveis de ambiente.

## Testes de aceitação

Use esta lista durante a validação no Apache e MySQL locais. Marque os itens somente depois de executá-los no ambiente local.

- [ ] Importar o banco e estabelecer conexão.
- [ ] Criar conta, entrar e sair.
- [ ] Validar e-mail, força da senha, confirmação e limite de tentativas no login.
- [ ] Testar "Lembrar de mim" e recuperação com transporte de e-mail configurado.
- [ ] Configurar e testar ao menos um provedor OAuth; confirmar que e-mails iguais não mesclam contas.
- [ ] Confirmar que páginas internas redirecionam visitantes sem sessão.
- [ ] Cadastrar, editar e excluir um diretor sem filmes.
- [ ] Tentar excluir diretor com filme vinculado e confirmar o bloqueio.
- [ ] Cadastrar, editar e excluir filmes.
- [ ] Enviar imagens JPG, PNG e WEBP e confirmar o redimensionamento.
- [ ] Rejeitar arquivo que não seja imagem, arquivo acima de 3 MB e imagem com dimensões excessivas.
- [ ] Validar link de vídeo do YouTube e rejeitar outros domínios/links inválidos.
- [ ] Combinar busca, diretor, gênero e ano na biblioteca.
- [ ] Editar e excluir filme pela biblioteca e confirmar que os filtros permanecem ativos.
- [ ] Verificar a experiência em desktop e celular.

## Divisão da equipe

| Integrante | Responsabilidade principal |
|---|---|
| Ana Clara | Autenticação e segurança |
| Fernanda | Gerenciamento de diretores |
| Asaph | Gerenciamento de filmes |
| Daniel | Interface e identidade visual |
| Adrielly | Biblioteca, pesquisa e filtros |
| Kayke | Banco de dados, testes e documentação |

A equipe deve acompanhar as Sprints, integrar os módulos, registrar alterações no GitHub e participar da validação final.

## Protótipo Figma

[Protótipo do CineCatalog — Figma](https://www.figma.com/design/lJLOE47KVAiQvpXXDaEagk)

O protótipo apresenta as principais telas e fluxos da interface atual do CineCatalog. A especificação revisada está em [docs/ESPECIFICACAO-PROTOTIPO-FIGMA.md](./docs/ESPECIFICACAO-PROTOTIPO-FIGMA.md) e detalha Explorar/TMDB como tela inicial, filtros, detalhes, favoritos, perfil e módulos de gestão local.

## Entregas do semestre

Conforme o escopo do SENAI: planejamento e requisitos; cronograma e divisão de tarefas; identidade visual; protótipo de alta fidelidade no Figma; frontend; modelagem MySQL; backend PHP/MySQL; sistema funcional; relatório técnico em padrão ABNT; e apresentação em PowerPoint, PDF ou Canva.

## Limitações conhecidas e próximos passos

- O protótipo Figma deve ser conferido junto às telas finais e aos requisitos da atividade.
- Os testes funcionais dependem de execução local com MySQL e GD habilitado.
- O projeto é acadêmico e não deve ser publicado em produção sem revisão adicional de segurança, backup e política de acesso.

---

**CineCatalog · Grupo 1 · SENAI · 2026**
