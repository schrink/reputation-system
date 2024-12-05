import {verifySignature, getAddressFromMessage, getChainIdFromMessage } from '@reown/appkit-siwe';

async function verifySiweMessage(message, signature, projectId) {
    try {
        const address = getAddressFromMessage(message);
        const chainId = getChainIdFromMessage(message);

        const isValid = await verifySignature({
            address,
            message,
            signature,
            chainId,
            projectId,
        });

        return isValid;
    } catch (error) {
        console.error('Error verifying SIWE message:', error);
        return false;
    }
}

// Retrieve arguments from the command line
const [message, signature, projectId] = process.argv.slice(2);

// Execute the verification function
verifySiweMessage(message, signature, projectId).then(isValid => {
    console.log(isValid ? 'Valid' : 'Invalid');
    process.exit(isValid ? 0 : 1);
});
