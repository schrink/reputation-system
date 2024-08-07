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

    public function getTransactions(Request $request)
    {
        // Get filter parameters from the request
        $destinationChain = $request->input('destinationChain');
        $receiverAddress = $request->input('receiverAddress');
        $senderAddress = $request->input('senderAddress');
        $amountFrom = $request->input('amountFrom');
        $amountTo = $request->input('amountTo');
        $originChain = $request->input('originChain');
        $sourceTxHash = $request->input('sourceTxHash');
        $id = $request->input('id');
        $perPage = $request->input('perPage', 10); // Default to 10 if not provided

        // Start a query builder instance
        $query = BridgeTransaction::query();

        // Apply filters if they are provided
        if ($destinationChain) {
            $query->where('destination_chain', $destinationChain);
        }

        if ($receiverAddress) {
            $query->where('receiver_addresses', $receiverAddress);
        }
        
        if ($senderAddress) {
            $query->where('sender_addresses', $senderAddress);
        }

        if ($amountFrom) {
            $query->where('amount','>=', $amountFrom);
        }
        
        if ($amountTo) {
            $query->where('amount','<=', $amountFrom);
        }

        if ($originChain) {
            $query->where('origin_chain', $originChain);
        }

        if ($sourceTxHash) {
            $query->where('source_tx_hash', $sourceTxHash);
        }

        if ($id) {
            $query->where('id', $id);
        }

        // Execute the query with pagination
        $transactions = $query->paginate($perPage);


        // Transform the data to match the expected structure.
        $transformedItems = $transactions->getCollection()->map(function ($transaction) {
            $amount = $transaction->amount;
            if ($transaction->origin_chain == 'nexus') {
                $amount = bcmul($amount, bcpow('10', '18'));
            } elseif ($transaction->origin_chain == 'prime') {
                $amount = bcmul($amount, bcpow('10', '6'));
            }

            return [
                'id' => $transaction->id,
                'senderAddress' => $transaction->sender_address,
                'receiverAddress' => $transaction->receiver_addresses,
                'amount' => $amount,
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
