import {ref, watch} from 'vue';
import {BrowserProvider, ethers} from 'ethers';
import {
    useAppKit,
    useAppKitAccount,
    useAppKitProvider,
    useAppKitEvents,
} from '@reown/appkit/vue';
import axios from 'axios';

export const walletAddress = ref(null);
export const walletConnected = ref(false);
export const providerType = ref(null);

export function useWallet() {
    const appKit = useAppKit();
    const account = useAppKitAccount();
    const events = useAppKitEvents();
    const providerRef = ref(null);

    // Watch for AppKit events
    watch(
        () => events.data.event,
        async (newEvent) => {
            //console.log('AppKit Event:', newEvent, events.data.properties);

            if (newEvent === 'MODAL_CLOSE' && events.data.properties.connected) {
                //console.log(account.value.address);

                walletAddress.value = account.value.address;

                // Get the provider
                const {walletProvider} = useAppKitProvider('eip155');

                console.log('Provider', walletProvider);
                if (walletProvider) {
                    providerRef.value = walletProvider;

                    const provider = new BrowserProvider(walletProvider);
                    const signer = await provider.getSigner();

                    // Check network
                    const network = await provider.getNetwork();
                    const chainId = Number(network.chainId);
                    if (chainId !== 9069) {
                        alert('Please switch to the Nexus Mainnet.');
                        walletConnected.value = false;
                        return;
                    }

                    // Perform server-side login
                    const loginSuccess = await performServerSideLogin(signer);
                    if (loginSuccess) {
                        walletConnected.value = true;
                        providerType.value = 'WalletConnect';
                    } else {
                        console.error('Server-side login failed.');
                    }
                } else {
                    console.error('Provider is not available after connection.');
                }
            } else if (newEvent === 'wallet_disconnected') {
                // Wallet has been disconnected
                walletConnected.value = false;
                walletAddress.value = null;
                providerType.value = null;
            }
        },
        {immediate: true}
    );

    const connectWallet = async (type) => {
        try {
            if (type === 'metamask') {
                // MetaMask logic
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

                if (chainId !== 9069) {
                    alert('Please switch to the Nexus Mainnet in MetaMask.');
                    walletConnected.value = false;
                    return;
                }

                // Perform server-side login
                const loginSuccess = await performServerSideLogin(signer);
                if (loginSuccess) {
                    walletAddress.value = await signer.getAddress();
                    walletConnected.value = true;
                    providerType.value = 'MetaMask';
                } else {
                    console.error('Server-side login failed.');
                }
            } else if (type === 'walletconnect') {
                console.log('WalletConnect je tip');
                console.log('WalletConnected:', providerType.value);
                if (walletConnected.value) {

                    const {walletProvider} = useAppKitProvider('eip155');
                    if (walletProvider) {
                        const provider = new BrowserProvider(walletProvider);
                        const signer = await provider.getSigner();

                        const loginSuccess = await performServerSideLogin(signer);
                        if (!loginSuccess) {
                            console.error('Server-side login failed.');
                        }
                        return;
                    } else {
                        console.error('WalletProvider not awailable.');
                    }
                } else {
                    // Ako nije povezan, otvori WalletConnect modal
                    if (appKit) {
                        await appKit.open();
                        providerType.value = 'WalletConnect';
                    } else {
                        console.warn('AppKit not initialized');
                    }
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
        if (appKit) {
            appKit.close();
        }
    };

    const performServerSideLogin = async (signer) => {
        try {
            const message = `Login request at ${new Date().toISOString()}`;
            const signature = await signer.signMessage(message);

            await axios.post('/login/wallet', {
                wallet_address: walletAddress.value,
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
