import {createAppKit} from '@reown/appkit/vue';
import {EthersAdapter} from '@reown/appkit-adapter-ethers';
import {defineChain} from '@reown/appkit/networks';

// Define metadata for your DApp
const metadata = {
    name: 'Apex Fusion',
    description: 'ApexFusion RepSys',
    url: 'https://reputation.apexfusion.org',
    icons: ['https://reputation.apexfusion.org/favicon.ico'],
};

// Define the Nexus Testnet network using defineChain
const nexusTestnet = defineChain({
    id: 9070, // Chain ID
    name: 'Nexus Testnet',
    chainNamespace: 'eip155',
    caipNetworkId: 'eip155:9070',
    rpcUrls: {
        default: {
            http: ['https://rpc.nexus.testnet.apexfusion.org/'],
            webSocket: [], // Add WebSocket URLs if available
        },
    },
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
    contracts: {
        // Add any commonly used contract addresses here if applicable
    },
});

// Initialize Reown AppKit with Nexus Testnet included in the networks
const projectId = '8fc1d5803629addfa1302f5091d63b56';

export const appKit = createAppKit({
    adapters: [new EthersAdapter()],
    networks: [nexusTestnet],
    defaultNetwork: nexusTestnet,
    metadata,
    projectId,
    features: {
        email: false,
        socials: [],
        emailShowWallets: false, // default is true
    },
});
