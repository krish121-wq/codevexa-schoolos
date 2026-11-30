# 24/7 Cloud Deployment Guide (Render / Railway)

Everything is pre-configured (`Dockerfile`, `docker/entrypoint.sh`, `render.yaml`, `.dockerignore`).

## Step 1: Push to GitHub
Run these commands in the project folder:
```bash
git init
git add .
git commit -m "Ready for 24/7 cloud demo deployment"
git branch -M main
git remote add origin https://github.com/<YOUR_USERNAME>/<YOUR_REPO>.git
git push -u origin main
```

## Step 2A: Deploy on Render (Free 24/7 Demo Link)
1. Go to https://dashboard.render.com and sign in with GitHub.
2. Click **New +** -> **Blueprint**.
3. Select your GitHub repository — Render will automatically read `render.yaml`.
4. Click **Apply** and wait ~4–5 minutes for the Docker build.
5. Render will give you a permanent HTTPS URL (e.g. `https://codevexa-schoolos-demo.onrender.com`) that stays live even when your laptop is off.

## Step 2B: Deploy on Railway (Alternative)
1. Go to https://railway.app and click **New Project -> Deploy from GitHub repo**.
2. Select your repo — Railway automatically detects `Dockerfile`.
3. Add environment variables: `APP_KEY` (base64 key), `APP_ENV=production`, `APP_DEBUG=false`, `APP_DEMO_MODE=true`, `DB_CONNECTION=sqlite`, `SESSION_DRIVER=file`, `CACHE_STORE=file`.
4. Generate a public domain under **Settings -> Networking**.

