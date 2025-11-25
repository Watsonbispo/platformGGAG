#!/bin/bash

# Aguarda o banco de dados estar pronto
echo "Aguardando banco de dados..."
until php -r "try { new PDO('mysql:host=db;dbname=${DB_NAME:-cold_blood_system}', '${DB_USER:-root}', '${DB_PASS:-root}'); exit(0); } catch (Exception \$e) { exit(1); }" 2>/dev/null; do
  echo "Aguardando MySQL..."
  sleep 2
done
echo "Banco de dados pronto!"

# Instala dependências do Composer se necessário
if [ ! -d "vendor" ]; then
    echo "Instalando dependências do Composer..."
    composer install
fi

# Corrige permissões dos diretórios temporários do nginx
mkdir -p /var/lib/nginx/tmp/client_body
mkdir -p /var/lib/nginx/tmp/fastcgi
mkdir -p /var/lib/nginx/tmp/proxy
mkdir -p /var/lib/nginx/tmp/scgi
mkdir -p /var/lib/nginx/tmp/uwsgi
chown -R www-data:www-data /var/lib/nginx/tmp
chmod -R 755 /var/lib/nginx/tmp

# Define permissões apenas para diretórios que precisam ser escritos pelo servidor web
# NÃO altera permissões dos arquivos de código (app/, config/, resources/) para permitir edição
chown -R www-data:www-data /var/www/html/storage
chown -R www-data:www-data /var/www/html/public/uploads
chmod -R 775 /var/www/html/storage
chmod -R 775 /var/www/html/public/uploads

# Garante que a pasta de sessões existe e tem permissões corretas
mkdir -p /var/www/html/storage/sessions
chown -R www-data:www-data /var/www/html/storage/sessions
chmod -R 775 /var/www/html/storage/sessions

# Cria diretório de avatares se não existir
mkdir -p /var/www/html/public/uploads/avatars
chown -R www-data:www-data /var/www/html/public/uploads/avatars
chmod -R 755 /var/www/html/public/uploads/avatars

# Cria diretório temporário do nginx no workspace
mkdir -p /var/www/html/storage/nginx/client_body
chown -R www-data:www-data /var/www/html/storage/nginx
chmod -R 755 /var/www/html/storage/nginx

# Executa migrações do banco de dados
echo "Executando migrações do banco de dados..."
php -r "
require_once '/var/www/html/vendor/autoload.php';
\$dotenv = Dotenv\Dotenv::createImmutable('/var/www/html');
if (file_exists('/var/www/html/.env')) {
    \$dotenv->load();
}
use App\Core\Database;
use App\Core\Config;
Config::load();
Database::connect();
\$db = Database::getConnection();
\$schemaFile = '/var/www/html/database/schema.sql';
if (file_exists(\$schemaFile)) {
    \$sql = file_get_contents(\$schemaFile);
    \$sql = preg_replace('/USE\s+cold_blood_system\s*;/i', '', \$sql);
    \$commands = array_filter(array_map('trim', explode(';', \$sql)), function(\$cmd) {
        return !empty(\$cmd) && !preg_match('/^--/', \$cmd);
    });
    foreach (\$commands as \$command) {
        if (empty(trim(\$command))) continue;
        try {
            \$db->exec(\$command);
        } catch (\PDOException \$e) {
            if (strpos(\$e->getMessage(), 'already exists') === false && strpos(\$e->getMessage(), 'Duplicate') === false) {
                echo 'Erro: ' . \$e->getMessage() . PHP_EOL;
            }
        }
    }
    echo 'Migrações executadas com sucesso!' . PHP_EOL;
} else {
    echo 'Arquivo schema.sql não encontrado!' . PHP_EOL;
}
"

# Inicia supervisor (gerencia Nginx e PHP-FPM)
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf

