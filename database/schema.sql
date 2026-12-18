CREATE TABLE configuracoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chave VARCHAR(80) NOT NULL UNIQUE,
    valor TEXT NULL,
    atualizado_em DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    role ENUM('admin','atendente','lavagem','caixa') NOT NULL DEFAULT 'atendente',
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_usuarios_role (role),
    INDEX idx_usuarios_ativo (ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(160) NOT NULL,
    whatsapp VARCHAR(30) NULL,
    cpf_cnpj VARCHAR(30) NULL,
    email VARCHAR(160) NULL,
    endereco VARCHAR(255) NULL,
    observacoes TEXT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_clientes_nome (nome),
    INDEX idx_clientes_whatsapp (whatsapp),
    INDEX idx_clientes_ativo (ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE veiculos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    placa VARCHAR(20) NULL,
    marca VARCHAR(80) NULL,
    modelo VARCHAR(120) NOT NULL,
    cor VARCHAR(60) NULL,
    tipo ENUM('carro','moto','caminhonete','caminhao','outro') NOT NULL DEFAULT 'carro',
    observacoes TEXT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_veiculos_clientes FOREIGN KEY (cliente_id) REFERENCES clientes(id),
    INDEX idx_veiculos_cliente (cliente_id),
    INDEX idx_veiculos_placa (placa),
    INDEX idx_veiculos_ativo (ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE servicos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(140) NOT NULL,
    descricao TEXT NULL,
    preco DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    tempo_estimado INT NULL,
    comissao_percentual DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_servicos_ativo (ativo),
    INDEX idx_servicos_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE caixas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    status ENUM('aberto','fechado') NOT NULL DEFAULT 'aberto',
    valor_inicial DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    valor_informado DECIMAL(10,2) NULL,
    valor_calculado DECIMAL(10,2) NULL,
    diferenca DECIMAL(10,2) NULL,
    aberto_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fechado_em DATETIME NULL,
    observacoes TEXT NULL,
    CONSTRAINT fk_caixas_usuarios FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    INDEX idx_caixas_status (status),
    INDEX idx_caixas_aberto_em (aberto_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ordens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    veiculo_id INT NOT NULL,
    caixa_id INT NULL,
    funcionario_id INT NULL,
    status ENUM('aberta','aguardando','em_lavagem','finalizacao','pronto','entregue','cancelado') NOT NULL DEFAULT 'aberta',
    valor_bruto DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    desconto DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    valor_total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    forma_pagamento ENUM('dinheiro','pix','cartao_credito','cartao_debito','fiado','cortesia') NULL,
    pago TINYINT(1) NOT NULL DEFAULT 0,
    observacoes TEXT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    finalizado_em DATETIME NULL,
    CONSTRAINT fk_ordens_clientes FOREIGN KEY (cliente_id) REFERENCES clientes(id),
    CONSTRAINT fk_ordens_veiculos FOREIGN KEY (veiculo_id) REFERENCES veiculos(id),
    CONSTRAINT fk_ordens_caixas FOREIGN KEY (caixa_id) REFERENCES caixas(id),
    CONSTRAINT fk_ordens_funcionarios FOREIGN KEY (funcionario_id) REFERENCES usuarios(id),
    INDEX idx_ordens_status (status),
    INDEX idx_ordens_pago (pago),
    INDEX idx_ordens_criado_em (criado_em),
    INDEX idx_ordens_cliente (cliente_id),
    INDEX idx_ordens_veiculo (veiculo_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ordem_servicos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ordem_id INT NOT NULL,
    servico_id INT NOT NULL,
    nome_snapshot VARCHAR(140) NOT NULL,
    preco_snapshot DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    quantidade INT NOT NULL DEFAULT 1,
    total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    funcionario_id INT NULL,
    status ENUM('pendente','em_execucao','concluido','cancelado') NOT NULL DEFAULT 'pendente',
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_os_ordens FOREIGN KEY (ordem_id) REFERENCES ordens(id) ON DELETE CASCADE,
    CONSTRAINT fk_os_servicos FOREIGN KEY (servico_id) REFERENCES servicos(id),
    CONSTRAINT fk_os_funcionarios FOREIGN KEY (funcionario_id) REFERENCES usuarios(id),
    INDEX idx_os_ordem (ordem_id),
    INDEX idx_os_servico (servico_id),
    INDEX idx_os_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pagamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ordem_id INT NOT NULL,
    caixa_id INT NOT NULL,
    forma_pagamento ENUM('dinheiro','pix','cartao_credito','cartao_debito','fiado','cortesia') NOT NULL,
    valor DECIMAL(10,2) NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pagamentos_ordens FOREIGN KEY (ordem_id) REFERENCES ordens(id),
    CONSTRAINT fk_pagamentos_caixas FOREIGN KEY (caixa_id) REFERENCES caixas(id),
    INDEX idx_pagamentos_caixa (caixa_id),
    INDEX idx_pagamentos_criado_em (criado_em),
    INDEX idx_pagamentos_forma (forma_pagamento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE movimentacoes_caixa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    caixa_id INT NOT NULL,
    tipo ENUM('entrada','saida') NOT NULL,
    descricao VARCHAR(180) NOT NULL,
    valor DECIMAL(10,2) NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_mov_caixa FOREIGN KEY (caixa_id) REFERENCES caixas(id),
    INDEX idx_mov_caixa (caixa_id),
    INDEX idx_mov_tipo (tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE produtos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(140) NOT NULL,
    unidade VARCHAR(30) NOT NULL DEFAULT 'un',
    quantidade DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    estoque_minimo DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    custo DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_produtos_ativo (ativo),
    INDEX idx_produtos_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NULL,
    acao VARCHAR(180) NOT NULL,
    alvo VARCHAR(80) NULL,
    alvo_id INT NULL,
    ip VARCHAR(60) NULL,
    user_agent TEXT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_logs_usuarios FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    INDEX idx_logs_usuario (usuario_id),
    INDEX idx_logs_criado_em (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

