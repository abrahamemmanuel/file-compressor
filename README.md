# Compressor
Built with LaravelPHP 9.x and PHP 8.1<br />
Doc: https://laravel.com/docs/9.x/<br />

To start this project with ease, kindly start your docker instance and follow the instructions below :)

## Setup Instructions
```bash
cp .env.example .env

docker-compose up --build -d

docker exec compressor_app composer install

docker exec compressor_app php artisan key:generate

docker exec compressor_app php artisan migrate:fresh --seed
```# media-compressor
# media-compressor
