# Roteiro de testes manuais — CineCatalog

Execute no Apache com MySQL, PHP `pdo_mysql`, `mysqli`, `fileinfo` e `gd` habilitados. Registre capturas de tela e marque cada teste somente após executá-lo.

| Nº | Teste | Resultado esperado | Status |
|---:|---|---|---|
| 1 | Importar `database/catalogo_filmes.sql` | Banco e tabelas de catálogo/autenticação criados; sem usuário padrão | Pendente |
| 2 | Criar conta com usuário, e-mail e senha forte | Conta criada e sessão iniciada | Pendente |
| 3 | Entrar com e-mail e nome de usuário | Ambos autenticam a conta correta | Pendente |
| 4 | Cinco tentativas de senha incorreta | Login bloqueado temporariamente com mensagem genérica | Pendente |
| 5 | Abrir página interna sem login | Redirecionamento para login | Pendente |
| 6 | Usar "Lembrar de mim" e reabrir o navegador | Sessão restaurada por token rotativo | Pendente |
| 7 | Solicitar redefinição e usar link enviado | Link único expira e senha é atualizada | Pendente |
| 8 | Cadastrar diretor com foto | Registro e imagem salvos | Pendente |
| 9 | Editar diretor | Dados atualizados e foto anterior removida quando substituída | Pendente |
| 10 | Cadastrar filme com diretor | Filme relacionado corretamente | Pendente |
| 11 | Tentar excluir diretor com filme | Exclusão bloqueada | Pendente |
| 12 | Cadastrar trailer válido do YouTube | Link aceito | Pendente |
| 13 | Enviar link de outro domínio | Link rejeitado | Pendente |
| 14 | Enviar imagem acima de 3 MB ou arquivo não-imagem | Upload rejeitado | Pendente |
| 15 | Enviar imagem grande válida | Imagem redimensionada para no máximo 1600 × 1600 | Pendente |
| 16 | Combinar pesquisa, diretor popular, gênero, ano e categoria | Resultado respeita os filtros selecionados e preserva os filtros na paginação | Pendente |
| 17 | Editar filme pela biblioteca | Retorna à biblioteca com filtros preservados | Pendente |
| 18 | Excluir filme pela biblioteca | Filme e capa removidos; filtros preservados | Pendente |
| 19 | Testar em celular | Layout utilizável sem rolagem horizontal geral | Pendente |
| 20 | Sair do sistema | Sessão encerrada e páginas internas protegidas | Pendente |
| 21 | Selecionar diretor por busca, teclado e faixa popular | Combobox acessível seleciona o diretor e atualiza os gêneros disponíveis | Pendente |
| 22 | Favoritar filme pelo coração no pôster | Toast confirma a ação e o filme aparece com nota e gêneros em Favoritos | Pendente |
| 23 | Buscar e ordenar a lista de favoritos; remover e desfazer | Busca/ordem funcionam e o toast restaura um favorito removido | Pendente |
| 24 | Abrir Favoritos sem itens | Empty state oferece ação para explorar filmes, sem botão duplicado no cabeçalho | Pendente |
| 25 | Validar layouts em 360, 768 e 1280 px | Sem rolagem horizontal; menu colapsa no mobile e rodapé não é cortado | Pendente |
| 26 | Navegar por teclado e testar foco, estados e leitores de tela | Foco visível, labels/aria-live e alvos de toque adequados | Pendente |

## Evidências para a apresentação

Capture: login; painel; cadastro/listagem de diretores; cadastro/listagem de filmes; biblioteca com filtros; tentativa de excluir diretor vinculado; upload de imagem; e mensagem de logout.
