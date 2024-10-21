import CryptoJS from 'crypto-js';

/**
 * Interface for VerifyExtendedResponse
 */
export class VerifyExtendedResponse {
    constructor(index, ssk1, ssk2, verifyResponse) {
        this.index = index;
        this.ssk1 = ssk1;
        this.ssk2 = ssk2;
        this.verifyResponse = verifyResponse || {};
    }
}

/**
 * Interface for CardanoAddress
 */
export class CardanoAddress {
    constructor() {
        this.addressConcat = [];
    }
}

/**
 * Interface for Encrypt
 */
export class Encrypt {
    constructor(ssk1, ssk2, addresses = [], cardanoAddresses = [], verifyResponse = {}, leaves = [], lastTimeScoreUpdated = null) {
        this.ssk1 = ssk1;
        this.ssk2 = ssk2;
        this.addresses = addresses;
        this.cardanoAddresses = cardanoAddresses;
        this.verifyResponse = verifyResponse;
        this.leaves = leaves;
        this.lastTimeScoreUpdated = lastTimeScoreUpdated;
    }
}

/**
 * Interface for EncryptProps
 */
export class EncryptProps {
    constructor(encryptData, payload) {
        this.encryptedData = encryptData;
        this.payload = payload;
    }
}

/**
 * Security Service for handling encryption and decryption.
 */
class Security {
    /**
     * Encrypts data using AES encryption.
     * @param {string} dataSignature - The signature used to encrypt the data.
     * @param {Encrypt} data - The data object that needs to be encrypted.
     * @returns {string | null} - The encrypted data or null if encryption fails.
     */
    encrypt(dataSignature, data) {
        if (data) {
            return CryptoJS.AES.encrypt(
                JSON.stringify(data),
                dataSignature
            ).toString();
        }
        return null;
    }

    /**
     * Decrypts data using AES decryption.
     * @param {string} encryptData - The encrypted data.
     * @param {string} dataSignature - The signature used to decrypt the data.
     * @returns {Encrypt | null} - The decrypted data or null if decryption fails.
     */
    decrypt(encryptData, dataSignature) {
        try {
            const bytes = CryptoJS.AES.decrypt(encryptData, dataSignature);
            const originalText = bytes.toString(CryptoJS.enc.Utf8);
            if (originalText) {
                return JSON.parse(originalText);
            }
        } catch (error) {
            console.error('Decryption failed:', error);
        }
        return null;
    }
}

// Create an instance of the Security class to use in your Vue application.
const securityService = new Security();

export default securityService;
