<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Developer Portal API – New frontend navigation
    |--------------------------------------------------------------------------
    |
    | This config defines learn, network, and ecosystem trees for the new
    | developer portal API. The old frontend is unchanged (uses docs menu).
    | Add new sections and post-groups here without touching the legacy menu.
    |
    | Structure: each key (learn, network, ecosystem) is an array of sections.
    | Section: id, title, type: 'section', children: [ post-groups or posts ].
    | Post-group: id, title, type: 'post-group', slugs: [ doc slugs ], optional: subtitle, color, image.
    | Direct post: id (slug), title, type: 'post' – use for single doc in section.
    |
    */

    'learn' => [
        [
            'id' => 'overview',
            'title' => 'Overview',
            'type' => 'section',
            'children' => [
                [
                    'id' => 'apex-fusion-basics',
                    'title' => 'Apex Fusion Basics',
                    'subtitle' => 'A transparent, tamper-resistant system for sharing records without a central authority.',
                    'type' => 'post-group',
                    'color' => '#F25041',
                    'slugs' => [
                        'what-is-apex-fusion',
                        'why-apex-fusion-uses-a-multi-chain-architecture',
                        'prime-vector-and-nexus-explained-simply',
                        'how-value-moves-inside-apex-fusion',
                        'what-makes-apex-fusion-different-from-traditional-blockchains',
                    ],
                ],
                [
                    'id' => 'blockchain-basics',
                    'title' => 'Blockchain Basics',
                    'subtitle' => 'A transparent, tamper-resistant system for sharing records without a central authority.',
                    'type' => 'post-group',
                    'color' => '#077368',
                    'slugs' => [
                        'what-is-a-blockchain',
                        'a-brief-history-of-blockchain',
                        'different-blockchain-technologies-and-architectures',
                        'execution-vs-settlement',
                        'finality-is-not-confirmation',
                        'why-blockchain-upgrades-are-hard',
                        'why-bridges-are-risky',
                        'why-more-tps-is-not-the-goal',
                    ],
                ],
            ],
        ],
    ],

    'network' => [
        [
            'id' => 'overview',
            'title' => 'Overview',
            'type' => 'section',
            'children' => [
                [
                    'id' => 'prime',
                    'title' => 'Prime',
                    'type' => 'post-group',
                    'color' => '#077368',
                    'slugs' => [
                        'prime-network',
                        'ouroboros-consensus-and-security-model',
                        'protocol-parameters-and-settlement-design',
                        'staking-economics-and-rewards',
                        'prime-in-the-apex-fusion-architecture',
                    ],
                ],
                [
                    'id' => 'nexus',
                    'title' => 'Nexus',
                    'type' => 'post-group',
                    'color' => '#F27B50',
                    'slugs' => [
                        'nexus-network',
                        'execution-model-and-architecture',
                        'developer-experience-use-cases-and-ecosystem-role',
                        'wallet-integration-mainnet',
                        'wallet-integration-testnet',
                        'building-on-nexus',
                        'starting-a-nexus-mainnet-node',
                        'starting-a-nexus-testnet-node',
                    ],
                ],
                [
                    'id' => 'vector',
                    'title' => 'Vector',
                    'type' => 'post-group',
                    'color' => '#F27B50',
                    'slugs' => [
                        'vector-network',
                        'architecture-and-design',
                        'performance-and-validation',
                        'when-to-use-vector',
                        'getting-started-and-utxo-fundamentals',
                        'services-and-infrastructure',
                    ],
                ],
            ],
        ],
    ],

    'ecosystem' => [
        [
            'id' => 'explorers',
            'title' => 'Explorers',
            'type' => 'section',
            'isIndex' => true,
            'children' => [
                [
                    'id' => 'prime-explorer',
                    'title' => 'Prime',
                    'type' => 'post',
                    'slug' => 'prime-explorer',
                ],
                [
                    'id' => 'nexus-explorer',
                    'title' => 'Nexus',
                    'type' => 'post',
                    'slug' => 'nexus-explorer',
                ],
                [
                    'id' => 'vector-explorer',
                    'title' => 'Vector',
                    'type' => 'post',
                    'slug' => 'vector-explorer',
                ],
            ],
        ],
    ],

    /*
    | Optional: explicit order of slugs for the /posts list.
    | If empty, order is: legacy menu order + then any public doc not in menu (new-portal-only).
    */
    'post_order' => [],
];
