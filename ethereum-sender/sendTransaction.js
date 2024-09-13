const { ethers } = require('ethers');
const fs = require('fs');

// Load environment variables from a .env file if necessary
require('dotenv').config();

async function sendTransaction() {
  // Use the environment variable for RPC URL
  const rpcUrl = process.env.ETHEREUM_RPC_URL;
  const privateKey = process.env.ETHEREUM_PRIVATE_KEY;

  if (!rpcUrl || !privateKey) {
    console.error('RPC URL or Private Key not set in environment variables.');
    return;
  }

  // Set up the provider and wallet
  const provider = new ethers.JsonRpcProvider(rpcUrl);
  const wallet = new ethers.Wallet(privateKey, provider);

  // Define the transaction details
  const destinationAddress = process.argv[2]; // Pass destination address as a command line argument
  const amountInEther = process.argv[3]; // Pass amount as a command line argument

  // Convert Ether to Wei
  const amountInWei = ethers.parseEther(amountInEther);

  console.log('Preparing transaction to send:');
  console.log(`To: ${destinationAddress}`);
  console.log(`Amount (Ether): ${amountInEther}`);
  console.log(`Amount (Wei): ${amountInWei.toString()}`);

  try {
    // Define transaction
    const tx = {
      to: destinationAddress,
      value: amountInWei,
      gasLimit: 21000, // Gas limit for simple transfers
      gasPrice: ethers.parseUnits('1', 'gwei') // Set gas price (in wei) or use await provider.getGasPrice() for dynamic pricing
    };

    // Send the transaction
    const transactionResponse = await wallet.sendTransaction(tx);
    console.log('Transaction sent:', transactionResponse.hash);

    // Wait for the transaction to be mined
    const receipt = await transactionResponse.wait();
    console.log('Transaction mined:', receipt.transactionHash); // this can be captured by the php process executing this file

  } catch (error) {
    console.error('Failed to send transaction:', error);
  }
}

sendTransaction();
