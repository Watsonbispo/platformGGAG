#!/bin/bash
echo 'Corrigindo permissões do Git...'
cd /var/www/html
chown -R www-data:www-data .git
chmod -R 755 .git
chmod 644 .git/index .git/HEAD .git/config 2>/dev/null || true
echo '✅ Permissões corrigidas!'
echo ''
echo 'Agora execute no HOST (fora do Docker):'
echo 'sudo chown -R watson:watson /home/watson/cold_blood_system/.git'
echo 'chmod -R 755 /home/watson/cold_blood_system/.git'
