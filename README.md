# Reputation System
### Local development instructions

These instructions are for installing the project locally on a mac. It will set up a blockchain network as well as everything necessary to run the project locally.

Requierments:
- laravel valet
- php installed - v8.3.16
- Docker
- you might want to install node, v22.13.1, but maybe not
- metamask

Once the requierments from above are fulfilled, open the folder where your valet projects are. In our case:
```sh
    cd ~/.config/valet/Sites
```
Next, clone these required repositories:

```sh
git clone https://github.com/Apex-Fusion/afns

git clone https://github.com/Apex-Fusion/rep-score-services

git clone https://github.com/Apex-Fusion/apex-fusion-faucet

git clone https://github.com/Apex-Fusion/verification-service
```
It's important for these three folders to be directly in the root of the `Sites/` folder:
```
| Sites/
|---- afns/
|---- rep-score-services/
|---- apex-fusion-faucet/
|---- verification-service/
```


Next, install composer dependencies in `apex-fusion-faucet/`. 
Please have your laravel nova credentials ready as you will be prompted for them.
```sh
cd apex-fusion-faucet
cp .env.example .env
composer install
```

Before continuing, please open the .env and make sure these lines are commented out like so:
```env
# FOR REP SCORE
# MVPW_API_BASE_URL=
# MVPW_API_KEY=
```

Next, return to the laravel valet `Sites` folder and run the following:
```sh
valet secure afns

valet secure rep-score-services

valet secure apex-fusion-faucet

valet secure verification-service

valet proxy reputation.apexfusion http://localhost:8081 --secure

valet proxy developers.apexfusion http://localhost:8081 --secure

valet proxy socket.apexfusion http://localhost:8080 --secure
```

Next, please enter the following command:
```sh
alias sail="./vendor/bin/sail"
```

If you type `sail` it should print some output.

Next, from the root of `apex-fusion-faucet/`, run the following command:
```sh
sail up -d
```

This will build the images and start the containers.

After this, you will have to import the database and replace the existing public folder of the project. 

The required files, `rep_score_local.gz` and `public.zip`, 

can both be found here:
`https://drive.google.com/drive/folders/1-MMP_ngiFpQQWnsuW2rOFYcxUG6jUt-K?usp=sharing`.

After downloading both files, please take the `rep_score_local.gz` file, extract its contents and use its script to import the necessary data into your database. The details for how to connect to your docker MySQL database can be found in the `.env` file.
You may need to append `.sql` to the extracted file for it to work if importing it into table+.

After this, extract the `public.zip` folder, delete the folder `/storage/app/public` from the `apex-fusion-faucet` directory, and inside `./storage/app/`, place the newly extracted `public` folder.

You should then run these commands:
```sh
sail php artisan keys:generate

sail php cache:clear

sail php artisan storage:link

sail npm run install

sail npm run dev
```

In a new terminal window, please run the command
```sh
sail php artisan reverb:start
```


Next, open metamask and log in with the following private key:
`0xac0974bec39a17e36ba4a6b4d238ff944bacb478cbed5efcae784d7bf4f2ff80`

This is the private key for the address: `0xf39Fd6e51aad88F6F4ce6aB8827279cffFb92266`, which will have 10,000 tAP3X on this local docker blockchain network.

Next, add the following network to your metamask account:
| |   |
| --- | --- |
| Network name | Nexus Testnet |
| RPC URL | http://localhost:9545 |
| Chain ID | 9070 |
| Currency Symbol | tAP3X |

If your docker containers are running, you should see that the address from above has a balance of 10,000 tAP3X.

After this, you may navigate to:
```https://reputation.apexfusion.test``` and use the reputation system

or navigate to 
```https://developers.apexfusion.test``` and view the developer portal.

You will also have access to the admin panel (used to manage the developer portal and reputation system):
```https://developers.apexfusion.test/admin```

You can use the following credentials to log in as an admin:

```
admin@admin.com
password
```



