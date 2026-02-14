#!/bin/bash
set -e

echo ""
echo "╔══════════════════════════════════════════════════════╗"
echo "║   🚀  AI Resume Builder SaaS — Project Setup        ║"
echo "╚══════════════════════════════════════════════════════╝"
echo ""

PROJECT_DIR="/var/www/html"
cd "$PROJECT_DIR"

# ───────────────────────────────────────────
# Step 1: Install Laravel into temp directory
# ───────────────────────────────────────────
echo "📦 [1/7] Installing Laravel 11..."
composer create-project laravel/laravel /tmp/laravel --prefer-dist --no-interaction --quiet

# Copy Laravel files to project dir (no-clobber: don't overwrite existing custom files)
shopt -s dotglob nullglob
for item in /tmp/laravel/*; do
    basename=$(basename "$item")
    # Skip files/dirs that already exist in our project
    if [ "$basename" = "docker" ] || [ "$basename" = "docker-compose.yml" ] || [ "$basename" = "setup.sh" ]; then
        continue
    fi
    if [ ! -e "$PROJECT_DIR/$basename" ]; then
        cp -r "$item" "$PROJECT_DIR/"
    else
        # For directories, merge contents (don't overwrite existing files)
        if [ -d "$item" ]; then
            cp -rn "$item"/* "$PROJECT_DIR/$basename/" 2>/dev/null || true
        fi
    fi
done
rm -rf /tmp/laravel
echo "   ✅ Laravel installed"

# ───────────────────────────────────────────
# Step 2: Configure .env for Docker
# ───────────────────────────────────────────
echo "🔧 [2/7] Configuring environment..."
cp .env.example .env

# Database
sed -i 's/DB_CONNECTION=sqlite/DB_CONNECTION=mysql/' .env
sed -i 's/# DB_HOST=127.0.0.1/DB_HOST=mysql/' .env
sed -i 's/# DB_PORT=3306/DB_PORT=3306/' .env
sed -i 's/# DB_DATABASE=laravel/DB_DATABASE=resume_saas/' .env
sed -i 's/# DB_USERNAME=root/DB_USERNAME=resume_user/' .env
sed -i 's/# DB_PASSWORD=/DB_PASSWORD=secret/' .env

# Redis
sed -i 's/REDIS_HOST=127.0.0.1/REDIS_HOST=redis/' .env

# Mail (Mailpit)
sed -i 's/MAIL_MAILER=log/MAIL_MAILER=smtp/' .env
sed -i 's/MAIL_HOST=127.0.0.1/MAIL_HOST=mailpit/' .env
sed -i 's/MAIL_PORT=2525/MAIL_PORT=1025/' .env

# Vite (expose to host)
echo "" >> .env
echo "VITE_HOST=0.0.0.0" >> .env

# OpenAI (AI text enhancement)
echo "" >> .env
echo "OPENAI_API_KEY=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" >> .env
echo "OPENAI_MODEL=gpt-4o-mini" >> .env

echo "   ✅ Environment configured"

# ───────────────────────────────────────────
# Step 3: Generate Application Key
# ───────────────────────────────────────────
echo "🔑 [3/7] Generating application key..."
php artisan key:generate --quiet
echo "   ✅ App key generated"

# ───────────────────────────────────────────
# Step 4: Install Laravel Breeze (Vue + Inertia)
# ───────────────────────────────────────────
echo "🔐 [4/7] Installing Laravel Breeze with Vue.js (Inertia)..."
composer require laravel/breeze --dev --no-interaction --quiet
php artisan breeze:install vue --no-interaction --quiet
echo "   ✅ Breeze installed with Vue + Inertia + Tailwind CSS"

# ───────────────────────────────────────────
# Step 4b: Install Browsershot (PDF generation)
# ───────────────────────────────────────────
echo "📄 [4b/8] Installing Browsershot for PDF generation..."
composer require spatie/browsershot --no-interaction --quiet
npm install puppeteer --save --silent 2>&1 | tail -1
echo "   ✅ Browsershot + Puppeteer installed"

# ───────────────────────────────────────────
# Step 5: Overwrite User model & Append resume routes
# ───────────────────────────────────────────
echo "📝 [5/7] Applying custom models, migrations, and routes..."

# Overwrite User model with our version (includes resumes relationship)
if [ -f "$PROJECT_DIR/app/Models/User.php" ]; then
    cp "$PROJECT_DIR/app/Models/User.php.custom" "$PROJECT_DIR/app/Models/User.php" 2>/dev/null || true
fi

# Append resume routes include to web.php
if ! grep -q "resume.php" "$PROJECT_DIR/routes/web.php"; then
    echo "" >> "$PROJECT_DIR/routes/web.php"
    echo "// ─── Resume Routes ───────────────────────────" >> "$PROJECT_DIR/routes/web.php"
    echo "require __DIR__ . '/resume.php';" >> "$PROJECT_DIR/routes/web.php"
fi

echo "   ✅ Custom files applied"

# ───────────────────────────────────────────
# Step 6: Install NPM dependencies
# ───────────────────────────────────────────
echo "📦 [6/7] Installing NPM dependencies..."
npm install --silent 2>&1 | tail -1
echo "   ✅ NPM dependencies installed"

# ───────────────────────────────────────────
# Step 7: Run database migrations
# ───────────────────────────────────────────
echo "🗃️  [7/7] Running database migrations..."
php artisan migrate --force --quiet
echo "   ✅ Migrations complete"

echo ""
echo "╔══════════════════════════════════════════════════════╗"
echo "║   ✅  Setup Complete!                                ║"
echo "╠══════════════════════════════════════════════════════╣"
echo "║                                                      ║"
echo "║   🌐  Laravel:  php artisan serve --host=0.0.0.0     ║"
echo "║   🎨  Vite:     npm run dev -- --host 0.0.0.0        ║"
echo "║   📧  Mailpit:  http://localhost:8025                 ║"
echo "║                                                      ║"
echo "║   App URL:      http://localhost:8000                 ║"
echo "║                                                      ║"
echo "╚══════════════════════════════════════════════════════╝"
echo ""
