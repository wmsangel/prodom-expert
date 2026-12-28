#!/usr/bin/env bash
# Полный деплой prodom-expert.com: сборка → Cloudflare Pages → IndexNow.
# Запуск: npm run deploy
set -euo pipefail
cd "$(dirname "$0")"
bash build.sh
npx wrangler pages deploy dist --project-name=prodom-expert --branch=main --commit-dirty=true
# Пинг поисковиков не должен ронять удавшийся деплой: при сбое адреса уйдут в следующий раз.
python3 -I indexnow-changed.py || echo "⚠ IndexNow: подача не прошла, повторится при следующем деплое"
