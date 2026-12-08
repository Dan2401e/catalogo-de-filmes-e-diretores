# CineCatalog — Catálogo de Filmes e Diretores

Aplicação web acadêmica do Grupo 1 do curso Técnico em Desenvolvimento de Sistemas do SENAI. O CineCatalog permite explorar filmes e diretores pela API TMDB, com autenticação e favoritos individuais.

**Identidade visual:** azul-marinho, azul-elétrico e preto.  
**Tecnologias:** HTML5, CSS3, PHP 8.1+, MySQL 8+, PDO com prepared statements, JavaScript e API TMDB.
**Repositório:** https://github.com/Dan2401e/catalogo-de-filmes-e-diretores

## Integração TMDB

O CineCatalog consulta o TMDB para popularidades, lançamentos, melhores avaliações, descoberta, pesquisa, detalhes, elenco, diretores e trailers.

A página inicial redireciona diretamente para a descoberta TMDB. Filmes e diretores são consultados pela API; o site não oferece cadastro, edição ou exclusão local desses registros. O MySQL guarda contas, favoritos e cache da API.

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
- Descoberta TMDB com busca por título/diretor, filtros combináveis de gênero, ano e categoria, além de combobox de diretores populares.
- Páginas de detalhes de filmes e diretores alimentadas pelo TMDB.
- Cards com nota, ano, gêneros e sinopse; favoritos com pesquisa, ordenação e desfazer remoção.
- Layout responsivo com tokens visuais compartilhados, menu de conta e atribuição TMDB no rodapé.
- Animações progressivas com GSAP/ScrollTrigger e Lenis nas páginas de catálogo, detalhes e favoritos; sem dependência para renderizar o conteúdo.
- Consultas preparadas, token CSRF e escape de saída HTML.

### Animações e movimento reduzido

As bibliotecas são carregadas por CDN apenas em `biblioteca-tmdb.php`, `meus-favoritos.php`, `filme-detalhes.php` e `diretor-detalhes.php`. A integração Lenis + ScrollTrigger fica em `assets/js/animations.js`; ela sincroniza o RAF do Lenis com o ticker do GSAP. Se a CDN falhar, a página mantém rolagem nativa e conteúdo visível. A preferência `prefers-reduced-motion` desliga smooth scroll e animações.

Para conferir manualmente: role a biblioteca e veja os cards entrarem em pequenos grupos; abra um filme e um diretor para ver a entrada do conteúdo e o parallax do poster; remova um favorito e use “Desfazer”; teste em uma janela estreita e ative “reduzir movimento” nas configurações de acessibilidade do sistema.

## Estrutura

```text
.
├── assets/
│   ├── css/style.css
│   ├── img/sem-imagem.svg
│   └── js/
├── app/Repositories/FavoriteRepository.php
├── config/
│   ├── config.php
│   ├── conexao.php
│   ├── funcoes.php
│   └── local.example.php
├── database/catalogo_filmes.sql
├── includes/
├── uploads/.htaccess
├── cadastro.php
├── biblioteca-tmdb.php
├── meus-favoritos.php
├── index.php
├── login.php
└── logout.php
```

As páginas públicas permanecem na raiz durante a migração gradual. As consultas de favoritos já ficam em `app/Repositories/`, enquanto conexão, autenticação e cliente TMDB permanecem em `config/` por compatibilidade com os fluxos existentes.

## Requisitos do ambiente

- Apache instalado e configurado para executar PHP (o projeto não depende do XAMPP).
- MySQL Server ou MariaDB em execução.
- PHP 8.1 ou superior, com extensões `PDO`, `pdo_mysql`, `curl`, `json`, `mbstring` e `openssl` habilitadas.
- Composer para instalar a biblioteca de login OpenID Connect.
- MySQL 8.0 ou versão compatível com `InnoDB` e `utf8mb4`.
- Navegador atualizado.

### Conferir o PHP e suas extensões

No `php.ini` utilizado pelo PHP do Apache, habilite `pdo_mysql`, `curl` e `openssl`. Reinicie o Apache após alterar o arquivo. Confirme com `php -m` no terminal (garanta que o PHP do terminal e o PHP carregado pelo Apache usem a mesma configuração). cURL e OpenSSL são necessários para TMDB e login social.

## Instalação local

1. Inicie o Apache instalado no computador e o serviço MySQL.
2. Clone ou extraia o projeto dentro do DocumentRoot configurado no Apache (por exemplo, `C:\Apache\htdocs\catalogo-de-filmes-e-diretores`, se esse for o DocumentRoot do seu servidor):

   ```bash
   git clone https://github.com/Dan2401e/catalogo-de-filmes-e-diretores.git
   ```

