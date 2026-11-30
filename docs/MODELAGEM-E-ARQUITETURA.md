# Modelagem e arquitetura — CineCatalog

## Arquitetura lógica

```text
Navegador (HTML5 + CSS3 + JavaScript)
                |
                v
       Apache / PHP (XAMPP)
          /             \
         v               v
 MySQL / InnoDB       API TMDB
 contas, favoritos    filmes, diretores,
 autenticação, cache  detalhes e filmografia
```

## Dados ativos

### usuarios
- `id`: chave primária auto incremento.
- `usuario` e `email`: identificadores únicos.
- `senha`: hash gerado com `password_hash()`.
- `criado_em`: data de criação.

### autenticação
- `auth_login_attempts`: contador e bloqueio temporário por IP/identificador.
- `auth_remember_tokens`: selector e hash do validator para sessões persistentes rotativas.
- `auth_password_resets`: tokens de uso único e expiração para redefinição de senha.
- `oauth_accounts`: associação segura às identidades dos provedores sociais.
- `favoritos`: IDs TMDB e metadados dos filmes salvos por cada usuário.
- `tmdb_cache`: respostas temporárias da API para reduzir chamadas repetidas.

## Tabelas legadas preservadas

As tabelas `diretores` e `filmes` ainda constam no esquema SQL para compatibilidade com bancos já instalados. A aplicação atual não as consulta nem oferece operações de cadastro, edição ou exclusão de filmes e diretores. Os dados existentes não são apagados.

### diretores
- `id`: chave primária auto incremento.
- `nome`, `nacionalidade`, `data_nascimento`, `biografia`, `foto`.
- `criado_em`: data de criação.

### filmes
- `id`: chave primária auto incremento.
- `diretor_id`: chave estrangeira para `diretores.id`.
- `titulo`, `ano`, `genero`, `sinopse`, `trailer_link`, `capa`.
- `criado_em`: data de criação.

Essas tabelas legadas mantêm a chave estrangeira `filmes.diretor_id` com `ON DELETE RESTRICT`.

## Consultas de catálogo

Filmes, diretores, detalhes e filmografias são obtidos do TMDB pelo backend PHP. O navegador não recebe o token da API. O MySQL guarda autenticação, favoritos e cache; não é a fonte dos cards exibidos em Explorar.
