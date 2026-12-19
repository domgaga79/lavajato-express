# Instalação e homologação — Lavajato Express

> Importação parcial, sem dados de produção. Este guia foi elaborado a partir dos arquivos presentes no repositório e descreve um ambiente novo e isolado. Não é um procedimento de atualização de uma instalação existente.

## 1. Requisitos e estrutura

- PHP 8.4 (versão usada no CI de sintaxe), PDO e pdo_mysql; valide as extensões necessárias aos módulos.
- MariaDB (10.11 usado na verificação automatizada) ou MySQL compatível, Apache com HTTPS para homologação remota.
- Git e acesso a um banco vazio dedicado, com usuário limitado a esse banco.

| Componente | Caminho |
|---|---|
| Configuração de exemplo | [app/config.example.php](../app/config.example.php) |
| Conexão | [app/db.php](../app/db.php) |
| Estrutura SQL | [database/schema.sql](../database/schema.sql) |
| Login | [public/login.php](../public/login.php) |
| Diretório web | public/ |

## 2. Preparar cópia e banco descartáveis

```bash
git clone https://github.com/domgaga79/lavajato-express.git
cd lavajato-express
php -v
php -m | grep -Ei 'PDO|pdo_mysql'
```

Crie um banco **vazio** no painel MySQL/cPanel ou em uma instância local dedicada a testes; crie um usuário com acesso somente a ele. Revise o schema publicado (12 tabelas). Importe, em terminal, substituindo USUARIO_TESTE e BANCO_TESTE:

```bash
mysql -u USUARIO_TESTE -p BANCO_TESTE < database/schema.sql
```

Alternativamente selecione o banco correto no phpMyAdmin e importe o mesmo arquivo. Não importe sobre tabelas existentes. O schema contém estrutura selecionada; não traz registros iniciais.

## 3. Configurar sem versionar credenciais

Na raiz do clone, somente se o destino não existir:

```bash
umask 077
cp -n app/config.example.php app/config.php
chmod 600 app/config.php
git check-ignore app/config.php
```

Edite o arquivo local e preencha DB_HOST, DB_NAME, DB_USER e DB_PASS; ajuste APP_URL para o endereço de homologação.  Não publique senhas, dumps ou configurações reais.

## 4. Preparar administrador fictício

O schema não contém conta padrão. Em banco novo de homologação, procure primeiro um procedimento administrativo seguro próprio. Se não estiver disponível, o exemplo abaixo é compatível com as colunas declaradas para o administrador inicial. Confirme a estrutura antes de executá-lo.

Gere um hash com PHP, digitando uma senha forte exclusiva sem eco no terminal Bash:

```bash
read -rs -p 'Senha de homologacao: ' SENHA; printf '\n'
printf '%s' "$SENHA" | php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT), PHP_EOL;'
unset SENHA
```

No cliente SQL conectado **ao banco descartável**, substitua SUBSTITUA_PELO_HASH pelo hash gerado localmente (nunca a senha em texto puro). Troque o e-mail fictício se necessário, sem usar conta de produção.

```sql
INSERT INTO usuarios (nome, email, senha, role, ativo)
VALUES ('Administrador de teste', 'admin@example.invalid', 'SUBSTITUA_PELO_HASH', 'admin', 1);
```

Não execute novamente se a conta já existir. Outras tabelas de configuração e cadastros iniciais podem exigir preparação adicional na interface; este exemplo não é um instalador completo.

## 5. Raiz web e acesso

Configure o document root do subdomínio de homologação para `public/`, mantendo o clone inteiro fora da web. Não aponte para o diretório pai.

Para uma inspeção local simples (somente na máquina de teste), execute `php -S 127.0.0.1:8080 -t public` e abra http://127.0.0.1:8080/login.php. O servidor embutido não interpreta .htaccess; rotas, HTTPS e cookies precisam ser homologados separadamente no Apache.

## 6. Checklist funcional de homologação

- [ ] Acesso inicial, login incorreto, logout e restrições por perfil.
- [ ] Cliente, veículo e serviço.
- [ ] Ordem de serviço e painel de lavagem.
- [ ] Recebimento, movimentação de caixa e impressão térmica.
- [ ] Dados fictícios, erros de banco, responsividade e recuperação de backup.
- [ ] URLs privadas, configuração, SQL e logs inacessíveis pela web.

Teste os perfis atendente, lavagem e caixa separadamente.

## 7. Validação contínua

O [lint PHP](https://github.com/domgaga79/lavajato-express/actions/workflows/php-lint.yml) verifica a sintaxe. O [workflow de schema](https://github.com/domgaga79/lavajato-express/actions/workflows/schema-check.yml) carrega o SQL em MariaDB descartável e verifica a lista de tabelas e ausência de usuários iniciais. Ambos não acessam produção. A execução de fluxos de negócio acima continua sendo uma etapa separada; nenhum deploy foi feito para elaborar este manual.
