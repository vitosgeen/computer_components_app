run:
	echo "Starting docker dev environment"
	echo "Access the app at http://localhost:8077"
	docker-compose up --build -d

stop:
	docker-compose down

clear-cache:
	docker-compose exec computer_components.app php artisan cache:clear
	docker-compose exec computer_components.app php artisan config:clear
	docker-compose exec computer_components.app php artisan route:clear
	docker-compose exec computer_components.app php artisan view:clear

getlaravel:
	docker-compose exec computer_components.app composer create-project --prefer-dist laravel/laravel . 11.*
	docker-compose exec computer_components.app mkdir -p /var/www/html/storage/logs
	docker-compose exec computer_components.app chmod -R 777 /var/www/html/storage/logs
	docker-compose exec computer_components.app chmod -R 777 /var/www/html/storage/framework

install-app:
	docker-compose exec computer_components.app composer install
	docker-compose exec computer_components.app php artisan migrate

update-app:
	docker-compose exec computer_components.app composer update
	docker-compose exec computer_components.app php artisan migrate

migrate:
	docker-compose exec computer_components.app php artisan migrate

acmd:
	docker-compose exec computer_components.app php artisan $(cmd)

lint:
	docker-compose exec computer_components.app ./vendor/bin/pint

composer-update:
	docker-compose exec computer_components.app composer update

jwt:
	docker-compose exec computer_components.app composer update
	docker-compose exec computer_components.app php artisan vendor:publish --provider="Tymon\JWTAuth\Providers\LaravelServiceProvider"
	docker-compose exec computer_components.app php artisan jwt:secret

migrate_and_seed_users_roles:
	docker-compose exec computer_components.app php artisan migrate --seed
	docker-compose exec computer_components.app php artisan db:seed --class=RolesTableSeeder

install-node-npm:
	docker-compose exec computer_components.app bash -c "curl -sL https://deb.nodesource.com/setup_20.x | bash -"
	docker-compose exec computer_components.app apt-get install -y nodejs
	docker-compose exec computer_components.app npm install

uninstall-node-npm:
	docker-compose exec computer_components.app bash -c "apt-get remove -y nodejs"
	docker-compose exec computer_components.app bash -c "apt-get autoremove -y"
	docker-compose exec computer_components.app bash -c "rm -rf ./node_modules"

install-npm:
	echo "Installing NPM"
	docker-compose exec computer_components.app npm install

npm-run-dev:
	echo "Running NPM dev"
	docker-compose exec computer_components.app npm run dev

build-npm:
	echo "Building NPM"
	docker-compose exec computer_components.app npm run build