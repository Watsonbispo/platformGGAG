# 🔓 Como Corrigir Permissões da Pasta

## Problema
A pasta do projeto está com permissões incorretas (cadeado), impedindo escrita de arquivos.

## Solução

Execute estes comandos no terminal (fora do Docker):

```bash
# 1. Corrigir dono da pasta (precisa de senha sudo)
sudo chown -R watson:watson /home/watson/cold_blood_system

# 2. Ajustar permissões
chmod -R 755 /home/watson/cold_blood_system
chmod -R 777 /home/watson/cold_blood_system/storage

# 3. Corrigir permissões do Git
sudo chown -R watson:watson /home/watson/cold_blood_system/.git
```

## Verificar se funcionou

```bash
# Testar escrita
touch /home/watson/cold_blood_system/teste.txt
rm /home/watson/cold_blood_system/teste.txt

# Se não der erro, está funcionando!
```

## Alternativa (sem sudo)

Se não tiver acesso sudo, você pode trabalhar apenas dentro do container:

```bash
# Criar/editar arquivos via Docker
docker compose exec app bash
# Dentro do container você tem permissões completas
```