3. Importe `database/catalogo_filmes.sql` no MySQL Workbench ou por linha de comando e confirme a criação do banco `catalogo_filmes`. O phpMyAdmin é opcional. O script não cria credenciais padrão.
4. Copie `config/local.example.php` para `config/local.php` e ajuste host, usuário, senha, banco e porta conforme seu MySQL. O arquivo `local.php` é ignorado pelo Git e não deve ser compartilhado.
5. Instale as dependências PHP executando `composer install` na pasta do projeto.
6. Em banco já existente, aplique uma única vez `database/migrations/002_auth_security.sql` para adicionar e-mail, limitação de tentativas, sessões persistentes e redefinição de senha. Esta migração remove apenas a conta de demonstração original se ela ainda estiver inalterada.
7. Aplique também `database/migrations/003_favorites_metadata.sql` para adicionar campos de nota e gêneros aos favoritos no banco existente.
8. Acesse `http://localhost/catalogo-de-filmes-e-diretores/cadastro.php` para criar uma conta; depois entre por `login.php`.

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
- `diretores` e `filmes`: tabelas legadas preservadas no esquema para manter compatibilidade com bancos existentes; não são usadas pelo fluxo atual de descoberta TMDB.
- `oauth_accounts`: associação de usuários às identidades dos provedores sociais.
- `favoritos` e `tmdb_cache`: favoritos individuais e cache da API TMDB.

As tabelas legadas `diretores` e `filmes` mantêm a relação de um diretor para muitos filmes (`ON DELETE RESTRICT`). O site atual não consulta nem modifica esses registros.

## Segurança implementada

- Senhas com `password_hash()` e `password_verify()`; consultas de autenticação usam PDO com prepared statements nativos.
- Regeneração do identificador de sessão após autenticação.
- Cookies de sessão `HttpOnly`, `SameSite=Lax` e `Secure` quando HTTPS está ativo.
- Modo estrito e uso exclusivo de cookies na sessão.
- Tokens CSRF nos formulários de alteração.
- Bloqueio temporário após cinco falhas de login e mensagens que não revelam se uma conta existe.
- Tokens de permanência e redefinição armazenados apenas como hashes.
- Prepared statements em operações com dados recebidos.
- `uploads/.htaccess` continua bloqueando execução de scripts como proteção para eventuais arquivos legados; o fluxo atual não recebe uploads.
- Credenciais fora do repositório por arquivo local ou variáveis de ambiente.

## Testes de aceitação

Use esta lista durante a validação no Apache e MySQL locais. Marque os itens somente depois de executá-los no ambiente local.

- [ ] Importar o banco e estabelecer conexão.
- [ ] Criar conta, entrar e sair.
- [ ] Validar e-mail, força da senha, confirmação e limite de tentativas no login.
- [ ] Testar "Lembrar de mim" e recuperação com transporte de e-mail configurado.
- [ ] Configurar e testar ao menos um provedor OAuth; confirmar que e-mails iguais não mesclam contas.
- [ ] Confirmar que páginas internas redirecionam visitantes sem sessão.
- [ ] Confirmar que Explorar apresenta filmes carregados pelo TMDB.
- [ ] Buscar por título e por nome de diretor.
- [ ] Combinar diretor popular, gênero, ano e categoria; verificar gêneros disponíveis por diretor.
- [ ] Abrir detalhes de filme e diretor e conferir os dados retornados pelo TMDB.
- [ ] Favoritar filme, buscar/ordenar a lista e testar remoção com ação Desfazer.
- [ ] Verificar a experiência em desktop e celular.

## Divisão da equipe

| Integrante | Responsabilidade principal |
|---|---|
| Ana Clara | Autenticação e segurança |
| Fernanda | Integração e validação dos dados de diretores do TMDB |
| Asaph | Detalhes e metadados dos filmes do TMDB |
| Daniel | Interface e identidade visual |
| Adrielly | Biblioteca, pesquisa e filtros |
| Kayke | Banco de dados, testes e documentação |

A equipe deve acompanhar as Sprints, integrar os fluxos TMDB e de autenticação, registrar alterações no GitHub e participar da validação final.

## Protótipo Figma

[Protótipo do CineCatalog — Figma](https://www.figma.com/design/lJLOE47KVAiQvpXXDaEagk)

O protótipo apresenta as principais telas e fluxos da interface atual do CineCatalog. A especificação revisada está em [docs/ESPECIFICACAO-PROTOTIPO-FIGMA.md](./docs/ESPECIFICACAO-PROTOTIPO-FIGMA.md) e detalha Explorar/TMDB como tela inicial, filtros, detalhes, favoritos e perfil.

## Entregas do semestre

Conforme o escopo do SENAI: planejamento e requisitos; cronograma e divisão de tarefas; identidade visual; protótipo de alta fidelidade no Figma; frontend; modelagem MySQL; backend PHP/MySQL; sistema funcional; relatório técnico em padrão ABNT; e apresentação em PowerPoint, PDF ou Canva.

## Limitações conhecidas e próximos passos

- O protótipo Figma deve ser conferido junto às telas finais e aos requisitos da atividade.
- Os testes funcionais dependem de execução local com MySQL e token TMDB configurado.
- O projeto é acadêmico e não deve ser publicado em produção sem revisão adicional de segurança, backup e política de acesso.

---

**CineCatalog · Grupo 1 · SENAI · 2026**
