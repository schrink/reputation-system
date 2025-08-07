<?php

namespace App\Services\AI;

class ApexFusionKnowledgeBase
{
    /**
     * Get detailed information about Apex Fusion concepts
     */
    public function getConceptInfo(string $concept): ?array
    {
        $knowledgeBase = $this->getKnowledgeBase();
        
        foreach ($knowledgeBase as $item) {
            if (stripos($concept, $item['keyword']) !== false) {
                return $item;
            }
        }
        
        return null;
    }

    /**
     * Get all available concepts
     */
    public function getAllConcepts(): array
    {
        return array_map(function($item) {
            return $item['keyword'];
        }, $this->getKnowledgeBase());
    }

    /**
     * Check if a concept exists in knowledge base
     */
    public function hasConceptInfo(string $concept): bool
    {
        return $this->getConceptInfo($concept) !== null;
    }

    /**
     * Generate educational quest structure for a concept
     */
    public function generateEducationalStructure(string $concept): array
    {
        $conceptInfo = $this->getConceptInfo($concept);
        
        if (!$conceptInfo) {
            return $this->getDefaultStructure();
        }

        return [
            'introduction' => $conceptInfo['introduction'],
            'key_points' => $conceptInfo['key_points'],
            'quiz_questions' => $conceptInfo['quiz_questions'],
            'practical_steps' => $conceptInfo['practical_steps'],
            'verification_requirements' => $conceptInfo['verification_requirements']
        ];
    }

