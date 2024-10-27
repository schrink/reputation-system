import { ethers } from 'ethers';
import { ref } from 'vue';
import axios from 'axios';

export const walletAddress = ref(null);

export function useWallet() {
  const connectWallet = async () => {
    try {
      let ethereum;

      if (window.ethereum?.providers) {
        ethereum = window.ethereum.providers.find(
          (provider) => provider.isMetaMask
        );
      } else if (window.ethereum?.isMetaMask) {
        ethereum = window.ethereum;
      }

      if (ethereum) {
        const provider = new ethers.BrowserProvider(ethereum);
        await provider.send('eth_requestAccounts', []); // Request account access
        const signer = await provider.getSigner(); // Get signer
        const address = await signer.getAddress(); // Get the connected address

        walletAddress.value = address;

        // Generate message for signing
        const message = 'Login request at ' + new Date().toISOString();
        const signature = await signer.signMessage(message); // Sign message

        // Send address and signature to the server
        const response = await axios.post('/login/wallet', {
          wallet_address: address,
          signature: signature,
          message: message,
        });

        return {
          success: response.data.success,
          isNewUser: response.data.is_new_user,
        };
      } else {
        alert(
          'MetaMask is not installed. Please install MetaMask to use this feature.'
        );
      }
    } catch (error) {
      console.error('Failed to connect wallet:', error);
      throw error;
    }
  };

  return {
    connectWallet,
    walletAddress,
  };
}
