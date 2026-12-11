@echo off
rem Runs deploy.ps1, so "deploy" works from PowerShell or Command Prompt.
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0deploy.ps1" %*
