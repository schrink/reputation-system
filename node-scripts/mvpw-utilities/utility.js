const ethers = require('ethers');
const bigInt = require('big-integer');
const poseidon = require('poseidon-lite');

// Generate two random bigints
function generateTwoRandomBigints() {
    const ssk1 = bigInt.randBetween('1e+77', '1e+78').toString();
    const ssk2 = bigInt.randBetween('1e+77', '1e+78').toString();
    return {ssk1, ssk2};
}

// Generate Poseidon hash for ssk1, ssk2
function generatePskPoseidonHash(ssk1, ssk2) {
    const ssk1BigInt = BigInt(ssk1);
    const ssk2BigInt = BigInt(ssk2);
    const psk = poseidon.poseidon2([ssk1BigInt, ssk2BigInt]);
    return `0x${psk.toString(16).padStart(64, '0')}`;
}

// Generate H0 Poseidon hash for wallet address and ssk2
function generateH0PoseidonHash(walletAddress, psk) {
    const walletBigInt = BigInt(walletAddress); // Ensure walletAddress is in the correct form
    const poseidonWalletHash = poseidon.poseidon1([walletBigInt]);
    const h0Hash = poseidon.poseidon2([poseidonWalletHash, BigInt(psk)]);
    const h0 = Buffer.from(h0Hash.toString(16).padStart(64, '0'), 'hex');
	return `0x${h0.toString('hex')}`;
}

const action = process.argv[2];

switch (action) {
    case 'generateBigints':
        const {ssk1, ssk2} = generateTwoRandomBigints();
        console.log(JSON.stringify({ssk1, ssk2}));
        break;
    case 'generatePsk':
        const [ssk1Arg, ssk2Arg] = process.argv.slice(3);
        console.log(generatePskPoseidonHash(ssk1Arg, ssk2Arg));
        break;
    case 'generateH0':
        const [address, pskArg] = process.argv.slice(3);
        console.log(generateH0PoseidonHash(address, pskArg));
        break;
    default:
        console.log('Invalid action');
}
