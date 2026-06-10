@echo off
chcp 65001 > nul
echo ============================================
echo    DEPLOIEMENT GEST'IMMO - GitHub + Vercel
echo ============================================
echo.

cd /d "C:\Users\adryy\Desktop\Gest_immo"

git --version > nul 2>&1
if %errorlevel% neq 0 (
    echo [ERREUR] Git n'est pas dans le PATH.
    pause & exit /b 1
)

if not exist ".git" (
    echo [1/4] Initialisation Git...
    git init
    git branch -M main
) else (
    echo [1/4] Git deja initialise.
)

echo [2/4] Ajout des fichiers...
git add .

echo [3/4] Commit...
git commit -m "Initial commit: site Gest'immo" 2>nul || echo (deja commite)

gh --version > nul 2>&1
if %errorlevel% neq 0 (
    echo.
    echo [ATTENTION] GitHub CLI introuvable.
    echo Installe-le depuis https://cli.github.com puis relance ce script.
    pause & exit /b 1
)

echo [4/4] Creation repo GitHub et push...
gh repo create gest-immo --public --source=. --remote=origin --push

if %errorlevel% equ 0 (
    echo.
    echo === SUCCES ! Code sur GitHub ===
    for /f %%i in ('gh api user --jq .login') do echo Repo : https://github.com/%%i/gest-immo
) else (
    echo Tentative push sur repo existant...
    git push -u origin main
)

echo.
pause
