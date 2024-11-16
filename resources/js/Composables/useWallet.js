// src/composables/useWallet.js
import {ethers} from 'ethers';
import {ref} from 'vue';
import WalletConnectProvider from "@walletconnect/web3-provider"; // Import WalletConnect provider
import axios from 'axios';

export const walletAddress = ref(null);
export const walletConnected = ref(false);

export function useWallet() {
    const providerType = ref(null);

    const connectWallet = async (type = 'metamask') => {
        let signer;

        try {
            if (type === 'metamask') {
                let ethereum;

                // Detect MetaMask provider
                if (window.ethereum?.providers) {
                    ethereum = window.ethereum.providers.find(provider => provider.isMetaMask);
                } else if (window.ethereum?.isMetaMask) {
                    ethereum = window.ethereum;
                }

                if (ethereum) {
                    providerType.value = 'MetaMask';
                    const provider = new ethers.BrowserProvider(ethereum);
                    await provider.send('eth_requestAccounts', []);
                    signer = await provider.getSigner();
                    walletAddress.value = await signer.getAddress();
                    walletConnected.value = true;
                } else {
                    alert('MetaMask not detected. Please install MetaMask.');
                    return;
                }
            } else if (type === 'walletconnect') {
                // Initialize WalletConnect provider
                const wcProvider = new WalletConnectProvider({
                    rpc: {
                        9070: 'https://rpc.nexus.testnet.apexfusion.org/', // Nexus Testnet RPC
                    },
                    chainId: 9070,
                    bridge: 'https://bridge.walletconnect.org', // Ensure this bridge URL is correct
                });
                await wcProvider.enable();
                providerType.value = 'WalletConnect';
                const provider = new ethers.BrowserProvider(wcProvider);
                signer = await provider.getSigner();
                walletAddress.value = await signer.getAddress();
                walletConnected.value = true;

                // Capture WalletConnect session data
                sessionData.value = {
                    walletAddress: walletAddress.value,
                    chainId: wcProvider.chainId,
                    session: wcProvider.connector.session,
                };

                console.log("WalletConnect Session Data:", sessionData.value);
            }

            // Server-side login if connected
            if (walletConnected.value && signer) {
                const message = `Login request at ${new Date().toISOString()}`;
                const signature = await signer.signMessage(message);

                await axios.post('/login/wallet', {
                    wallet_address: walletAddress.value, signature, message,
                });
            }
        } catch (error) {
            console.error('Failed to connect wallet:', error);
            throw error;
        }
    };

    return {
        connectWallet, walletConnected, walletAddress, providerType,
    };
}
