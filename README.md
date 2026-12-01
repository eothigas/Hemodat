# Hemodat — Sistema de Gestão de Banco de Sangue

Sistema web para controle de estoque de bolsas de sangue em hemocentros: entradas e saídas com consumo FIFO por validade, alertas de vencimento e de estoque mínimo, descarte de vencidas, histórico, relatório em PDF e gestão de usuários por perfil.

---

## Stack

| Camada | Tecnologia |
|--------|------------|
| Frontend | HTML5, Bootstrap 5.3, Vanilla JS |
| Backend | PHP 8.1+ (testado em 8.2), PDO |
| Banco de dados | MySQL / MariaDB (InnoDB, utf8mb4_unicode_ci) |
| Ícones | Bootstrap Icons 1.11.3 (CDN) |
| Gráficos | Chart.js 4.4.3 (CDN) |
| PDF | jsPDF 2.5.1 + jspdf-autotable 3.8.2 (CDN) |
| E-mail | `mail()` nativa (relay Hostinger em produção) |

---

## Funcionalidades

- **Dashboard** — estoque disponível, tipos disponíveis, alertas (vencidas, vencendo em 7 dias, abaixo do mínimo), gráfico por tipo e botão de descarte de vencidas.
- **Entrada** — registra bolsa (tipo, litros, coleta, validade) com validação de datas.
- **Saída** — consome as bolsas válidas na data, da que vence primeiro para a última (FIFO), podendo usar várias bolsas.
- **Relatórios** — gráfico filtrável (tipo, período de coleta) e **PDF com identidade visual**: KPIs, gráfico disponível × mínimo, detalhamento por tipo, movimentações do período e controle de validade.
- **Histórico** — entradas, saídas e descartes paginados, com responsável.
- **Configurações (admin)** — criar/remover usuários, promover/rebaixar, estoque mínimo por tipo.
- **Recuperação de senha** — wizard em 3 passos com código por e-mail.
- **Dark mode** — persistente, sincronizado com o Bootstrap (`data-bs-theme`).

> Estoque disponível considera apenas bolsas com `data_validade >= hoje`. Bolsas vencidas ficam como alerta até serem descartadas (registradas como saída com `motivo = 'descarte'`).

---

## Estrutura

```
Hemodat/
├── .htaccess                   # URLs limpas, bloqueio de pastas/arquivos internos, headers
├── index.php                   # Raiz → /home ou /login
├── login.php · forgot_password.php
├── home.php · entrada.php · saida.php · relatorio.php · historico.php · admin.php
│
├── includes/
│   ├── actions/                # Endpoints JSON (?action=...)
│   │   ├── auth.php            # login, logout, session, usuários, estoque mínimo
│   │   ├── bolsas.php          # entrada, saída, descarte, consultas, histórico, relatório
│   │   └── senha.php           # recuperar, validar, alterar
│   ├── functions/
│   │   ├── config.php          # Ambiente, sessão, DB, constantes, helpers
│   │   ├── csrf.php            # Token CSRF (GET direto retorna o token)
│   │   ├── secrets.php         # Credenciais (NÃO versionado)
│   │   └── secrets.example.php
│   └── other/
│       ├── header.php          # <head>, assets globais, anti-FOUC, minificador
│       └── sidebar.php         # Sidebar + topbar do app
│
├── assets/
│   ├── css/padrao.css          # Design system (tokens, dark mode, layout, login)
│   ├── css/componentes/toast.css
│   └── js/
│       ├── padrao/             # api.js (fetch+CSRF+helpers), app.js (logout/menu mobile),
│       │                       # toast.js, darkmode.js, main.js, security.js
│       └── custom/             # um JS por página + _movimentacao.js + relatorio_pdf.js
│
├── database/
│   ├── schema.sql              # Instalação nova (completa)
│   └── migrations/             # Bancos existentes: aplicar em ordem
└── imagens/                    # logo/ (svg/png) e favicon/
```

---

## Setup local (XAMPP)

1. Clonar em `C:/xampp/htdocs/_Pessoal/Hemodat`.
2. Credenciais: `cp includes/functions/secrets.example.php includes/functions/secrets.php` (local já funciona com root sem senha).
3. Banco novo: `mysql -u root < database/schema.sql` e criar o primeiro admin (instruções no fim do schema).
   Banco existente: aplicar `database/migrations/*.sql` em ordem.
4. `mod_rewrite` habilitado e `AllowOverride All`.
5. Acessar `http://localhost/_Pessoal/Hemodat/`.

Em local, a recuperação de senha não envia e-mail: o código aparece no console do navegador (`debug` no JSON).

## Deploy (Hostinger)

1. Enviar os arquivos (sem `vendor/`).
2. Criar `includes/functions/secrets.php` no servidor com as credenciais de produção.
3. Rodar `database/migrations/002_finalizacao.sql` no banco de produção (adiciona `entradas_log.email`, `saida_bolsas_sangue.motivo` e corrige collation — **obrigatório**, sem isso o histórico falha).
4. `.htaccess` cuida de URLs e bloqueios.

---

## Segurança

| Item | Implementação |
|------|---------------|
| Senhas | `password_hash` (bcrypt), rehash automático |
| Sessão | Cookie próprio `HEMODAT_SID`, `HttpOnly`, `SameSite=Lax`, `Secure` em produção, `session_regenerate_id` no login |
| Login | Rate limit: 5 falhas → bloqueio de 5 min |
| CSRF | Todos os POSTs (login, movimentações, admin, recuperação) |
| Autorização | Endpoints de dados exigem sessão; gestão exige `admin`; cadastro só por admin |
| Recuperação | Resposta genérica (sem enumeração), cooldown de 60s, 5 tentativas por código, TTL 15 min, troca de senha só após validar |
| Credenciais | Fora do git (`secrets.php`) |
| Erros | Handler global: log no servidor, mensagem genérica ao cliente |
| Arquivos | `.htaccess` bloqueia `includes/functions|other`, `database/`, `vendor/`, `.sql`, `README.md`, `composer.*` |
| XSS | Saídas escapadas (`htmlspecialchars` / `escHtml`), toasts com `textContent` |

---

## Autor

Desenvolvido por **Thiago Ferraz** — projeto pessoal de gestão de hemocentro.
