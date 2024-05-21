
# Stakepool Operations


Want to run an Apex Fusion Stakepool?

You're in the right place. This guide exists to help you through the process of running your own stakepool.

> Recommendation
{.is-info}

Stakepool operations requires some technical capability and Linux administration experience. We recommend familiarity with system administration skills before starting a stakepool.

Reach out to our support staff on Discord for some recommendations on how to build your skillset.

> Hardware Requirements
{.is-warning}

Running stakepool requires 1 block producing node & 1-2 relay nodes.

We recommend:
- OS - Linux (Ubuntu, Debian)
- CPU - 2 vCPU (Recommended 4 vCPU)
- RAM - 24 GB 
- HDD - 100 GB

Before we begin, we shall assume that you have instantiated a few Ubuntu servers that have otherwise not been modified.

## Create New User

Create a new user, and make them an admin.

```
$ sudo adduser apex
$ sudo usermod -aG sudo apex
```

Become the user `apex`

```
$ sudo su - apex
$ whoami # Should return `apex`
```

## Swapfile

Check if swap is enabled

```
$ swapon -s
```

We recommend 8GB of swap space for 4-16GB of RAM.

If your server does not have sufficient swap space, create it:

```
$ sudo fallocate -l 8G /swapfile
$ sudo chmod 600 /swapfile
$ sudo mkswap /swapfile
$ sudo swapon /swapfile
```

Now permanent add the swapfile to `/etc/fstab` so it persists between reboots:

```
$ echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
```

Now check that swap is enabled

```
$ sudo swapon --show
```

Now increase the following `sysctl.conf` variables so the swapfile is better utilized:

```
$ echo 'vm.swappiness=10' | sudo tee -a /etc/sysctl.conf
$ echo 'vm.vfs_cache_pressure=50' | sudo tee -a /etc/sysctl.conf
```

## Update/Upgrade the System

```
$ sudo apt-get update -y && sudo apt-get upgrade -y
```

## Install necessary dependencies

The following dependencies are recommended.

```
sudo apt-get install automake build-essential pkg-config libffi-dev libgmp-dev libssl-dev libtinfo-dev libsystemd-dev zlib1g-dev make g++ tmux git jq wget libncursesw5 libtool autoconf curl python3 htop  nload -y
export LD_LIBRARY_PATH="/usr/local/lib:$LD_LIBRARY_PATH"
```

Now install `cabal`. We recommend installing `ghcup`. The easiest way to do so is running:

```
$ curl --proto '=https' --tlsv1.2 -sSf https://get-ghcup.haskell.org | sh
```

Once installed, run:

```
$ source /home/cardano/.ghcup/env
$ ghcup install cabal 3.8.1.0
$ ghcup set cabal 3.8.1.0
$ cabal update
$ cabal --version # should return > 3.8.10
```

Now install GHC

```
$ ghcup install ghc 8.10.7
$ ghcup set ghc 8.10.7
$ ghc --version # should return 8.10.7
```

Install libsodium:

```
$ mkdir -p ~/git && cd ~/git
$ git clone https://github.com/input-output-hk/libsodium
$ cd libsodium
$ git checkout dbb48cc
$ ./autogen.sh
$ ./configure
$ make
$ sudo make install
$ echo "export LD_LIBRARY_PATH=/usr/local/lib" >> ~/.bashrc
$ echo "export PKG_CONFIG_PATH=/usr/local/lib/pkgconfig" >> ~/.bashrc
$ source ~/.bashrc
$ sudo apt install libsodium-dev
```

Install secp256k1

```
$ mkdir -p ~/git && cd ~/git
$ git clone https://github.com/bitcoin-core/secp256k1
$ cd secp256k1
$ git checkout ac83be33
$ ./autogen.sh
$ ./configure --enable-module-schnorrsig --$ enable-experimental
$ make
$ sudo make install
```

Install BLST

```
mkdir -p ~/git && cd ~/git
git clone https://github.com/supranational/blst
cd blst
git checkout v0.3.10
./build.sh
cat > libblst.pc << EOF
prefix=/usr/local
exec_prefix=\${prefix}
libdir=\${exec_prefix}/lib
includedir=\${prefix}/include

Name: libblst
Description: Multilingual BLS12-381 signature library
URL: https://github.com/supranational/blst
Version: 0.3.10
Cflags: -I\${includedir}
Libs: -L\${libdir} -lblst
EOF

sudo cp libblst.pc /usr/local/lib/pkgconfig/
sudo cp bindings/blst_aux.h bindings/blst.h bindings/blst.hpp  /usr/local/include/
sudo cp libblst.a /usr/local/lib
sudo chmod u=rw,go=r /usr/local/{lib/{libblst.a,pkgconfig/libblst.pc},include/{blst.{h,hpp},blst_aux.h}}
```
