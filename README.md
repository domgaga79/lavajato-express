# LavaJato Express

[![PHP 8.4 — sintaxe](https://github.com/domgaga79/lavajato-express/actions/workflows/php-lint.yml/badge.svg)](https://github.com/domgaga79/lavajato-express/actions/workflows/php-lint.yml)

**Site do projeto:** [lavajato.bacuridigital.com](https://lavajato.bacuridigital.com) · [Catálogo Bacuri Digital](https://github.com/domgaga79/bacuri-sistemas)

> **Escopo deste repositório:** importação inicial parcial do código-fonte. A estrutura SQL foi extraída sem dados de produção; credenciais, dados pessoais e dependências adicionais não acompanham a publicação. A instalação completa ainda precisa ser validada.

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

## Instalação no ambiente de teste

[Guia detalhado de instalação e homologação](docs/INSTALACAO.md) (banco vazio, configuração local, administrador fictício e checklist).

1. Prepare um ambiente PHP e MySQL/MariaDB compatível com os requisitos do projeto.
2. Crie um banco vazio exclusivamente para teste e revise [database/schema.sql](database/schema.sql) antes de importá-lo. O arquivo contém estrutura selecionada; ajustes e dados iniciais podem ser necessários.
3. Copie `app/config.example.php` para `app/config.php` e configure as credenciais localmente. Não comite o arquivo de configuração real.
4. Configure a raiz pública conforme a estrutura da aplicação e valide autenticação, permissões e os módulos antes de qualquer implantação.
5. Crie os usuários iniciais por um procedimento administrativo seguro; não reutilize credenciais de demonstração.

## Acesso inicial

A importação não inclui contas pré-configuradas nem dados iniciais de produção. Crie usuários autorizados no ambiente de teste e defina senhas próprias.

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

### Banco no cPanel

Crie o banco pelo painel da hospedagem e, após revisão, use `database/schema.sql` no ambiente de teste.

## Validação automatizada

O GitHub Actions verifica a sintaxe dos arquivos PHP versionados com PHP 8.4. Essa checagem não executa a aplicação, não acessa banco de dados e não realiza deploy. A instalação e os fluxos de negócio precisam de homologação separada.

O [workflow de schema MariaDB](https://github.com/domgaga79/lavajato-express/actions/workflows/schema-check.yml) verifica a importação das 12 tabelas em banco descartável, sem dados reais, além da ausência de contas iniciais. Consulte o status da execução antes de considerar a estrutura validada.

O [workflow de autenticação HTTP](https://github.com/domgaga79/lavajato-express/actions/workflows/auth-check.yml) verifica login, CSRF, usuário inativo, renovação de sessão, painel e logout em PHP e MariaDB descartáveis. Não realiza deploy nem substitui a homologação dos módulos.

## Acesso fácil à demonstração

No ambiente de teste isolado, defina a variável `BACURI_DEMO=1` para exibir e preencher automaticamente o acesso de exemplo. O usuário deve existir no banco de demonstração; essa opção não cria contas nem muda senhas. Os dados de exemplo não devem ser usados em produção. Sem a variável, os campos ficam vazios.

O workflow de autenticação permite gerar novas capturas pela opção **Run workflow**, usando um banco descartável e uma conta fictícia.

## Telas do sistema

Capturas reais geradas em homologação isolada, com registros inteiramente fictícios. O login de demonstração é preenchido automaticamente somente quando o modo de teste está habilitado.

### Painel principal

![Painel principal — lavajato-express](docs/screenshots/dashboard.jpg)

### Cadastro e gestão de clientes

![Cadastro e gestão de clientes — lavajato-express](docs/screenshots/clientes.jpg)

### Catálogo de serviços

![Catálogo de serviços — lavajato-express](docs/screenshots/servicos.jpg)

### Ordens de serviço

![Ordens de serviço — lavajato-express](docs/screenshots/ordens.jpg)

### Painel de lavagem

![Painel de lavagem — lavajato-express](docs/screenshots/painel_lavagem.jpg)

### Acesso de demonstração

![Acesso de demonstração — lavajato-express](docs/screenshots/login.jpg)

[Execução que gerou as capturas](https://github.com/domgaga79/lavajato-express/actions/runs/50483237452).

[Execução das telas operacionais](https://github.com/domgaga79/lavajato-express/actions/runs/50483937114).


<!-- BACURI-COPYRIGHT-BEGIN -->

## Direitos autorais e licenciamento

**Copyright (c) 2026 Bacuri Digital - Iuri Abreu Garcia.**

Todos os direitos reservados sobre o codigo
proprietario de titularidade de seus autores.

O uso comercial do codigo proprietario depende
de autorizacao expressa ou licenciamento.

Consulte [Direitos autorais](COPYRIGHT.md).

Licencas de terceiros e direitos anteriormente
concedidos permanecem respeitados.

**Contratacao e demonstracoes:**
https://bacuridigital.com

<!-- BACURI-COPYRIGHT-END -->
