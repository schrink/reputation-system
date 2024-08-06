<?php

namespace App\Http\Controllers;

use App\Models\BridgeTransaction;
use Illuminate\Http\Request;

class BridgeController extends Controller
{
    public function getTransactionStatus($transactionHash)
    {
        $transaction = BridgeTransaction::where('source_tx_hash', $transactionHash)->firstOrFail();
        return response()->json([
            'status' => $transaction->status,
        ]);
    }

    public function getTransactions()
    {
        // Set the number of items per page.
        $perPage = 10;

        // Use the paginate method.
        $transactions = BridgeTransaction::paginate($perPage);

        // Transform the data to match the expected structure.
        $transformedItems = $transactions->getCollection()->map(function ($transaction) {
            return [
                'id' => $transaction->id,
                'senderAddress' => $transaction->sender_address,
                'receiverAddresses' => $transaction->receiver_addresses,
                'amount' => $transaction->amount,
                'originChain' => $transaction->origin_chain,
                'destinationChain' => $transaction->destination_chain,
                'sourceTxHash' => $transaction->source_tx_hash,
                'destinationTxHash' => $transaction->destination_tx_hash,
                'status' => $transaction->status,
                'createdAt' => $transaction->created_at->format('D M j Y H:i:s \G\M\T\O P (T)'),
                'finishedAt' => $transaction->finished_at ? $transaction->finished_at->format('D M j Y H:i:s \G\M\T\O P (T)') : null,
            ];
        });

        // Format the response as required.
        $response = [
            'BridgeTransactionResponseDto' => [
                'items' => $transformedItems,
                'page' => $transactions->currentPage(),
                'perPage' => $transactions->perPage(),
                'total' => $transactions->total(),
            ]
        ];

        // Return the formatted results.
        return response()->json($response);
    }
}
