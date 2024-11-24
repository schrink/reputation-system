import {ref, watch, toRefs} from 'vue';
import {ethers} from 'ethers';
import {useAppKit, useAppKitProvider, useAppKitAccount} from '@reown/appkit/vue'; // Reown AppKit integration
import axios from 'axios';

// Reactive state for wallet connection
export const walletAddress = ref(null);
export const walletConnected = ref(false);
export const providerType = ref(null);

export function useWallet() {
    const appKit = useAppKit();

    const account = useAppKitAccount();
    console.log(account)
    const address = ref(account.value.address || null);
    const isConnected = ref(account.value.isConnected || false);

    const connectWallet = async (type) => {
        try {
            let provider, signer;

            if (type === 'metamask') {
                // Detect MetaMask provider
                const ethereum = window.ethereum;
                if (!ethereum || !ethereum.isMetaMask) {
                    alert('MetaMask not detected. Please install MetaMask.');
                    return;
                }

                // Request account access
                provider = new ethers.BrowserProvider(ethereum);
                await provider.send('eth_requestAccounts', []);
                signer = await provider.getSigner();

                // Get wallet address and update state
                walletAddress.value = await signer.getAddress();
                walletConnected.value = true;
                providerType.value = 'MetaMask';

                // Validate network
                const network = await provider.getNetwork();
                const chainId = Number(network.chainId);

                if (chainId !== 9070) {
                    alert('Please switch to the Nexus Testnet in MetaMask.');
                    walletConnected.value = false;
                    return;
                }

            } else if (type === 'walletconnect') {
                // Open AppKit modal for WalletConnect
                await appKit.open(); // Show WalletConnect modal

                // Wait for connection
                await new Promise((resolve, reject) => {
                    const unwatch = watch(() => account.value.isConnected, (newVal) => {
                        if (newVal) {
                            unwatch();
                            resolve();
                        }
                    }, {immediate: true});
                    setTimeout(() => {
                        unwatch();
                        reject(new Error('WalletConnect connection timed out.'));
                    }, 60000); // Timeout after 10 seconds
                });

                // Access the walletProvider for your custom network
                const providerData = useAppKitProvider('eip155');
                console.log(providerData);
                console.log(providerData.walletProvider.client);

                if (!providerData) {
                    throw new Error('Wallet provider is not available.');
                }

                const walletProvider = providerData.walletProvider || providerData.provider;

                let ethersProvider;
                try {
                    ethersProvider = new ethers.BrowserProvider(walletProvider);
                } catch (error) {
                    console.error('Error creating ethers provider:', error);
                    return;
                }

                try {
                    signer = await ethersProvider.getSigner();
                } catch (error) {
                    console.error('Error getting signer:', error);
                    return;
                }

                console.log(address) // I don't pick the address here - it shows an object insted
                // Get wallet address and update state
                walletAddress.value = address?.value || null;
                walletConnected.value = true;
                providerType.value = 'WalletConnect';

                const network = await ethersProvider.getNetwork();
                const chainId = Number(network.chainId);
                if (chainId !== 9070) {
                    alert('Please switch to the Nexus Testnet.');
                    walletConnected.value = false;
                    return;
                }
            }


            // Perform server-side login
            if (walletConnected.value && walletAddress.value) {
                console.log('Proceeding to server-side login...');
                try {
                    const message = `Login request at ${new Date().toISOString()}`;
                    const signature = await signer.signMessage(message);

                    await axios.post('/login/wallet', {
                        wallet_address: walletAddress.value,
                        signature,
                        message,
                    });
                } catch (loginError) {
                    console.error('Server-side login failed:', loginError);
                }
            } else {
                console.log('Not proceeding to server-side login. Conditions not met.');
            }
        } catch (error) {
            console.error('Wallet connection failed:', error);
            throw error;
        }
    };

    const disconnectWallet = () => {
        walletAddress.value = null;
        walletConnected.value = false;
        providerType.value = null;
    };

    return {
        connectWallet,
        disconnectWallet,
        walletConnected,
        walletAddress,
        providerType,
    };
}
