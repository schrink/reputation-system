import { createAppKit } from '@reown/appkit/vue';
import { EthersAdapter } from '@reown/appkit-adapter-ethers';

// Define metadata for your DApp
const metadata = {
    name: 'Apex Fusion',
    description: 'ApexFusion RepSys',
    url: 'https://reputation.apexfusion.org',
    icons: ['https://reputation.apexfusion.org/favicon.ico'],
};

// Define the Nexus Testnet network
const nexusTestnet = {
    id: 9070, // Chain ID
    name: 'Nexus Testnet',
    rpcUrls: ['https://rpc.nexus.testnet.apexfusion.org/'],
    nativeCurrency: {
        name: 'tAP3X',
        symbol: 'tAP3X',
        decimals: 18,
    },
    blockExplorers: {
        default: {
            name: 'Nexus Explorer',
            url: 'https://explorer.nexus.testnet.apexfusion.org',
        },
    },
};

// Initialize Reown AppKit with Nexus Testnet included in the networks
const projectId = '8fc1d5803629addfa1302f5091d63b56';

export const appKit = createAppKit({
    adapters: [new EthersAdapter()],
    networks: [nexusTestnet], // Add any additional networks here if needed
    metadata,
    projectId,
});