    /**
     * Apex Fusion domain knowledge base
     */
    private function getKnowledgeBase(): array
    {
        return [
            [
                'keyword' => 'skyline bridge',
                'name' => 'Apex Fusion Skyline Bridge',
                'category' => 'cross-chain',
                'introduction' => 'The Skyline Bridge is a cross-chain bridge developed by Skyline that connects the Apex Fusion ecosystem on the PRIME Chain with the Cardano blockchain. It allows for the seamless transfer of tokens, specifically enabling users to transfer cAP3X from Cardano to PRIME Chain, where it is converted into native AP3X tokens. This facilitates participation in Apex Fusion\'s DeFi ecosystem, including staking and other activities, by bridging the gap between the two blockchains.',
                'key_points' => [
                    'Cross-Chain Interoperability: The Skyline Bridge is designed to connect different blockchain ecosystems, enabling the transfer of assets and data between them.',
                    'Specific to Apex Fusion and Cardano: The bridge focuses on connecting the Apex Fusion ecosystem, particularly its PRIME Chain, with Cardano.',
                    'Token Conversion: When users move cAP3X (wrapped tokens on Cardano) to PRIME Chain, they are converted into AP3X (native tokens on PRIME Chain).',
                    'Enhanced DeFi Participation: This bridge allows users to participate in Apex Fusion\'s DeFi activities, such as staking and other decentralized finance options, using tokens from Cardano.',
                    'Seamless User Experience: The bridge aims to provide a frictionless way for users to interact with both Cardano and Apex Fusion\'s ecosystems.',
                    'Part of a Broader Ecosystem: The Skyline Bridge is a key component of Apex Fusion\'s infrastructure, which aims to unify different blockchain networks and unlock new possibilities for cross-chain innovation.'
                ],
                'quiz_questions' => [
                    [
                        'question' => 'What is the primary function of the Skyline Bridge?',
                        'answers' => [
                            ['text' => 'To connect Apex Fusion PRIME Chain with Cardano blockchain', 'correct' => true],
                            ['text' => 'To mine cryptocurrency on multiple chains', 'correct' => false],
                            ['text' => 'To store NFTs across different blockchains', 'correct' => false],
                            ['text' => 'To validate transactions on Ethereum', 'correct' => false]
                        ]
                    ],
                    [
                        'question' => 'What happens when cAP3X tokens are transferred from Cardano to PRIME Chain?',
                        'answers' => [
                            ['text' => 'They are converted into native AP3X tokens', 'correct' => true],
                            ['text' => 'They are burned and destroyed', 'correct' => false],
                            ['text' => 'They remain as cAP3X tokens', 'correct' => false],
                            ['text' => 'They are converted to Bitcoin', 'correct' => false]
                        ]
                    ],
                    [
                        'question' => 'What DeFi activities can users participate in after bridging tokens?',
                        'answers' => [
                            ['text' => 'Staking and other decentralized finance options', 'correct' => true],
                            ['text' => 'Only token swapping', 'correct' => false],
                            ['text' => 'Only NFT trading', 'correct' => false],
                            ['text' => 'Only cryptocurrency mining', 'correct' => false]
                        ]
                    ]
                ],
                'practical_steps' => [
                    [
                        'name' => 'Connect Cardano Wallet',
                        'description' => 'Connect your Cardano wallet to access your cAP3X tokens',
                        'verification_type' => 'script',
                        'verification_script' => 'WalletVerification',
                        'required_fields' => []
                    ],
                    [
                        'name' => 'Verify cAP3X Balance',
                        'description' => 'Verify that you have cAP3X tokens in your Cardano wallet',
                        'verification_type' => 'script',
                        'verification_script' => 'PrimeBalanceCheck',
                        'required_fields' => []
                    ],
                    [
                        'name' => 'Use Skyline Bridge',
                        'description' => 'Use the Skyline Bridge to transfer cAP3X from Cardano to PRIME Chain',
                        'verification_type' => 'script',
                        'verification_script' => 'TxNumNexusVerification',
                        'required_fields' => []
                    ]
                ],
                'verification_requirements' => [
                    'cardano_wallet_connected' => 'User must have connected Cardano wallet',
                    'capx_balance_verified' => 'User must show cAP3X balance in Cardano wallet',
                    'bridge_transaction_completed' => 'User must complete a bridge transaction'
                ]
            ],
            [
                'keyword' => 'nexus',
                'name' => 'Nexus EVM Chain',
                'category' => 'blockchain',
                'introduction' => 'Nexus is the EVM-compatible blockchain within the Apex Fusion ecosystem. It provides Ethereum-style smart contract functionality while being part of the broader Apex Fusion infrastructure.',
                'key_points' => [
                    'EVM Compatibility: Nexus is fully compatible with Ethereum Virtual Machine',
                    'Smart Contracts: Supports Solidity-based smart contract development',
                    'Part of Apex Fusion: Integrated with the broader Apex Fusion ecosystem',
                    'Developer Friendly: Familiar tools and development environment for Ethereum developers'
                ],
                'quiz_questions' => [
                    [
                        'question' => 'What type of compatibility does Nexus provide?',
                        'answers' => [
                            ['text' => 'EVM (Ethereum Virtual Machine) compatibility', 'correct' => true],
                            ['text' => 'Bitcoin compatibility', 'correct' => false],
                            ['text' => 'Cardano compatibility', 'correct' => false],
                            ['text' => 'Polkadot compatibility', 'correct' => false]
                        ]
                    ]
                ],
                'practical_steps' => [
                    [
                        'name' => 'Connect EVM Wallet',
                        'description' => 'Connect your EVM-compatible wallet (MetaMask, etc.) to Nexus',
                        'verification_type' => 'script',
                        'verification_script' => 'WalletVerification',
                        'required_fields' => []
                    ]
                ],
                'verification_requirements' => [
                    'evm_wallet_connected' => 'User must have connected EVM wallet to Nexus'
                ]
            ],
            [
                'keyword' => 'prime',
                'name' => 'PRIME Chain',
                'category' => 'blockchain',
                'introduction' => 'PRIME Chain is the main blockchain of the Apex Fusion ecosystem, designed for high-performance transactions and native token operations.',
                'key_points' => [
                    'Native AP3X Token: PRIME Chain hosts the native AP3X token',
                    'High Performance: Optimized for fast and efficient transactions',
                    'DeFi Hub: Central hub for Apex Fusion DeFi activities',
                    'Cross-Chain Compatible: Works with other chains through bridges'
                ],
                'quiz_questions' => [
                    [
                        'question' => 'What is the native token of PRIME Chain?',
                        'answers' => [
                            ['text' => 'AP3X', 'correct' => true],
                            ['text' => 'cAP3X', 'correct' => false],
                            ['text' => 'ETH', 'correct' => false],
                            ['text' => 'ADA', 'correct' => false]
                        ]
                    ]
                ],
                'practical_steps' => [
                    [
                        'name' => 'Connect PRIME Wallet',
                        'description' => 'Connect your wallet to PRIME Chain',
                        'verification_type' => 'script',
                        'verification_script' => 'WalletVerification',
                        'required_fields' => []
                    ]
                ],
                'verification_requirements' => [
                    'prime_wallet_connected' => 'User must have connected wallet to PRIME Chain'
                ]
            ],
            [
                'keyword' => 'vector',
                'name' => 'Vector Chain',
                'category' => 'blockchain',
                'introduction' => 'Vector Chain is part of the Apex Fusion ecosystem, designed for specific use cases and interoperability.',
                'key_points' => [
                    'Specialized Chain: Designed for specific blockchain use cases',
                    'Ecosystem Integration: Part of the broader Apex Fusion infrastructure',
                    'Interoperable: Works with other chains in the ecosystem'
                ],
                'quiz_questions' => [
                    [
                        'question' => 'What is Vector Chain primarily designed for?',
                        'answers' => [
                            ['text' => 'Specific blockchain use cases within Apex Fusion', 'correct' => true],
                            ['text' => 'General purpose smart contracts', 'correct' => false],
                            ['text' => 'NFT minting only', 'correct' => false],
                            ['text' => 'Cross-chain bridging only', 'correct' => false]
                        ]
                    ]
                ],
                'practical_steps' => [
                    [
                        'name' => 'Connect Vector Wallet',
                        'description' => 'Connect your wallet to Vector Chain',
                        'verification_type' => 'script',
                        'verification_script' => 'WalletVerification',
                        'required_fields' => []
                    ]
                ],
                'verification_requirements' => [
                    'vector_wallet_connected' => 'User must have connected wallet to Vector Chain'
                ]
            ]
        ];
    }

    /**
     * Default structure for concepts not in knowledge base
     */
    private function getDefaultStructure(): array
    {
        return [
            'introduction' => 'Learn about this important concept in the Apex Fusion ecosystem.',
            'key_points' => [
                'This is a key component of Apex Fusion',
                'Understanding this concept will help you navigate the ecosystem',
                'Practical application is important for mastery'
            ],
            'quiz_questions' => [
                [
                    'question' => 'What is the main purpose of this concept?',
                    'answers' => [
                        ['text' => 'To enhance the Apex Fusion ecosystem', 'correct' => true],
                        ['text' => 'To complicate the system', 'correct' => false],
                        ['text' => 'To replace other blockchains', 'correct' => false],
                        ['text' => 'To mine cryptocurrency', 'correct' => false]
                    ]
                ]
            ],
            'practical_steps' => [
                [
                    'name' => 'Learn the Basics',
                    'description' => 'Study the fundamental concepts',
                    'verification_type' => 'quiz',
                    'verification_script' => '',
                    'required_fields' => []
                ]
            ],
            'verification_requirements' => [
                'basic_understanding' => 'User must demonstrate basic understanding'
            ]
        ];
    }
} 