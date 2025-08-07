/**
 * Returns true if the function is executed within a mobile browser that is NOT the MetaMask mobile app browser.
 * Used to detect if the user is on a mobile device that is not using the MetaMask in-app browser.
 */
export const isNonMetamaskMobileBrowser = () => {
    const isBrowser = typeof window !== 'undefined';
    const userAgent = isBrowser ? window.navigator.userAgent : '';
  
    // export const hasEthereum = isBrowser && _.has(window, 'ethereum') // @todo this too right?
    
    const isAndroid = /(Android)/i.test(userAgent);
    const isIphone = /(iPhone|iPod)/i.test(userAgent);
    const isIpad = /(iPad)/i.test(userAgent);
    const isMetamaskMobileBrowser = /(MetaMaskMobile)/i.test(userAgent); // injected by metamask since 
  
    const isMobile = isIphone || isAndroid || isIpad;

    // Function to check if the user is on a mobile browser that is not MetaMask
    return isMobile && !isMetamaskMobileBrowser;
};