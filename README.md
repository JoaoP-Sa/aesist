# Introdução

Este arquivo tem como finalidade deixar registrado padrões de desenvolvimento que devem ser
seguidos neste projeto, além de informar sobre recursos que foram implementados no código e
que podem ser utilizados para agilizar a vida do desenvolvedor nas próximas implementações.


# Arquitetura do Projeto

Este projeto utiliza arquitetura **MVC** para estruturar os arquivos e diretórios de acordo
com sua finalizade de uso, onde temos no diretório App os arquivos de Models e Controllers,
e no diretório src/views temos os arquivos de template (Views), e apesar do projeto ter como
pilar o conceito de model, view e controller existem outros tipos de recursos e funcionalidades 
que são muito importantes no projeto também, mas tudo o que há no projeto gira em torno desse core.


# Requisições HTTP

Neste projeto as páginas são acessadas através de requisições GET comuns (ou seja, não se trata de
um SPA), no entanto, utilizamos requisições ajax para atualizar certos conteúdos de uma página,
como por exemplo registros de uma tabela. E vale ressaltar também que todas as requisições que
**NÃO** forem do tipo GET irão exigir que o csrf token seja passado no body da requisição (com
exceção das requisições presentes na página de login e de registro).


# Sobre o Projeto (texto gerado por IA)

● Projeto Combatentes - Visão Geral

  Do que se trata

  Este é um sistema de gerenciamento de combatentes/lutadores desenvolvido em português. O sistema permite gerenciar:

  - Atletas/Lutadores - cadastro completo com dados pessoais, biometria (altura, peso, data de nascimento), foto e histórico de
  lutas
  - Equipes - times/organizações que gerenciam os atletas
  - Categorias - sistema de classificação flexível baseado em idade, peso ou número de lutas
  - Usuários - controle de acesso e autenticação

  É uma aplicação web tradicional com renderização server-side, usando AJAX para atualizações dinâmicas.

  Tecnologias Utilizadas

  Backend:
  - PHP 8.2 com Apache (Docker)
  - Framework MVC customizado (desenvolvido do zero)
  - Twig para templates
  - PDO para banco de dados
  - MySQL 5.7

  Frontend:
  - Bootstrap CSS
  - jQuery + DataTables
  - SweetAlert2 para notificações
  - Font Awesome

  Organização do Projeto

  /combatentes
  ├── App/                          # Núcleo da aplicação
  │   ├── Controllers/              # Controladores MVC
  │   ├── Models/                   # Modelos de dados
  │   ├── Services/                 # Camada de lógica de negócio
  │   ├── Router/                   # Sistema de rotas
  │   │   ├── web.php              # Rotas web
  │   │   ├── api.php              # Rotas API
  │   │   └── middleware.php       # Middlewares
  │   ├── helpers/                  # Funções utilitárias
  │   ├── Container.php            # Injeção de dependência
  │   └── Database.php             # Camada de abstração do BD
  ├── src/
  │   ├── views/                    # Templates Twig
  │   │   ├── components/          # Componentes reutilizáveis
  │   │   └── pages/               # Páginas
  │   ├── js/pages/                # JavaScript específico por página
  │   ├── css/                      # Estilos
  │   └── img/                      # Imagens
  ├── public/                       # Assets públicos
  ├── index.php                     # Ponto de entrada
  ├── docker-compose.yaml          # Configuração Docker
  └── db.sql                        # Schema do banco

  Arquitetura

  O projeto segue uma arquitetura MVC com camada de serviços:

  1. Controllers (App/Controllers/) - Recebem requisições HTTP e delegam para serviços
  2. Services (App/Services/) - Contêm a lógica de negócio
  3. Models (App/Models/) - Interagem diretamente com o banco de dados
  4. Views (src/views/) - Templates Twig para renderização

  Padrões Implementados:
  - Injeção de dependência via Container customizado
  - Soft delete (exclusão lógica ao invés de física)
  - Audit trail (rastreamento de quem criou/editou/deletou registros)
  - Middleware para controle de acesso
  - Rotas nomeadas para geração de URLs

  Banco de Dados

  5 tabelas principais:
  - users - Contas de usuários
  - teams - Equipes de lutadores
  - athletes - Atletas/lutadores
  - categories - Categorias de classificação
  - athletes_x_categories - Relacionamento N:N entre atletas e categorias

  Todas as tabelas incluem campos de auditoria (created_by, updated_by, deleted_by) e suporte a soft delete.

  Funcionalidades Implementadas

  ✅ Autenticação (login/registro/logout)✅ CRUD completo de Equipes✅ CRUD completo de Atletas (com upload de fotos)✅ CRUD
  completo de Categorias (recém implementado, conforme histórico git)✅ Sistema de categorização flexível por idade, peso ou número
  de lutas✅ Tabelas dinâmicas com DataTables✅ API REST para operações AJAX

  O arquivo /home/joao/Documents/works/combatentes/src/js/pages/athletes/index.js que você tem aberto contém o JavaScript
  responsável por gerenciar a página de atletas, incluindo operações CRUD via AJAX.