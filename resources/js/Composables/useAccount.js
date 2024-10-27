import { ref } from 'vue';
import axios from 'axios';

export function useAccount() {
  const errorMessage = ref(null);

  const linkAccount = async ({ email, password, walletAddress }) => {
    try {
        console.log('linkAccount', email, password, walletAddress);
      const response = await axios.post('/link-account', {
        email,
        password,
        wallet_address: walletAddress,
      });

      if (response.data.success) {
        return true;
      } else {
        throw new Error(
          'Account linking failed. Please check your credentials.'
        );
      }
    } catch (error) {
      console.error('Failed to link account:', error);
      errorMessage.value = error.message;
      return false;
    }
  };

  const checkAccountExists = async (walletAddress) => {
    try {
      const response = await axios.get(
        `/account-exists?walletAddress=${walletAddress}`
      );
      return response.data.exists;
    } catch (error) {
      console.error('Failed to check account existence:', error);
      return false;
    }
  };

  const createAccount = async ({ walletAddress }) => {
    try {
      const response = await axios.post('/create-account', {
        wallet_address: walletAddress,
      });
      if (response.data.success) {
        return true;
      } else {
        throw new Error('Account creation failed.');
      }
    } catch (error) {
      console.error('Failed to create account:', error);
      return false;
    }
  };

  return {
    errorMessage,
    linkAccount,
    checkAccountExists,
    createAccount,
  };
}
