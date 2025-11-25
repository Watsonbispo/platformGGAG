#!/bin/bash
# Execute este script no HOST (fora do Docker)
# Precisa de senha sudo

echo '🔧 Corrigindo permissões de TODA a pasta do projeto...'
echo ''

cd /home/watson/cold_blood_system

# Corrigir dono de tudo
echo '1. Corrigindo dono da pasta...'
sudo chown -R watson:watson /home/watson/cold_blood_system

# Ajustar permissões
echo '2. Ajustando permissões...'
chmod -R 755 /home/watson/cold_blood_system
chmod -R 777 /home/watson/cold_blood_system/storage

# Corrigir .git especificamente
echo '3. Corrigindo .git...'
chmod -R 755 /home/watson/cold_blood_system/.git
rm -f /home/watson/cold_blood_system/.git/index.lock

echo ''
echo '✅ Permissões corrigidas!'
echo ''
echo 'Verificando...'
ls -ld /home/watson/cold_blood_system | head -1
echo ''
echo 'Teste:'
cd /home/watson/cold_blood_system
git status > /dev/null 2>&1 && echo '✅ Git funcionando!' || echo '❌ Git ainda com problemas'
