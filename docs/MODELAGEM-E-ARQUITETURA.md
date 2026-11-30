# Modelagem e arquitetura — CineCatalog

## Arquitetura lógica

```text
Navegador (HTML5 + CSS3 + JavaScript)
                |
                v
       Apache / PHP (XAMPP)
                |
 PDO prepared statements (auth) + mysqli (catalog)
                |
                v
          MySQL / InnoDB
          /      |      \\
     usuarios diretores filmes
                         |
                   diretor_id (FK)
```

## Entidades

### usuarios
- `id`: chave primária auto incremento.
- `usuario` e `email`: identificadores únicos.
- `senha`: hash gerado com `password_hash()`.
- `criado_em`: data de criação.

### autenticação
- `auth_login_attempts`: contador e bloqueio temporário por IP/identificador.
- `auth_remember_tokens`: selector e hash do validator para sessões persistentes rotativas.
- `auth_password_resets`: tokens de uso único e expiração para redefinição de senha.

### diretores
- `id`: chave primária auto incremento.
- `nome`, `nacionalidade`, `data_nascimento`, `biografia`, `foto`.
- `criado_em`: data de criação.

### filmes
- `id`: chave primária auto incremento.
- `diretor_id`: chave estrangeira para `diretores.id`.
- `titulo`, `ano`, `genero`, `sinopse`, `trailer_link`, `capa`.
- `criado_em`: data de criação.

## Cardinalidade

`DIRETORES (1) ---- (N) FILMES`.

Cada filme pertence a um diretor. Um diretor pode possuir nenhum, um ou vários filmes. A regra `ON DELETE RESTRICT` impede remover um diretor enquanto houver filmes associados.

## Consultas da biblioteca

A biblioteca local de gerenciamento monta uma consulta SQL dinâmica, mas todos os valores recebidos do usuário são enviados por prepared statements. Seus filtros são independentes e combináveis: busca textual, diretor, gênero e ano. A experiência principal de descoberta também consulta o TMDB e combina pesquisa, diretor, gênero, ano e categoria.
