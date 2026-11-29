INSERT INTO banners (titulo, subtitulo, imagem, link, ativo, ordem)
SELECT 'Crédito com transparência', 'Simule, analise e contrate com segurança.', '', '#simulador', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM banners WHERE titulo = 'Crédito com transparência');

INSERT INTO banners (titulo, subtitulo, imagem, link, ativo, ordem)
SELECT 'Simulação sem compromisso', 'Descubra o valor da parcela antes de decidir.', '', '#simulador', 1, 2
WHERE NOT EXISTS (SELECT 1 FROM banners WHERE titulo = 'Simulação sem compromisso');

INSERT INTO banners (titulo, subtitulo, imagem, link, ativo, ordem)
SELECT 'Atendimento que acompanha você', 'Dúvidas? Nossa equipe está pronta para ajudar.', '', '#contato', 1, 3
WHERE NOT EXISTS (SELECT 1 FROM banners WHERE titulo = 'Atendimento que acompanha você');

UPDATE banners SET link = '#simulador', ativo = 1, ordem = 1 WHERE titulo = 'Crédito com transparência';
UPDATE banners SET link = '#simulador', ativo = 1, ordem = 2 WHERE titulo = 'Simulação sem compromisso';
UPDATE banners SET link = '#contato', ativo = 1, ordem = 3 WHERE titulo = 'Atendimento que acompanha você';
