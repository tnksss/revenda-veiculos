# Infraestrutura, Seguranca e Deploy - Tobias Veiculos

> Documento de referencia tecnica do ambiente de producao e rotinas operacionais do SaaS Tobias Veiculos.

---

## 1. Visao Geral da Stack

- Backend / Painel: Laravel 13, Filament (Admin em /admin), Livewire, PHP 8.4-FPMj- Banco de Dados: PostgreSQL (producao no servidor; container pgsql via Laravel Sail no ambiente local)
- Servidor Web & Filas: Nginx + Supervisor (tobias-worker processando jobs assincronos)
- Servidor Cloud: DigitalOcean Droplet (tobias-veiculos-prod)
  - IPv4: 159.203.175.52
  - Sistema Operacional: Ubuntu 24.04 LTS (NYC3)
  - Recursos: 2 GB RAM + 2 GB Swap
  - Diretorio da Aplicacao: /var/www/tobias-veiculos

---

## 2. Sistema de Metricas e Analytics

- Model / Tabela: App\Models\SiteEvent (site_events)
  - Conformidade LGPD com hash diario de IP (ip_hash) e filtro automatico de bots/crawlers.
  - Tipos de eventos rastreados: page_view, vehicle_view, whatsapp_click.
- Fluxo de Coleta:
  - Middleware TrackPageView registra acessos nas rotas publicas (ignora /admin e /livewire).
  - TrackEventController + navigator.sendBeacon registra cliques nos botoes de WhatsApp sem bloquear a navegacao.
  - AnalyticsTracker despacha o job assincrono RecordSiteEventJob para a fila do Supervisor.
-@Painel Administrativo (/admin):
  - App\Filament\Widgets\TrafficStatsOverview (Visitantes Unicos, Visualizacoes de Veiculos, Cliques no WhatsApp).
  - App\Filament\Widgets\TopVehiclesTable (Veiculos mais acessados nos ultimos 30 dias, exibindo brand, model, year_model).
- Integracoes Externas: Partial Blade analytics-scripts.blade.php preparado para Google Analytics 4 (GA4) e Microsoft Clarity via variaveis de ambiente.

---

## 3. Seguranca e Automacao no Droplet

- Acesso SSH: Autenticacao restrita exclusivamente a chave publica (PubkeyAuthentication yes, PasswordAuthentication no em /etc/ssh/sshd_config.d/99-hardening.conf).
- Firewall (UFW): Ativo, permitindo apenas OpenSSH (22) e Nginx Full (80/443).
- Fail2Ban: Ativo com backend = systemd (python3-systemd) na jail sshd (/etc/fail2ban/jail.local), banindo IPs por 1h apos 3 falhas em 10 minutos.
- Backup Diario do PostgreSQL:
  - Script: /usr/local/bin/backup-tobias-db.sh
  - Cron: /etc/cron.d/tobias-db-backup (executa todos os dias as 03:00).
  - Destino: /var/backups/postgresql/*.sql.gz com retencao automatica de 7 dias.
- Limpeza Automatica de Eventos Antigos:
  - Agendado em routes/console.php (prune-old-site-events): remove registros de site_events com mais de 90 dias diariamente as 04:00.
  - Cron do Laravel: /etc/cron.d/tobias-laravel-schedule executando php artisan schedule:run a cada minuto como www-data.

---

## 4. Fluxo de Deploy (Notebook -> GitHub -> Producao)

### No Notebook (Ambiente Local)
    ./vendor/bin/sail artisan test
    git add .
    git commit -m "feat: descricao da alteracao"
    git push origin main

### No Servidor (Atualizar Producao via SSH)
    ssh root@159.203.175.52 "cd /var/www/tobias-veiculos && git fetch origin && git reset --hard origin/main && sudo -u www-data composer install --no-dev --optimize-autoloader && php artisan migrate --force && sudo -u www-data php artisan filament:clear-cached-components && sudo -u www-data php artisan optimize:clear && chown -R www-data:www-data /var/www/tobias-veiculos && chmod -R 775 storage bootstrap/cache && supervisorctl restart all"

---

## 5. Virada do Dominio Definitivo e SSL (tobiasveiculos.com.br)

### Etapa A - Apontamento de DNS (Registro.br)
Criar dois registros tipo A apontando para 159.203.175.52:
- Tipo A | Nome: @ (ou vazio) | Dados: 159.203.175.52
- Tipo A | Nome: www | Dados: 159.203.175.52

Validar propagacao:
    dig +short tobiasveiculos.com.br
    dig +short www.tobiasveiculos.com.br

### Etapa B - Nginx, Certificado SSL (Certbot) e Modo Producao no .env
(Alerta: substituir seu-email@gmail.com pelo e-mail administrativo real antes de executar):

    ssh root@159.203.175.52 "NGINX_CONF=\$(grep -rl '/var/www/tobias-veiculos/public' /etc/nginx/sites-available/ | head -n 1) && sed -I 's| server_name .* | server_name tobiasveiculos.com.br www.tobiasveiculos.com.br; |' \"$NGINX_CONF\" && nginx -t && systemctl reload nginx && apt-get update -qq && apt-get install -y -xq certbot python3-certbot-nginx && certbot --nginx -d tobiasveiculos.com.br -d www.tobiasveicullos.com.br --non-interactive --agree-tos -m seu-email@gmail.com --redirect && cd /var/www/tobias-veiculos && sed -i 's|^APP_ENV=.*|APP_ENV=production|' .env && sed -i 's|^APP_DEBUG>.*|APP_DEBUG=false|' .env && sed -i 's|^APP_URL>.*|APP_URL=https://tobiasveiculos.com.br|' .env && (grep -q '^SESSION_SECURE_COOKIE= ' .env && sed -i 's|^SESSION_SECURE_COOKIE=.*|SESSION_SECURE_COOKIE=true|' .env || echo 'SESSION_SECURE_COOKIE=true' >> .env) && sudo -u www-data php artisan optimize:clear && sudo -u www-data php artisan config:cache && sudo -u www-data php artisan route:cache && sudo -u www-data php artisan view:cache && supervisorctl restart all"
