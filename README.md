# Shipping Checker

A PHP web application for checking duplicate shipping orders in fulfillment files.

## Features

- 📦 Automatic detection of duplicate orders across multiple XLSX files
- 🏪 Multi-brand support (Horleon, Holvis, etc.)
- 📊 Detailed statistics and reporting
- 💰 Automatic calculation of overpaid amounts
- 🎨 Modern, responsive UI with TailwindCSS

## Requirements

- PHP 8.0 or higher
- PHP Extensions:
  - zip
  - simplexml

## Deployment on Railway

1. Fork or push this repository to GitHub
2. Connect your GitHub account to Railway
3. Create a new project from your GitHub repository
4. Railway will automatically detect the PHP application and deploy it
5. Access your application via the provided Railway URL

## Local Development

1. Ensure you have PHP 8.0+ installed
2. Run a local PHP server:
   ```bash
   php -S localhost:8000
   ```
3. Open `http://localhost:8000` in your browser

## Usage

1. Select your brand (or use auto-detection)
2. Enter the path to your fulfillment directory containing XLSX files
3. Click "Analyser les doublons" to check for duplicates
4. Review the detailed report showing any duplicate orders

## Security Note

This application processes files locally on the server. Ensure proper file permissions and access controls are in place when deploying to production.

## Version

v2.0 - Web Version
