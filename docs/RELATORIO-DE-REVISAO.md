# Relatório de revisão — CineCatalog

## Resultado da auditoria

A revisão foi feita sobre o código incluído no ZIP e comparada com a estrutura e o README do repositório público.

### Ajustes aplicados nesta versão

1. **Filtro por ano na descoberta TMDB:** a tela Explorar agora oferece seleção de ano e combina esse critério com pesquisa, gênero, diretor e categoria. O ano também é mantido nos chips removíveis, nos links de paginação e no retorno após favoritar um filme.
2. **Responsividade dos filtros:** corrigida a grade em telas entre 601 e 820 px, que usava itens com `span` de 3/6 colunas sem declarar a grade de 12 colunas esperada.
3. **Especificação do Figma:** reescrita para descrever as telas reais do produto atual. A tela inicial autenticada é Explorar/TMDB; Favoritos, detalhes de filme/diretor e Perfil fazem parte do fluxo principal. Os endpoints de CRUD local de filmes e diretores foram posteriormente removidos.
4. **Documentação:** README, modelagem, requisitos e roteiro de testes foram alinhados à descoberta TMDB e ao comportamento atual da aplicação.
5. **Higiene do pacote:** `config/local.php` foi removido da distribuição porque contém configurações locais e valores preenchidos. O arquivo de exemplo permanece disponível; o arquivo real continua ignorado pelo Git.

## Verificações executadas

- `php -l` em todos os arquivos PHP do projeto (fora das dependências): sem erros de sintaxe.
- `node --check` em todos os arquivos JavaScript: sem erros de sintaxe.
- Conferência dos arquivos SQL, rotas principais, formulários e documentação.
- Conferência da referência TMDB para o filtro `primary_release_year`.

## Verificações que ainda dependem do ambiente local

Não foi possível executar testes integrados nesta sessão porque o ambiente de auditoria não possui Composer, cliente MySQL nem as extensões PHP `mysqli`, `pdo_mysql`, `curl` e `gd`. Portanto, ainda é necessário testar no Apache/PHP com MySQL e token TMDB configurados:

- importação do banco e migrações;
- login, cadastro, recuperação e OAuth;
- consultas reais ao TMDB e filtro por ano em conjunto com os demais filtros;
- descoberta, filtros e favoritos integrados ao TMDB;
- favoritos e ação de desfazer;
- comportamento visual em navegador desktop, tablet e celular.

Os itens do roteiro de testes continuam como pendentes até serem executados no ambiente do projeto.

## Figma

A equipe disponibilizou o [Protótipo do CineCatalog — Figma](https://www.figma.com/design/lJLOE47KVAiQvpXXDaEagk), que apresenta as principais telas e fluxos da interface atual. A especificação funcional e visual está em [ESPECIFICACAO-PROTOTIPO-FIGMA.md](./ESPECIFICACAO-PROTOTIPO-FIGMA.md).

## Segurança das credenciais

O ZIP recebido continha `config/local.php` com valores preenchidos para configurações locais, TMDB e OAuth. Esse arquivo não está versionado no Git, mas estava presente no pacote compactado. A versão revisada não o inclui. Se esse ZIP original foi compartilhado com outras pessoas ou publicado, gere novos valores para quaisquer credenciais que sejam reais (principalmente senha de banco, token TMDB e segredos OAuth).
