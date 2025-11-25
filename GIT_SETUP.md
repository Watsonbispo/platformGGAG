# 📦 Setup Git - Versionamento

## 1. Corrigir Permissões (PRIMEIRO!)

```bash
sudo chown -R watson:watson /home/watson/cold_blood_system
sudo chown -R watson:watson /home/watson/cold_blood_system/.git
```

## 2. Configurar Git

```bash
cd /home/watson/cold_blood_system
git config --global --add safe.directory /home/watson/cold_blood_system
```

## 3. Primeiro Commit

```bash
# Ver mudanças
git status

# Adicionar tudo
git add .

# Fazer commit
git commit -m "Sistema funcional completo - eventos, avisos, lines, notificações, WebSocket"

# Ver histórico
git log --oneline
```

## 4. Trabalho Diário

```bash
# Ver o que mudou
git status

# Adicionar mudanças
git add .

# Commit
git commit -m "Descrição clara das mudanças"

# Ver histórico
git log --oneline -10
```

## 5. Criar Repositório Remoto (Opcional)

Se quiser salvar no GitHub/GitLab:

```bash
# Criar repositório no GitHub/GitLab primeiro
# Depois conectar:
git remote add origin https://github.com/seu-usuario/cold-blood-system.git
git branch -M main
git push -u origin main
```
