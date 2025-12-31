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

// Define the Nexus Mainnet network using defineChain
const nexusMainnet = defineChain({
    id: 9069, // Chain ID - Nexus Mainnet
    name: 'Nexus Mainnet',
    chainNamespace: 'eip155',
    caipNetworkId: 'eip155:9069',
    rpcUrls: {
        default: {
            http: ['https://rpc.nexus.mainnet.apexfusion.org/'],
            webSocket: [], // Add WebSocket URLs if available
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
    contracts: {
        // Add any commonly used contract addresses here if applicable
    },
});

// Initialize Reown AppKit with Nexus Mainnet included in the networks
const projectId = '8fc1d5803629addfa1302f5091d63b56';

export const appKit = createAppKit({
    adapters: [new EthersAdapter()],
    networks: [nexusMainnet],
    defaultNetwork: nexusMainnet,
    metadata,
    projectId,
    features: {
        email: false,
        socials: [],
        emailShowWallets: false, // default is true
    },
});
