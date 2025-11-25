#!/bin/bash
echo '═══════════════════════════════════════════════════════════'
echo '  DIAGNÓSTICO DE PERMISSÕES DO GIT'
echo '═══════════════════════════════════════════════════════════'
echo ''
echo '1. Usuário atual:'
whoami
id
echo ''
echo '2. Permissões do .git:'
ls -la /home/watson/cold_blood_system/.git/ 2>&1 | head -5
echo ''
echo '3. Dono do .git:'
stat -c 'Dono: %U:%G | Permissões: %a' /home/watson/cold_blood_system/.git 2>&1
echo ''
echo '4. Teste de escrita:'
touch /home/watson/cold_blood_system/.git/test_write 2>&1
if [ -f /home/watson/cold_blood_system/.git/test_write ]; then
    echo '✅ Consegue escrever'
    rm -f /home/watson/cold_blood_system/.git/test_write
else
    echo '❌ NÃO consegue escrever'
    echo ''
    echo 'SOLUÇÃO: Execute com sudo:'
    echo 'sudo chown -R watson:watson /home/watson/cold_blood_system/.git'
fi
echo ''
echo '5. Lock file:'
if [ -f /home/watson/cold_blood_system/.git/index.lock ]; then
    echo '⚠️  Lock file existe!'
    echo 'Removendo...'
    sudo rm -f /home/watson/cold_blood_system/.git/index.lock 2>&1
    echo 'Removido!'
else
    echo '✅ Sem lock file'
fi
echo ''
echo '═══════════════════════════════════════════════════════════'
