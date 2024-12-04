import { ref, watch } from 'vue';
import { BrowserProvider, ethers } from 'ethers';
import {
    useAppKit,
    useAppKitAccount,
    useAppKitProvider,
    useAppKitEvents,
} from '@reown/appkit/vue';
import axios from 'axios';

export const walletAddress = ref(null);
export const walletConnected = ref(false); // True only if login succeeds
export const providerType = ref(null);

export function useWallet() {
    const appKit = useAppKit();
    const account = useAppKitAccount();
    const events = useAppKitEvents();
    const providerRef = ref(null);

    // Check if WalletConnect is already connected on page load
    const initializeWalletConnect = async () => {
        const { walletProvider } = useAppKitProvider('eip155');
        if (walletProvider) {
            // WalletConnect session exists, try to use it
            providerRef.value = walletProvider;
            const provider = new BrowserProvider(walletProvider);
            const signer = await provider.getSigner();
            const network = await provider.getNetwork();
            const chainId = Number(network.chainId);

            if (chainId !== 9070) {
                alert('Please switch to the Nexus Testnet.');
                return;
            }

            walletAddress.value = await signer.getAddress();
            providerType.value = 'WalletConnect';

            // Attempt server-side login
            const loginSuccess = await performServerSideLogin(signer);
            walletConnected.value = loginSuccess;
        }
    };

    // Call initialize on page load
    initializeWalletConnect();

    // Watch for AppKit events
    watch(
        () => events.data.event,
        async (newEvent) => {
            if (newEvent === 'MODAL_CLOSE' && events.data.properties.connected) {
                walletAddress.value = account.value.address;

                const { walletProvider } = useAppKitProvider('eip155');
                if (walletProvider) {
                    providerRef.value = walletProvider;
                    const provider = new BrowserProvider(walletProvider);
                    const signer = await provider.getSigner();

                    const network = await provider.getNetwork();
                    const chainId = Number(network.chainId);

                    if (chainId !== 9070) {
                        alert('Please switch to the Nexus Testnet.');
                        return;
                    }

                    const loginSuccess = await performServerSideLogin(signer);
                    walletConnected.value = loginSuccess;
                    providerType.value = 'WalletConnect';
                }
            } else if (newEvent === 'wallet_disconnected') {
                walletConnected.value = false;
                walletAddress.value = null;
                providerType.value = null;
            }
        },
        { immediate: true }
    );

    const connectWallet = async (type) => {
        try {
            if (type === 'metamask') {
                const ethereum = window.ethereum;
                if (!ethereum || !ethereum.isMetaMask) {
                    alert('MetaMask not detected. Please install MetaMask.');
                    return;
                }

                const ethersProvider = new ethers.BrowserProvider(ethereum);
                await ethersProvider.send('eth_requestAccounts', []);
                const signer = await ethersProvider.getSigner();

                const network = await ethersProvider.getNetwork();
                const chainId = Number(network.chainId);

                if (chainId !== 9070) {
                    alert('Please switch to the Nexus Testnet in MetaMask.');
                    return;
                }

                const loginSuccess = await performServerSideLogin(signer);
                if (loginSuccess) {
                    walletAddress.value = await signer.getAddress();
                    walletConnected.value = true;
                    providerType.value = 'MetaMask';
                }
            } else if (type === 'walletconnect') {
                const { walletProvider } = useAppKitProvider('eip155');
                if (walletProvider) {
                    const provider = new BrowserProvider(walletProvider);
                    const signer = await provider.getSigner();

                    const loginSuccess = await performServerSideLogin(signer);
                    if (!loginSuccess) {
                        console.error('Server-side login failed.');
                    }
                    return;
                } else {
                    // Open WalletConnect modal if not connected
                    await appKit.open();
                    providerType.value = 'WalletConnect';
                }
            }
        } catch (error) {
            console.error('Wallet connection failed:', error);
        }
    };

    const disconnectWallet = () => {
        walletAddress.value = null;
        walletConnected.value = false;
        providerType.value = null;
        appKit.close();
    };

    const performServerSideLogin = async (signer) => {
        try {
            const message = `Login request at ${new Date().toISOString()}`;
            const signature = await signer.signMessage(message);

            await axios.post('/login/wallet', {
                wallet_address: await signer.getAddress(),
                signature,
                message,
            });
            return true;
        } catch (error) {
            console.error('Server-side login failed:', error);
            return false;
        }
    };

    return {
        connectWallet,
        disconnectWallet,
        walletConnected,
        walletAddress,
        providerType,
    };
}
