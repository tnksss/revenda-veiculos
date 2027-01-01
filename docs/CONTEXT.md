# Contexto do Projeto — AutoGestor (Tobias Veículos)

Sou o responsável pelo desenvolvimento e operação do **AutoGestor**, um sistema Laravel + Filament para a loja **Tobias Veículos** em **Guarapuava - PR**.

## Estado Atual do Projeto (Janeiro/2027)
- **Stack:** Laravel + Filament + PHP 8.4 + Tailwind/Alpine + SQLite em testes.
- **Qualidade & CI:**
  - PHPStan estabilizado no **Nível 8 com 0 erros** (Nível 9 testado e descartado por gerar 108 erros de `mixed` em bordas do Filament/APIs externas).
  - Padronização **Laravel Pint** aplicada em todo o repositório (177 arquivos).
  - Dependências atualizadas com `composer update` após auditoria de segurança.
  - Suíte de testes com **156 testes / 840 asserções 100% verdes**.
  - Workflow do GitHub Actions ativo em `.github/workflows/ci.yml` rodando Pint, PHPStan Nível 8, `composer audit --locked` e `php artisan test` em todo push/PR na `main`.
- **SEO Local (Guarapuava):**
  - `<title>`, `<meta name="description">`, `<h1>` da home e schema `AutoDealer` otimizados para "loja de veículos em Guarapuava" em `resources/views/layouts/public.blade.php` e `resources/views/catalog/index.blade.php`, com `SeoEndpointsTest` atualizado e verde.
  - Ações externas em andamento: Google Search Console (indexação) e Perfil da Empresa no Google (categoria *Revendedora de carros*, fotos e avaliações).
- **Segurança / Checklist Pendente de Revisão:**
  - Avaliar cast `'encrypted'` em campos sensíveis em repouso (`consignor_pix_key`, `consignor_document`, tokens de webhook).
  - Conferir `throttle` nas rotas públicas (`LeadController` e `TrackEventController`).
  - Validar `acceptedFileTypes` e `maxSize` no `FileUpload` da galeria de veículos.
  - Confirmar em produção: `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `URL::forceScheme('https')` e headers de segurança no servidor web.

## Próximas Frentes de Feature (a priorizar)
1. **Fechamento de Venda & Financeiro** (evoluir `MarkVehicleAsSoldAction` com valor final, forma de pagamento, banco, vendedor, margem líquida real, comissão e repasse de consignados).
2. **CRM de Leads & Follow-up** (timeline de interações, data de próximo follow-up com alerta de atraso, motivo de perda).
3. **Avaliação de Troca (Trade-in) na Vitrine** (campos FIPE integrados quando `has_trade_in` estiver marcado).
4. **Qualidade de Vida** (alertas de estoque parado >45/60 dias e comparador de veículos).

## Preferência de Trabalho
- Respostas diretas, práticas e em português.
- Sempre que possível, comandos de terminal completos e encadeados para eu rodar direto em `~/workspace/laravel/revenda-veiculos`.
