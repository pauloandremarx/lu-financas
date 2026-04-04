# Lu Finanças

Sistema de gestão financeira pessoal para controle de receitas, despesas e organização de orçamentos.

## 🚀 Tecnologias Utilizadas

Este projeto foi desenvolvido com uma arquitetura robusta em PHP, utilizando padrões modernos de desenvolvimento:

- **Linguagem:** PHP 8.x
- **Framework/Estrutura:** Estrutura personalizada baseada em MVC (Model-View-Controller)
- **Gerenciamento de Dependências:** Composer
- **Frontend:** HTML, CSS (Vanilla), Plates (Template Engine)
- **Segurança:** Validação de inputs, proteção contra CSRF e Middlewares de autenticação
- **Utilitários:** PHP-DI (Injeção de Dependência), Carbon (Manipulação de datas), Slim PSR-7 e FastRoute.

## 📁 Estrutura do Projeto

- `App/`: Core do sistema (Controllers, Models, Services, Middlewares).
- `bootstrap/`: Inicialização da aplicação.
- `public/`: Ponto de entrada (index.php) e ativos públicos.
- `storage/`: Logs e arquivos temporários.

## 🛠️ Como Instalar

1.  **Clonar o repositório:**
    ```bash
    git clone https://github.com/pauloandremarx/lu-financas.git
    cd lu-financas
    ```

2.  **Instalar dependências:**
    ```bash
    composer install
    ```

3.  **Configurar o ambiente:**
    - Renomeie o arquivo `.env.example` (se houver) para `.env` ou crie um novo.
    - Configure as credenciais do banco de dados no `.env`.

4.  **Servidor Local:**
    - Você pode usar o Laragon, XAMPP ou o servidor embutido do PHP:
    ```bash
    php -S localhost:8000 -t public
    ```

## 📝 Licença

Este projeto está sob a licença MIT.
