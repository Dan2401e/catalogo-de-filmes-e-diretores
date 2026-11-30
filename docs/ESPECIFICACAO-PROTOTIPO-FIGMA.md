# Redesign do protótipo Figma — CineCatalog

**Objetivo:** atualizar o protótipo para representar o produto que existe no código atual. Não desenhar um dashboard inicial fictício: `index.php` encaminha para `biblioteca-tmdb.php`, que é a experiência principal depois do login.

## 1. Fonte de verdade do produto

O protótipo deve seguir as telas e os fluxos implementados no projeto:

- Explorar filmes com dados do TMDB, busca por filme/diretor, diretor popular, gênero, ano e categoria.
- Detalhes de filme com pôster, avaliação, ano, duração, gêneros, sinopse, diretor, trailer quando disponível e elenco principal.
- Detalhes de diretor com biografia e filmografia.
- Favoritos por usuário, com busca, ordenação, remoção e ação de desfazer.
- Perfil da conta.
- Cadastro, login, logout, recuperação e redefinição de senha.
- Login Google/GitHub apenas quando o respectivo provedor estiver configurado.
- Módulos internos de gerenciamento de diretores e filmes (CRUD local), que existem no código e devem aparecer como telas de apoio/gestão, não como a home pública.

A integração TMDB é a fonte do catálogo de descoberta; os módulos de CRUD local continuam disponíveis para o escopo acadêmico. Não misturar os dois conjuntos de dados nos mesmos cards sem indicar sua origem.

## 2. Direção visual — tokens iguais ao site

| Token | Valor | Uso |
|---|---|---|
| Background | `#070B14` | Fundo geral |
| Background soft | `#0B1220` | Áreas secundárias |
| Surface | `#101A2B` | Cards e painéis |
| Surface raised | `#152238` | Campos e superfícies elevadas |
| Surface hover | `#1A2B45` | Hover/seleção |
| Primary | `#3478F6` | Ação principal, links e foco |
| Primary hover | `#5792FF` | Hover de ação |
| Text | `#F2F6FF` | Texto principal |
| Muted | `#B4C1D3` | Texto secundário |
| Border | `#30425D` | Divisórias e contornos |
| Danger | `#FF6B78` | Remoção e erros |
| Success | `#42D6A0` | Confirmações |

- Tipografia: Inter. Escala sugerida: 12, 14, 16, 20, 28 e 40 px.
- Raio: 10 px (pequeno), 16 px (padrão), 24 px (destaque).
- Espaçamento base: múltiplos de 8 px.
- Botões principais em azul com texto branco; ações destrutivas em vermelho discreto.
- Cards escuros, bordas azul-acinzentadas e pôster em proporção 2:3.
- Não usar a antiga direção com dashboard como tela inicial.

## 3. Frames e dimensões

Criar versões Desktop (1440 × 1000) e Mobile (390 × 844) para as telas principais. Para Tablet, validar em 768 px de largura.

### A. Autenticação

1. **Login** — marca CineCatalog; título “Bem-vindo de volta”; campo de usuário ou e-mail; senha com alternância mostrar/ocultar; “Lembrar de mim”; “Esqueceu sua senha?”; botão Entrar; links para criar conta e páginas legais. Exibir os botões Google/GitHub somente em uma variante “provedor configurado”.
2. **Criar conta** — usuário, e-mail, senha, confirmação de senha, orientação de senha forte e botão Criar conta.
3. **Esqueci a senha** — campo de e-mail, botão Enviar link e feedback neutro que não confirma se a conta existe.
4. **Redefinir senha** — nova senha, confirmação, mensagem para link expirado/inválido e estado de sucesso.

### B. Explorar — tela inicial autenticada

- Header sticky: marca CineCatalog, links “Explorar” e “Favoritos”, menu de conta com avatar/iniciais, Perfil e Sair.
- Cabeçalho: eyebrow “CATÁLOGO TMDB”, título “Explorar filmes” e subtítulo curto.
- Painel de filtros em uma linha no desktop: pesquisa “Pesquisar filme ou diretor”; combobox “Diretor popular”; seletor “Gênero”; seletor “Ano de lançamento”; seletor “Categoria” (Populares, Em cartaz, Mais bem avaliados, Próximos lançamentos); ações Buscar e Limpar.
- Chips de filtros ativos, cada um removível individualmente.
- Faixa horizontal de diretores populares.
- Grade de cards TMDB: pôster 2:3, botão de favorito no canto superior, nota, ano, título e até dois gêneros. A sinopse aparece como sobreposição ao interagir com o card.
- Paginação anterior/próxima quando houver mais de uma página.
- Estados alternativos: carregando/skeleton; API não configurada; falha ao carregar; nenhum resultado; resultados encontrados.

### C. Detalhes de filme

