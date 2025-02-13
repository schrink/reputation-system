<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Wallet Connect - Sign Message</title>
</head>
<body>
    <div class="container" style="padding: 20px;">
        <h1>Connect and Sign Message</h1>
        <button id="connect-btn" class="btn btn-primary">Connect Wallet</button>
        <div id="result" style="margin-top: 20px;"></div>
{{--         <appkit-network-button></appkit-network-button>--}}
        <appkit-account-button />

        <appkit-connect-button />
    </div>

     @vite(['resources/js/wallet-sign.js'])
</body>
</html>
