# Puts the code on GitHub's main branch live on www.ontopofthebills.com.
#
#   deploy            build, upload and update the live site
#   deploy -DryRun    do the checks and the build, but don't touch the server
#
# The server login (e.g. user@1.2.3.4) is read from .deploy-server, which
# Git ignores so it isn't published with the code.
#
# What it does:
#   1. Checks everything is committed and that what's checked out is exactly
#      GitHub's main (the server pulls main, so the build must match it).
#   2. Builds the Vue files (npm run build) and packs them into one file.
#   3. Uploads that file, then on the server: git pull, composer install,
#      migrate, swap in the new build (readable by the web server), and cache.
#      If anything fails before the swap, the site keeps its current build.

param([switch]$DryRun)

$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

function Stop-Deploy($message) {
    Write-Host ''
    Write-Host "Deploy stopped: $message" -ForegroundColor Red
    exit 1
}

function Write-Step($message) {
    Write-Host ''
    Write-Host "== $message" -ForegroundColor Cyan
}

# ---- Where to deploy to ----
$serverFile = Join-Path $PSScriptRoot '.deploy-server'
if (-not (Test-Path $serverFile)) {
    Stop-Deploy "make a file called .deploy-server in $PSScriptRoot containing the server login, e.g. user@1.2.3.4"
}
$server = (Get-Content $serverFile -Raw).Trim()

# ---- 1. Check the code matches GitHub's main ----
Write-Step 'Checking the code is committed and matches GitHub main'

if (git status --porcelain) {
    Stop-Deploy 'there are uncommitted changes. Commit them (and merge to main) first.'
}

git fetch --quiet origin
if ($LASTEXITCODE -ne 0) { Stop-Deploy 'could not reach GitHub (git fetch failed).' }

$here = git rev-parse HEAD
$main = git rev-parse origin/main
if ($here -ne $main) {
    Stop-Deploy "what's checked out here isn't the same as main on GitHub. Push and merge your work into main first."
}
Write-Host "OK: deploying $(git log -1 --format='%h %s')"

# ---- 2. Build the Vue files ----
Write-Step 'Building the Vue files'
npm run build
if ($LASTEXITCODE -ne 0) { Stop-Deploy 'the build failed.' }

$tar = Join-Path $env:SystemRoot 'System32\tar.exe'
$package = Join-Path $env:TEMP 'ototb-build.tar'
if (Test-Path $package) { Remove-Item $package -Force }
& $tar -cf $package -C public/build .
if ($LASTEXITCODE -ne 0) { Stop-Deploy 'could not pack the build.' }
Write-Host ('OK: packed {0:N0} KB' -f ((Get-Item $package).Length / 1KB))

if ($DryRun) {
    Remove-Item $package -Force
    Write-Host ''
    Write-Host 'Dry run: checks and build passed. Nothing was sent to the server.' -ForegroundColor Green
    exit 0
}

# ---- 3. Upload and update the server ----
Write-Step "Uploading the build to $server"
scp $package "${server}:ototb-build.tar"
if ($LASTEXITCODE -ne 0) { Stop-Deploy 'upload failed (wrong password?). The live site was not changed.' }
Remove-Item $package -Force

Write-Step 'Updating the live site'
$remote = @(
    'set -e'
    'cd ~/ototb'
    'echo Pulling code from GitHub...'
    'git pull --ff-only origin main'
    'composer install --no-dev --optimize-autoloader --no-interaction'
    'php artisan migrate --force'
    'echo Swapping in the new build...'
    'rm -rf public/build.new public/build.old'
    'mkdir public/build.new'
    'tar -xf ~/ototb-build.tar -C public/build.new'
    'chmod -R u=rwX,go=rX public/build.new'
    'if [ -d public/build ]; then mv public/build public/build.old; fi'
    'mv public/build.new public/build'
    'rm -rf public/build.old ~/ototb-build.tar'
    'php artisan config:cache'
    'php artisan route:cache'
    'php artisan view:cache'
    'echo DEPLOYED'
) -join '; '

ssh $server $remote
if ($LASTEXITCODE -ne 0) {
    Stop-Deploy 'something failed on the server (see the messages above). If it failed before "Swapping in the new build", the site still has its previous build.'
}

Write-Host ''
Write-Host 'Done: https://www.ontopofthebills.com is up to date.' -ForegroundColor Green
