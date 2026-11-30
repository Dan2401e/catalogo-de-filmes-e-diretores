# Requisitos e critérios de aceitação — CineCatalog

## Requisitos funcionais

| ID | Requisito | Critério de aceitação |
|---|---|---|
| RF01 | Criar conta e autenticar usuário | Usuário cadastra e-mail, nome de usuário e senha forte; entra com e-mail ou usuário e recebe mensagem genérica para credenciais inválidas. |
| RF02 | Proteger páginas internas | Acesso sem sessão ativa redireciona para o login. |
| RF03 | Descobrir filmes e diretores no TMDB | Explorar exibe catálogo, detalhes e filmografia obtidos pelo backend da API TMDB. |
| RF04 | Pesquisar filmes ou diretores | A pesquisa por título ou nome de diretor retorna resultados do TMDB. |
| RF05 | Filtrar catálogo | Diretor popular, gêneros disponíveis, ano e categoria podem ser combinados e preservados na paginação. |
| RF06 | Manter favoritos por usuário | Usuário pode favoritar, buscar, ordenar, remover e desfazer a remoção sem afetar outras contas. |
| RF07 | Autenticar por provedores sociais | Google/GitHub aparecem e autenticam somente quando configurados. |
| RF08 | Recuperar senha | Link de uso único expira e a resposta não confirma se a conta existe. |
| RF09 | Informar carregamento e resultados vazios | Explorar e Favoritos apresentam estados de carregamento, erro e lista vazia de forma clara. |
| RF10 | Atribuir a fonte TMDB | A interface inclui o aviso de que o produto usa a API TMDB sem endosso ou certificação. |
| RF11 | Proteger formulários de autenticação | CSRF, limitação de tentativas, cookie de sessão protegido e token de permanência rotativo. |
| RF12 | Proteger credenciais TMDB | O token é configurado no servidor e nunca enviado ao HTML ou JavaScript. |

## Requisitos não funcionais

- HTML5 e CSS3 puro, sem framework CSS.
- PHP com prepared statements; filmes e diretores são obtidos da API TMDB.
- MySQL com InnoDB e `utf8mb4`.
- Senhas com `password_hash()` e `password_verify()`.
- Proteção CSRF, validação de dados e escape de saída.
- Interface responsiva e navegação acessível por teclado.
- Tabelas legadas de filmes e diretores são preservadas, mas não usadas pelo fluxo atual.

## Prioridades

**Must Have:** login, sessões, integração TMDB, busca/filtros e favoritos por usuário.

**Should Have:** OAuth, recuperação de senha, paginação, acessibilidade e responsividade.

**Could Have:** melhorias de recomendações, coleções e descoberta personalizadas.
