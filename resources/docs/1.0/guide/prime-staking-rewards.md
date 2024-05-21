
# Prime Staking - Rewards
Introduction
------------

Prime Network, a fork of the Cardano network, has introduced several tuned parameters to optimize financial incentives for both delegators and stake pool operators. This guide explains the financial incentive structure with the relevant equations, focusing on the unique parameters of the Prime Network.

Key Parameters
--------------

-   Saturation Point is dynamic and equal to: outstanding supply of APEX tokens / k
-   k-Parameter (Optimal Number of Pools): 1,000
-   Total Supply of APEX Tokens: 3 billion
-   rho parameter: 0.0038

Delegators
----------

Delegators contribute their APEX tokens to a stake pool to earn rewards. The financial incentives for delegators depend on several factors:

### Reward Calculation for Delegators

The rewards for delegators can be calculated using the following formula:

𝑅𝑑=(𝑆𝑑𝑆𝑝)×𝑅𝑝 

Where:

-   𝑅𝑑 is the reward for the delegator.
-   𝑆𝑑 is the amount staked by the delegator.
-   𝑆𝑝 is the total stake in the pool.
-   𝑅𝑝 is the total reward allocated to the pool.

### Factors Influencing Delegator Rewards

1.  Amount Staked: The more APEX tokens a delegator stakes, the higher their share of the rewards.
2.  Pool Saturation: If a pool exceeds the saturation point (3 million APEX tokens), the rewards per token decrease. Delegators should aim to stake in pools that are close to but not exceeding the saturation point.
3.  Pool Performance: Pools with higher performance metrics (e.g., uptime, block production) will receive higher rewards, indirectly benefiting the delegators.

Stake Pool Operators
--------------------

Stake pool operators (SPOs) are responsible for maintaining the nodes and ensuring the network's security and efficiency. They are rewarded based on their performance and the total stake in their pool.

### Reward Calculation for Stake Pool Operators

The rewards for SPOs can be calculated using the following formula:

𝑅𝑠𝑝𝑜=(𝑅𝑝-(𝑆𝑑𝑆𝑝×𝑅𝑝))+𝐹Rspo​=(Rp​-(Sp​Sd​​×Rp​))+F

Where:

-   𝑅𝑠𝑝𝑜Rspo​ is the reward for the stake pool operator.
-   𝑅𝑝Rp​ is the total reward allocated to the pool.
-   𝑆𝑑Sd​ is the amount staked by delegators.
-   𝑆𝑝Sp​ is the total stake in the pool.
-   𝐹F is the fixed fee set by the stake pool operator.

### Factors Influencing SPO Rewards

1.  Percentage Fee (f): The percentage fee of all pool rewards set by the SPO directly impacts their earnings. However, setting a fee that is too high may deter delegators.
2.  Pool Performance: Higher performance results in more rewards for the pool, benefiting both the SPO and the delegators.
3.  Pool Saturation: Managing the pool's stake to remain close to the saturation point ensures optimal rewards.

Pledging and Rewards
--------------------

Pledging is a crucial mechanism that encourages the growth of a healthy ecosystem within the Prime Network. When registering a stake pool, operators can choose to pledge some or all of their APEX tokens to the pool to make it more attractive to delegators. A higher pledge generally results in higher rewards, as defined by the 𝑎0 protocol parameter.

### Reward Distribution Formula

The reward distribution formula used in Prime Network, adapted from Cardano's model, is as follows:

𝑓(𝑠,𝜎):=𝑅1+𝑎0⋅(𝜎′+𝑠′⋅𝑎0⋅𝜎′-𝑠′𝑧0-𝜎′𝑧0𝑧0)f(s,σ):=1+a0​R​⋅(σ′+s′⋅a0​⋅z0​σ′-s′z0​z0​-σ′​​)

Where:

-   𝑅 is the total available rewards for the epoch.
-   𝑎0 is the pledge influence factor.
-   𝑧0 is the relative pool saturation size.
-   𝜎 is the stake delegated to the pool (including both pledged and delegated stake).
-   𝜎′=min⁡(𝜎,𝑧0) is the delegated stake capped at the saturation point.
-   𝑠 is the stake pledged by the pool operators.
-   𝑠′=min⁡(𝑠,𝑧0) is the pledged stake capped at the saturation point.

### Key Considerations

1.  Saturation Point: Rewards increase with 𝜎, but stop increasing once 𝜎 reaches 𝑧0 (saturation point).
2.  Pledge Influence: If 𝑎0 is zero, rewards are simply proportional to the pool's stake up to the saturation point. For larger 𝑎0 values, the pledge 𝑠s becomes more important.

Reward Adjustment for Pool Performance
--------------------------------------

The rewards calculated using the above formula are adjusted based on the pool's performance:

𝑅𝑎𝑑𝑗𝑢𝑠𝑡𝑒𝑑=𝑓(𝑠,𝜎)⋅𝛽𝜎𝑎

Where:

-   𝛽 is the fraction of blocks produced by the pool during the epoch.
-   𝜎𝑎 is the stake delegated to the pool relative to the active stake.

Conclusion
----------

Staking on the Prime Network involves strategic delegation and effective pool management to maximize rewards. By understanding the financial incentives and the impact of the tuned parameters, both delegators and stake pool operators can optimize their participation in the network.