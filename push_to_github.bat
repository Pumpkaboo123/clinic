@echo off
REM ============================================================
REM  smart_clinic — GitHub push script
REM  Run this once from inside your project folder:
REM    C:\xampp\htdocs\smart_clinic> push_to_github.bat
REM ============================================================

SET /P REPO_URL="Paste your GitHub repo URL (e.g. https://github.com/yourname/smart_clinic.git): "

echo.
echo Initialising git...
git init

echo Adding remote origin...
git remote add origin %REPO_URL%

echo Staging all files...
git add .

echo Committing...
git commit -m "Initial commit: Smart Clinic PHP app"

echo Pushing to GitHub (main branch)...
git branch -M main
git push -u origin main

echo.
echo Done! Check your repo at %REPO_URL%
pause
