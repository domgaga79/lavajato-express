-- Dados totalmente ficticios. Somente banco descartavel de CI.
INSERT INTO clientes(nome) VALUES ('Cliente Demo A'),('Cliente Demo B'),('Cliente Demo C');
INSERT INTO servicos(nome,preco,tempo_estimado) VALUES ('Lavagem completa',70,60),('Lavagem simples',40,30),('Higienizacao interna',150,120);

SET @c=(SELECT MIN(id) FROM clientes);
SET @c2=(SELECT MAX(id) FROM clientes);
INSERT INTO veiculos (cliente_id,placa,marca,modelo,cor) VALUES (@c,'DEMO-A','Exemplo','Hatch Demo','Prata'),(@c2,'DEMO-B','Exemplo','SUV Demo','Azul');
SET @v=(SELECT MIN(id) FROM veiculos);
SET @v2=(SELECT MAX(id) FROM veiculos);
INSERT INTO ordens (cliente_id,veiculo_id,status,valor_bruto,valor_total) VALUES (@c,@v,'em_lavagem',70,70),(@c2,@v2,'aguardando',150,150);
