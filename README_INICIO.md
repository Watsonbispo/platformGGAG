# 🚀 Como Iniciar o Projeto

## Toda vez que você voltar ao projeto:

unix:///run/supervisord.sock no such file
NAME             IMAGE                   COMMAND                  SERVICE   CREATED      STATUS        PORTS
cold_blood_app   cold_blood_system-app   "/usr/local/bin/entr…"   app       4 days ago   Up 14 hours   0.0.0.0:8080->8080/tcp, [::]:8080->8080/tcp, 9000/tcp, 0.0.0.0:8000->80/tcp, [::]:8000->80/tcp
cold_blood_db    mysql:8.0               "docker-entrypoint.s…"   db        8 days ago   Up 14 hours   33060/tcp, 0.0.0.0:3307->3306/tcp, [::]:3307->3306/tcp

## Verificar se está funcionando:

NAME             IMAGE                   COMMAND                  SERVICE   CREATED      STATUS        PORTS
cold_blood_app   cold_blood_system-app   "/usr/local/bin/entr…"   app       4 days ago   Up 14 hours   0.0.0.0:8080->8080/tcp, [::]:8080->8080/tcp, 9000/tcp, 0.0.0.0:8000->80/tcp, [::]:8000->80/tcp
cold_blood_db    mysql:8.0               "docker-entrypoint.s…"   db        8 days ago   Up 14 hours   33060/tcp, 0.0.0.0:3307->3306/tcp, [::]:3307->3306/tcp
cold_blood_app  | 2025-11-21 22:55:24,261 INFO success: php-fpm entered RUNNING state, process has stayed up for > than 1 seconds (startsecs)
cold_blood_app  | 2025-11-21 22:55:24,261 INFO success: websocket entered RUNNING state, process has stayed up for > than 1 seconds (startsecs)
cold_blood_app  | 2025-11-24 00:37:42,212 WARN received SIGQUIT indicating exit request
cold_blood_app  | 2025-11-24 00:37:42,213 INFO waiting for nginx, php-fpm, websocket to die
cold_blood_app  | 2025-11-24 00:37:42,218 WARN stopped: websocket (terminated by SIGTERM)
cold_blood_app  | 2025-11-24 00:37:43,259 INFO stopped: php-fpm (exit status 0)
cold_blood_app  | 2025-11-24 00:37:43,299 INFO stopped: nginx (exit status 0)
cold_blood_app  | Aguardando banco de dados...
cold_blood_app  | Aguardando MySQL...
cold_blood_app  | Banco de dados pronto!
cold_blood_app  | /usr/lib/python3.12/site-packages/supervisor/options.py:13: UserWarning: pkg_resources is deprecated as an API. See https://setuptools.pypa.io/en/latest/pkg_resources.html. The pkg_resources package is slated for removal as early as 2025-11-30. Refrain from using this package or pin to Setuptools<81.
cold_blood_app  |   import pkg_resources
cold_blood_app  | 2025-11-24 11:39:18,981 INFO Set uid to user 0 succeeded
cold_blood_app  | 2025-11-24 11:39:18,984 INFO supervisord started with pid 1
cold_blood_app  | 2025-11-24 11:39:19,988 INFO spawned: 'nginx' with pid 13
cold_blood_app  | 2025-11-24 11:39:19,991 INFO spawned: 'php-fpm' with pid 14
cold_blood_app  | 2025-11-24 11:39:19,993 INFO spawned: 'websocket' with pid 15
cold_blood_app  | 2025-11-24 11:39:21,078 INFO success: nginx entered RUNNING state, process has stayed up for > than 1 seconds (startsecs)
cold_blood_app  | 2025-11-24 11:39:21,078 INFO success: php-fpm entered RUNNING state, process has stayed up for > than 1 seconds (startsecs)
cold_blood_app  | 2025-11-24 11:39:21,078 INFO success: websocket entered RUNNING state, process has stayed up for > than 1 seconds (startsecs)
unix:///run/supervisord.sock no such file

## Acessos:

- Aplicação: http://localhost:8000
- phpMyAdmin: http://localhost:8080
- WebSocket: ws://localhost:8080/ws

## Versionamento Git:

No ramo main
Changes not staged for commit:
  (utilize "git add <arquivo>..." para atualizar o que será submetido)
  (use "git restore <file>..." to discard changes in working directory)
	modified:   .dockerignore
	modified:   .gitignore
	modified:   CONTAINERS.md
	modified:   Dockerfile
	modified:   INSTALL.md
	modified:   PLANEJAMENTO.md
	modified:   PROJETO.md
	modified:   README.md
	modified:   STATUS.md
	modified:   app/Controllers/AdminController.php
	modified:   app/Controllers/AuthController.php
	modified:   app/Controllers/DashboardController.php
	modified:   app/Controllers/HomeController.php
	modified:   app/Controllers/NicknameController.php
	modified:   app/Controllers/ProfileController.php
	modified:   app/Core/Config.php
	modified:   app/Core/Database.php
	modified:   app/Core/Router.php
	modified:   app/Core/View.php
	modified:   composer.json
	modified:   config/routes.php
	modified:   docker-compose.yml
	modified:   docker/entrypoint.sh
	modified:   docker/nginx/nginx.conf
	modified:   docker/supervisor/supervisord.conf
	modified:   public/.htaccess
	modified:   public/index.php
	modified:   resources/views/admin/announcements.twig
	modified:   resources/views/admin/events.twig
	modified:   resources/views/admin/index.twig
	modified:   resources/views/admin/members.twig
	modified:   resources/views/admin/nickname-requests.twig
	modified:   resources/views/admin/notifications.twig
	modified:   resources/views/auth/access.twig
	modified:   resources/views/auth/activation_invalid.twig
	modified:   resources/views/auth/login.twig
	modified:   resources/views/auth/login_admin.twig
	modified:   resources/views/dashboard/index.twig
	modified:   resources/views/dashboard/notifications.twig
	modified:   resources/views/errors/404.twig
	modified:   resources/views/home/index.twig
	modified:   resources/views/layouts/base.twig
	modified:   resources/views/layouts/dashboard.twig
	modified:   resources/views/profile/activate.twig
	modified:   resources/views/profile/edit.twig
	modified:   resources/views/profile/view.twig

Arquivos não monitorados:
  (utilize "git add <arquivo>..." para incluir o que será submetido)
	COMANDOS_INICIO.txt
	COMANDOS_PUSH.md
	CORRECAO_PERMISSOES.md
	RESUMO_ATUAL.md
	SETUP_DIARIO.md
	WEBSOCKET_SETUP.md
	app/Controllers/EventController.php
	app/Controllers/LineController.php
	app/Services/
	public/js/
	resources/views/admin/create_announcement.twig
	resources/views/admin/create_event.twig
	resources/views/admin/edit_announcement.twig
	resources/views/admin/edit_event.twig
	resources/views/admin/event_registrations.twig
	resources/views/admin/lines.twig
	resources/views/dashboard/line_invitations.twig
	resources/views/dashboard/my_line.twig
	start.sh
	storage/websocket_queue.json
	websocket-server.php

nenhuma modificação adicionada à submissão (utilize "git add" e/ou "git commit -a")
dbb7c39 first-version-dev
