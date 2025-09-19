First start
1. ````
   make run
   ````
2. Setting up the .env in th PATH_PROJECT for db connection and etc.
3. ````
    make install-app
   ````

# how to make artisan commands
 ````
php artisan make:model Example -a
````
````
make acmd cmd="make:model Example -a"
````

# generate data for development
```` 
make acmd cmd="db:seed --class=DataSeeder"
````

# create models
````
make acmd cmd="make:model Manufacturer -a"
make acmd cmd="make:model Motherboard -a"
make acmd cmd="make:model MotherboardOverview -a"
make acmd cmd="make:model MotherboardSupport -a"
