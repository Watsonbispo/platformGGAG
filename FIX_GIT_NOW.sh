#!/bin/bash
# Execute este script no HOST (não dentro do Docker)
# chmod +x FIX_GIT_NOW.sh && ./FIX_GIT_NOW.sh

echo '🔧 Corrigindo permissões do Git...'
cd /home/watson/cold_blood_system

# Verificar se tem sudo
if ! sudo -n true 2>/dev/null; then
    echo '⚠️  Precisa de senha sudo'
    echo ''
    echo 'Execute manualmente:'
    echo 'sudo chown -R watson:watson /home/watson/cold_blood_system/.git'
    echo 'chmod -R 755 /home/watson/cold_blood_system/.git'
    echo 'rm -f /home/watson/cold_blood_system/.git/index.lock'
    exit 1
fi

# Corrigir permissões
sudo chown -R watson:watson .git
chmod -R 755 .git
rm -f .git/index.lock

echo '✅ Permissões corrigidas!'
echo ''
echo 'Testando...'
git status > /dev/null 2>&1
if [ $? -eq 0 ]; then
    echo '✅ Git funcionando!'
else
    echo '❌ Ainda há problemas. Verifique:'
    echo '   ls -la .git/'
    echo '   stat .git/index'
fi
