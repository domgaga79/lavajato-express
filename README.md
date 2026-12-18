# LavaJato Express

Sistema web completo para controle de lava jato, estética automotiva e serviços rápidos.

## Tecnologia

- PHP 8.0+ recomendado PHP 8.4+
- MySQL 8 ou MariaDB 10.6+
- HTML, CSS, JavaScript e Bootstrap 5 via CDN
- Compatível com hospedagem compartilhada

## Módulos incluídos

- Login e permissões por perfil
- Dashboard
- Clientes
- Veículos
- Serviços
- Nova ordem de serviço
- Lista de ordens
- Painel de lavagem
- Caixa com abertura, recebimento, movimentações e fechamento
- Impressão de OS em 58mm
- Impressão de fechamento em 58mm
- Relatórios
- Estoque básico de produtos/insumos
- Logs de ações
- OG tags e ícone SVG

## Instalação rápida

1. Crie o banco de dados no servidor.
2. Importe o arquivo:

```sql
database/lavajato_schema.sql
```

3. Edite o arquivo:

```php
app/config.php
```

Altere os dados:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'bacuridi_lavajato');
define('DB_USER', 'seu_usuario');
define('DB_PASS', 'sua_senha');
```

4. Suba as pastas para o servidor.
5. Acesse:

```text
/public/login.php
```

Se seu domínio já apontar direto para a pasta `public`, acesse apenas o domínio.

## Login padrão

```text
E-mail: admin@lavajatoexpress.com
Senha: admin123
```

Altere a senha imediatamente após o primeiro acesso.

## Perfis

- `admin`: acesso total
- `atendente`: clientes, veículos, OS e caixa
- `lavagem`: painel operacional da lavagem
- `caixa`: caixa e relatórios

## Observações importantes

- A pasta `app/` possui `.htaccess` para bloquear acesso direto.
- A pasta `database/` também possui `.htaccess`.
- Em produção, o ideal é configurar o domínio para apontar para `public/`.
- Caso use subpasta, mantenha a estrutura original e acesse `public/login.php`.

## Fluxo de uso

1. Cadastre cliente.
2. Cadastre veículo.
3. Cadastre/ajuste serviços.
4. Crie uma nova OS.
5. Acompanhe no painel de lavagem.
6. Abra o caixa.
7. Receba a OS.
8. Feche e imprima o caixa.

## Próximas evoluções sugeridas

- Multitenant com tabela de empresas e planos
- PWA/offline para registrar OS mesmo sem internet
- Agendamento online
- Página pública para o cliente consultar status pela placa
- Integração avançada com WhatsApp
- Controle automático de consumo de produtos por serviço

### Se o servidor não permitir `CREATE DATABASE`

Use o arquivo alternativo abaixo depois de selecionar o banco no phpMyAdmin:

```sql
database/lavajato_schema_importar_no_banco.sql
```
