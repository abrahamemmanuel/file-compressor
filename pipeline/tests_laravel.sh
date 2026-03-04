#!/bin/sh

echo "Checking for .env file..."

if [ ! -f ".env" ]; then
  echo "Error: .env file not found."
  exit 1
else
  echo ".env file found. Checking for environment variables..."
fi

if [ -z "$(grep '^APP_KEY=' .env)" ]; then
  echo "APP_KEY is not found in .env. Generating application key..."
  php artisan key:generate
  echo "Key generated successfully."
else
  echo "APP_KEY found in .env. No changes needed."
fi

echo "Script complete."