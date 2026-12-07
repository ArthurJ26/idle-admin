# idle. — Painel administrativo

Painel web de moderação e métricas do aplicativo [idle.](../) (Android + Firebase), feito em PHP 8.1+ sem Composer. Conversa com o Firestore e o Realtime Database por REST, usando uma conta de serviço do Firebase.

Desenvolvido como parte do TCC (requisitos RF016 a RF019: autenticar administração, moderar denúncias, suspender/banir contas e visualizar métricas).

## Funcionalidades

- **Login de administração:** e-mail e senha pelo Firebase Auth; só entra quem tem o documento `admins/<UID>` com `ativo: true`
- **Visão geral:** usuários, novos cadastros, online agora, denúncias pendentes, acessos, suspensos/banidos
- **Gráficos:** novos cadastros por dia e acessos por dia (7, 30 ou 90 dias)
- **Denúncias:** aceitar e encerrar (suspensão ou banimento, com remoção opcional da publicação) ou arquivar
- **Usuários:** busca, suspender, banir e reativar contas
- **Exportação:** CSV de denúncias e de métricas
- **Proteções:** CSRF, sessão regenerada no login, proteção contra injeção de fórmulas em CSV

## Requisitos

- PHP 8.1+ com a extensão `openssl` (`curl` é opcional; sem ele o painel usa streams do PHP)
- Um projeto Firebase com Authentication (e-mail/senha), Firestore e Realtime Database

## Configuração

1. No Firebase Console, abra **Configurações do projeto > Contas de serviço > Gerar nova chave privada**. Salve o arquivo como `storage/service-account.json`.
2. Copie `config.example.php` para `config.local.php` e preencha `project_id`, `database_url` e `web_api_key` (Configurações do projeto > Geral).
3. No **Authentication**, crie o usuário administrador e copie o UID. Use um e-mail diferente dos usuários do app.
4. No Firestore, crie o documento `admins/<UID>` com `ativo: true`, `nome: "Seu nome"` e `nivelAcesso: "admin"`.
5. Rode localmente: `php -S localhost:8080 -t public` e abra http://localhost:8080

Também funciona no XAMPP: copie a pasta para `htdocs` e acesse `/idle_admin/public/`.

## Segurança

- **Nunca versione** `config.local.php` nem `storage/service-account.json`. Ambos estão no `.gitignore`.
- Em produção, use HTTPS, aponte a raiz do site para `public/` e mantenha `storage/` e `config.local.php` fora do alcance da web.
- Revise e publique `firestore.rules.sugerido` para que o app não consiga alterar os campos de penalidade (`statusConta`, `suspensoAte`, `motivoPenalidade`).
- Se uma chave vazar, revogue-a no Firebase/Google Cloud e gere outra.

## Estrutura

```
public/    # index.php (rotas) e style.css, única pasta exposta na web
src/       # Firebase (REST + JWT), Auth, Http, regras de domínio e métricas
views/     # telas (login, dashboard, denúncias, usuários)
storage/   # chave da conta de serviço (não versionada)
```

## Dados criados pelo painel

`penalidades` (tipo, motivo, duração, adminId) e, nos usuários, os campos `statusConta` (`ativo`, `suspenso` ou `banido`), `suspensoAte` e `motivoPenalidade`.

Os novos cadastros só contam usuários criados depois da versão do app que grava `criadoEm`.
