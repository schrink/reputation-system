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
        $query = SpaceMessage::with(['sender', 'receiver'])
            ->where(function($q) use ($request) {
                $q->where('type', 'broadcast')
                  ->orWhere('type', 'system')
                  ->orWhere('type', 'achievement')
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
            'type' => 'required|in:direct,broadcast'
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
        }

        $message = SpaceMessage::create([
            'sender_id' => $request->user()->id,
            'receiver_id' => $request->receiver_id,
            'original_content' => $request->content,
            'translated_content' => $translatedContent,
            'type' => $request->type
        ]);

        $message->load(['sender', 'receiver']);
        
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