- Imagem de backdrop como faixa superior, com gradiente escuro para legibilidade.
- Pôster em destaque à esquerda no desktop; título, tagline, nota e quantidade de votos, ano, duração, chips de gênero e sinopse à direita.
- Link do diretor para Detalhes de diretor.
- Botão de adicionar/remover dos favoritos.
- Se disponível: bloco Trailer com player incorporado e grade “Elenco principal”.
- Mobile: pôster menor no topo, conteúdo em uma coluna, trailer e elenco empilhados.

### D. Detalhes de diretor

- Foto de perfil, nome, biografia e seção “Filmes dirigidos”.
- Cards de filmes reaproveitam o componente da grade TMDB.
- Estado sem biografia/foto/filmografia disponível.

### E. Favoritos

- Título “Filmes favoritos” e contador de itens.
- Busca por título e ordenação: Mais recentes, Maior nota, Ano e Título.
- Grade de cards com botão de remover.
- Toast após remoção com ação “Desfazer”.
- Estados: lista vazia com CTA “Explorar filmes”; nenhum resultado de busca; lista preenchida.

### F. Perfil

- Card com avatar/inicial, nome de usuário, e-mail e data de cadastro.
- Estado de e-mail não informado.

### G. Gestão local — telas secundárias do escopo acadêmico

Estas páginas existem no código (`diretores/index.php` e `filmes/index.php`) e devem ser representadas em uma seção separada chamada “Gestão do catálogo”, sem alterar a navegação principal que hoje é Explorar/Favoritos.

1. **Diretores:** formulário com nome, nacionalidade, data de nascimento, biografia e upload de foto; tabela/listagem com editar e excluir; confirmação/erro quando o diretor possui filmes vinculados.
2. **Filmes:** formulário com diretor, título, ano, gênero, sinopse, link de trailer e upload de capa; listagem com editar e excluir.
3. Estados de validação, sucesso, erro, confirmação e vazio.

## 4. Componentes e variantes

Criar componentes reutilizáveis com Auto Layout e variantes:

- Header desktop/mobile e menu de conta aberto/fechado.
- Botões primary, outline, ghost, danger; default, hover, focus, disabled e loading.
- Campo de texto, senha, busca, select e combobox; default, focus, preenchido, erro e disabled.
- Movie card: normal, hover, favorito e sem pôster.
- Director chip: normal, hover e selecionado.
- Filter chip: ativo e removível.
- Toast: sucesso, erro e com ação Desfazer.
- Alertas: sucesso, erro e informativo.
- Empty state, skeleton e paginação.
- Modal de confirmação para ações destrutivas dos módulos de gestão.

## 5. Fluxos de prototipação

1. Login → Explorar.
2. Explorar → buscar filme → Detalhes de filme → Favoritar → Favoritos.
3. Explorar → selecionar diretor → Detalhes de diretor → abrir filme.
4. Explorar → aplicar gênero + ano + categoria → remover um chip → manter os demais filtros.
5. Favoritos → remover item → toast → Desfazer.
6. Menu de conta → Perfil ou Sair.
7. Login → Esqueci a senha → feedback de envio.
8. Gestão do catálogo → Diretores/Filmes → criar/editar/excluir → feedback de sucesso/erro.

## 6. Responsividade e acessibilidade

- Desktop: header horizontal; filtros em uma linha quando houver espaço; grade de cinco cards por linha, conforme a largura.
- Tablet (até 820 px): header recolhível; filtros em duas linhas/grade; cartões em grade reduzida.
- Mobile (até 600 px): menu recolhível; pesquisa e diretor em largura total; gênero, ano e categoria em duas colunas; cards em duas colunas; formulários de gestão em uma coluna.
- Em larguras muito estreitas (até 370 px), filtros e cards passam a uma coluna.
- Foco visível, contraste, labels ligados aos campos, nomes acessíveis para ícones e alvos de toque de pelo menos 44 px.
- Respeitar `prefers-reduced-motion` nas animações.

## 7. Checklist de validação com o site

- [ ] Home autenticada é Explorar, não um dashboard.
- [ ] Header contém Explorar, Favoritos e menu da conta.
- [ ] Filtros incluem pesquisa, diretor, gênero, ano e categoria.
- [ ] Cards mostram nota, ano, título, gênero e ação de favorito.
- [ ] Detalhes de filme e diretor representam os dados que o TMDB pode retornar.
- [ ] Favoritos têm busca, ordenação, empty state e desfazer remoção.
- [ ] Login/cadastro/recuperação correspondem aos campos reais.
- [ ] Gestão local de diretores e filmes está separada da descoberta TMDB.
- [ ] Variantes desktop, tablet e mobile foram conferidas.
- [ ] Fluxos principais estão conectados no modo Prototype.
- [ ] Link de visualização foi atualizado após a edição.

## 8. Arquivo Figma

[Protótipo do CineCatalog — Figma](https://www.figma.com/design/lJLOE47KVAiQvpXXDaEagk)

O protótipo apresenta as principais telas e fluxos da interface atual do CineCatalog. Este documento complementa o arquivo Figma com a especificação funcional e visual das telas.
