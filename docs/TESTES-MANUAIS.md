# Roteiro de testes manuais — CineCatalog

Execute no Apache com MySQL e PHP `pdo_mysql`, `mysqli`, `curl` e `openssl` habilitados. Configure o token TMDB no ambiente local. Registre capturas de tela e marque cada teste somente após executá-lo.

| Nº | Teste | Resultado esperado | Status |
|---:|---|---|---|
| 1 | Importar `database/catalogo_filmes.sql` | Banco e tabelas de autenticação/favoritos criados; sem usuário padrão | Pendente |
| 2 | Criar conta com usuário, e-mail e senha forte | Conta criada e sessão iniciada | Pendente |
| 3 | Entrar com e-mail e nome de usuário | Ambos autenticam a conta correta | Pendente |
| 4 | Cinco tentativas de senha incorreta | Login bloqueado temporariamente com mensagem genérica | Pendente |
| 5 | Abrir página interna sem login | Redirecionamento para login | Pendente |
| 6 | Usar "Lembrar de mim" e reabrir o navegador | Sessão restaurada por token rotativo | Pendente |
| 7 | Solicitar redefinição e usar link enviado | Link único expira e senha é atualizada | Pendente |
| 8 | Abrir Explorar com TMDB configurado | Filmes e pôsteres são carregados pela API | Pendente |
| 9 | Pesquisar por título e por diretor | Resultados correspondem à busca no TMDB | Pendente |
| 10 | Selecionar diretor pela busca, teclado e faixa popular | Diretor é selecionado e gêneros disponíveis são atualizados | Pendente |
| 11 | Combinar diretor, gênero, ano e categoria | Resultados e paginação respeitam os filtros | Pendente |
| 12 | Abrir detalhes de filme e diretor | Dados e filmografia vêm do TMDB | Pendente |
| 13 | Favoritar um filme pelo card | Toast confirma e o favorito aparece na conta atual | Pendente |
| 14 | Buscar e ordenar Favoritos; remover e desfazer | Lista é atualizada e a ação Desfazer restaura o item | Pendente |
| 15 | Abrir Favoritos sem itens | Empty state oferece ação para explorar filmes | Pendente |
| 16 | Testar em celular | Layout utilizável sem rolagem horizontal geral | Pendente |
| 17 | Sair do sistema | Sessão encerrada e páginas internas protegidas | Pendente |
| 18 | Navegar por teclado e testar foco e aria-live | Foco visível, labels e mensagens acessíveis | Pendente |

## Evidências para a apresentação

Capture: login; catálogo TMDB com filtros e seleção de diretor; detalhes de filme/diretor; Favoritos preenchidos e vazios; perfil; responsividade; e mensagem de logout.
