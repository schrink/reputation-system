// resources/js/wallet-sign.js
import {createAppKit} from '@reown/appkit';
import {EthersAdapter} from '@reown/appkit-adapter-ethers';
import {defineChain} from '@reown/appkit/networks';
import {BrowserProvider} from 'ethers';

// Get your project ID (replace with your actual project ID)
const projectId = '78a1600d26452ca37cc2ddbbd420178c';

// Define your metadata
const metadata = {
    name: 'Apex Fusion',
    description: 'ApexFusion RepSys',
    url: 'https://reputation.apexfusion.org',
    icons: ['https://reputation.apexfusion.org/sample-profile.png'],
};

// Define Nexus Mainnet using defineChain
const nexusMainnet = defineChain({
    id: 9069, // Chain ID - Nexus Mainnet
    name: 'Nexus Mainnet',
    chainNamespace: 'eip155',
    caipNetworkId: 'eip155:9069',
    rpcUrls: {
        default: {
            http: ['https://rpc.nexus.mainnet.apexfusion.org/'],
            webSocket: [],
        },
    },
    nativeCurrency: {
        name: 'AP3X',
        symbol: 'AP3X',
        decimals: 18,
    },
    blockExplorers: {
        default: {
            name: 'Nexus Explorer',
            url: 'https://explorer.nexus.mainnet.apexfusion.org',
        },
    },
    contracts: {},
});

// Create the AppKit instance
const modal = createAppKit({
    adapters: [new EthersAdapter()],
    networks: [nexusMainnet],
    defaultNetwork: nexusMainnet,
    metadata,
    projectId,
    features: {
        email: false,
        socials: [],
        emailShowWallets: false,
        swaps: false,
        onramp: false,
        legalCheckbox: false,
    },
});

// Debug log to confirm initialization
console.log('Reown AppKit modal initialized', modal);

// Function to open modal, connect, and then sign a message
async function connectAndSign() {
    console.log('connectAndSign triggered');
    try {
        // Open the wallet connection modal.
        await modal.open();
        console.log('Wallet modal opened and closed');
        //
        // // Retrieve the provider from the adapter.
        // const provider = modal.getWalletProvider();
        //
        //
        // if (!provider) {
        //     console.error('Provider not available');
        //     document.getElementById('result').innerHTML += `<p>Provider not available.</p>`;
        //     return;
        // }
        //
        // // Get the signer from the provider (ethers provider)
        // console.log('provider', provider);
        // const ethersProvider = new BrowserProvider(provider);
        //   const signer = await ethersProvider.getSigner();
        // console.log('signer', signer);
        // const message = "Please sign this message to verify your wallet.";
        // console.log("Signing message:", message);
        // const signature = await signer.signMessage(message);
        // console.log("Signature:", signature);
        // document.getElementById('result').innerHTML += `<p>Signature: ${signature}</p>`;
    } catch (error) {
        console.error("Connection error:", error);
        document.getElementById('result').innerHTML = `<p>Error: ${error.message}</p>`;
    }
}

// Attach the event listener once the DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    const btn = document.getElementById('connect-btn');
    if (btn) {
        btn.addEventListener('click', connectAndSign);
        console.log('Event listener added to connect-btn');
    } else {
        console.error('Button with id "connect-btn" not found');
    }
});
