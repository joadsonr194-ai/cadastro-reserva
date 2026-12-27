# Portal Cadastro Reserva de Petrolina — versão administrável

## Requisitos de hospedagem
- PHP 8.1 ou superior
- Extensões PHP: PDO, PDO_SQLite, Fileinfo
- Permissão de escrita para as pastas `storage/` e `uploads/`
- HTTPS habilitado na hospedagem

## Instalação
1. Envie **todo o conteúdo desta pasta** para a pasta pública da hospedagem (por exemplo, `public_html`).
2. Confirme que `storage/` e `uploads/` têm permissão de escrita para o PHP (normalmente 755/775, conforme a hospedagem; evite 777).
3. Acesse `https://SEU-DOMINIO/setup.php`.
4. Crie seu usuário administrador e uma senha forte com pelo menos 12 caracteres.
5. Depois de concluir, **apague `setup.php` do servidor**.
6. Acesse `https://SEU-DOMINIO/index.php?page=login` e entre no painel.
7. No painel, cadastre notícias, convocações, comunicados e documentos.

## Painel
- Criar, editar e excluir publicações.
- Categorias: Notícia, Convocação, Comunicado e Transparência.
- Publicar ou salvar como rascunho.
- Anexar documentos PDF, JPG, PNG ou WEBP (até 12 MB).
- Links para fontes oficiais.

## Estrutura
- `index.php` — site público, login e painel administrativo.
- `setup.php` — criação inicial do administrador (remover após uso).
- `config.php` — banco SQLite, sessão, segurança e funções auxiliares.
- `assets/css/style.css` — identidade visual e responsividade.
- `assets/js/main.js` — JavaScript do front-end.
- `assets/img/logo-cadastro-reserva.png` — slogan enviado.
- `storage/` — banco de dados SQLite (criado automaticamente).
- `uploads/` — arquivos enviados pelo painel.

## Segurança e operação
- Senhas armazenadas com `password_hash`.
- Consultas preparadas via PDO.
- Proteção CSRF em formulários de alteração.
- Sessão com cookies HttpOnly e SameSite.
- Tipos de arquivo verificados por MIME; nomes internos aleatórios.
- Restrição de execução de PHP em `uploads/` e bloqueio web em `storage/` via `.htaccess` (Apache).
- Faça backups frequentes de `storage/` e `uploads/`.
- Não compartilhe sua senha administrativa pelo chat.

## Importante
Esta entrega inclui um backend PHP funcional com banco SQLite e painel administrativo, mas **não está hospedada nem conectada a um domínio**. A hospedagem precisa suportar PHP 8.1+ e SQLite. O arquivo `.htaccess` pressupõe Apache; em Nginx, aplique regras equivalentes na configuração do servidor. Teste em ambiente de hospedagem antes de anunciar o portal.
