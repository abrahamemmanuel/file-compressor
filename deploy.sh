#!/bin/bash
cd /var/www/html/compressor_app
git pull
docker-compose pull
docker-compose up --build -d
#docker rmi $(docker images -f dangling=true -q) || true
docker-compose run --rm -u 1000 php-fpm php artisan optimize:clear
docker-compose run --rm -u 1000 php-fpm php artisan queue:restart