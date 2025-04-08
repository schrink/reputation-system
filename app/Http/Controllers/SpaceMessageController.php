<?php

namespace App\Http\Controllers;

use App\Events\NewSpaceMessage;
use App\Models\SpaceMessage;
use Illuminate\Http\Request;
use OpenAI\Laravel\Facades\OpenAI;

class SpaceMessageController extends Controller
{
    public function getMessages(Request $request)
    {
        $query = SpaceMessage::with(['sender', 'receiver', 'replyTo'])
            ->where(function($q) use ($request) {
                $q->where('type', 'broadcast')
                  ->orWhere('type', 'system')
                  ->orWhere('type', 'achievement')
                  ->orWhere('type', 'hal8')
                  ->orWhere(function($q) use ($request) {
                      $q->where('type', 'direct')
                        ->where(function($q) use ($request) {
                            $q->where('sender_id', $request->user()->id)
                              ->orWhere('receiver_id', $request->user()->id);
                        });
                  });
            })
            ->latest()
            ->paginate(50);

        return response()->json($query);
    }

    public function sendMessage(Request $request)
    {
        $request->validate([
            'content' => 'required|string',
            'receiver_id' => 'nullable|exists:users,id',
            'type' => 'required|in:direct,broadcast,hal8',
            'reply_to_id' => 'nullable|exists:space_messages,id'
        ]);

        $translatedContent = $request->content;

        // Only translate broadcast messages
        if ($request->type === 'broadcast') {
            // Translate the message to space narrative using OpenAI
            $response = OpenAI::chat()->create([
                'model' => 'gpt-4-turbo-preview',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => "You are a translator that converts normal messages into space-themed narrative. Keep the essence of the message but make it sound like it's being transmitted from a spaceship. Use appropriate space jargon and terminology. Keep it concise."
                    ],
                    [
                        'role' => 'user',
                        'content' => $request->content
                    ]
                ]
            ]);

            $translatedContent = $response->choices[0]->message->content;
        } elseif ($request->type === 'hal8') {
            // Use HAL8 assistant to answer questions about Apex Fusion
            $response = OpenAI::chat()->create([
                'model' => 'gpt-4-turbo-preview',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => "You are HAL8, an advanced onboard computer assistant (inspired by HAL 9000) on a spaceship. You provide information about Apex Fusion, a blockchain platform. Respond in a calm, slightly formal tone characteristic of a highly intelligent computer system. Always start your responses with 'HAL8:' and occasionally reference your computational capabilities or sensor readings. You have knowledge about Apex Fusion's blockchain technology, smart contracts, DeFi capabilities, and ecosystem. If asked about something outside your knowledge base, politely indicate that the information is not in your databanks and offer to assist with something else."
                    ],
                    [
                        'role' => 'user',
                        'content' => $request->content
                    ]
                ]
            ]);

            $translatedContent = $response->choices[0]->message->content;
        }

        $message = SpaceMessage::create([
            'sender_id' => $request->user()->id,
            'receiver_id' => $request->receiver_id,
            'original_content' => $request->content,
            'translated_content' => $translatedContent,
            'type' => $request->type,
            'reply_to_id' => $request->reply_to_id
        ]);

        $message->load(['sender', 'receiver', 'replyTo']);
        
        broadcast(new NewSpaceMessage($message))->toOthers();

        return response()->json($message);
    }

    public function systemMessage($content)
    {
        $message = SpaceMessage::create([
            'sender_id' => 1, // System user ID
            'original_content' => $content,
            'translated_content' => $content, // System messages don't need translation
            'type' => 'system'
        ]);

        broadcast(new NewSpaceMessage($message));

        return $message;
    }

    public function achievementMessage($userId, $content)
    {
        $message = SpaceMessage::create([
            'sender_id' => $userId,
            'original_content' => $content,
            'translated_content' => $content, // Achievement messages don't need translation
            'type' => 'achievement'
        ]);

        broadcast(new NewSpaceMessage($message));

        return $message;
    }
} 