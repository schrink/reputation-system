<?php

namespace App\Http\Controllers;

use App\Events\NewSpaceMessage;
use App\Models\SpaceMessage;
use App\Models\User;
use Illuminate\Http\Request;
use OpenAI\Laravel\Facades\OpenAI;
use Illuminate\Support\Facades\DB;
use App\Services\CardanoService;

class SpaceMessageController extends Controller
{
    public function getMessages(Request $request)
    {
        $query = SpaceMessage::with(['sender', 'receiver', 'replyTo'])
            ->where(function($q) use ($request) {
                $q->where('type', 'broadcast')
                  ->orWhere('type', 'system')
                  ->orWhere('type', 'achievement')
                  ->orWhere(function($q) use ($request) {
                      // HAL8 messages should only be visible to the user who sent them
                      $q->where('type', 'hal8')
                        ->where(function($q) use ($request) {
                            $q->where('sender_id', $request->user()->id)
                              ->orWhere('receiver_id', $request->user()->id);
                        });
                  })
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

        $translatedContent = $request->input('content');

        \Log::info('Message type: ' . $request->type);

        // Only translate broadcast messages
        if ($request->type === 'broadcast') {
            // Translate the message to space narrative using OpenAI
            try {
                $response = OpenAI::chat()->create([
                    'model' => 'gpt-4-turbo-preview',
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => "You are a translator that converts normal messages into space-themed narrative of Apex Fusion. Keep the essence of the message but make it sound like it's being transmitted from a spaceship near the Apex Fusion star. There is Prime which is Dyson Sphere, and there are Nexus and Vector which are the planets. Stake pools arround are satelites. Use appropriate space jargon and terminology. Keep it concise. Don't deviate too much from the original message."
                        ],
                        [
                            'role' => 'user',
                            'content' => $request->input('content')
                        ]
                    ]
                ]);

                $translatedContent = $response->choices[0]->message->content;
            } catch (\Exception $e) {
                \Log::error('OpenAI translation error: ' . $e->getMessage());
                // Fall back to original content if translation fails
                $translatedContent = $request->input('content');
            }
        } elseif ($request->type === 'hal8') {
            // Use HAL8 assistant to answer questions about Apex Fusion
            try {
                \Log::info('Calling HAL8 with content: ' . $request->input('content'));

                // Try to load project documentation
                $documentation = $this->loadDocumentation();

                \Log::info('Documentation loaded: ' . $documentation);

                $systemPrompt = "You are HAL8, an advanced onboard computer assistant (inspired by HAL 9000) on a spaceship. "
                    . "You provide information about Apex Fusion, a blockchain platform. "
                    . "Respond in a calm, slightly formal tone characteristic of a highly intelligent computer system. Make your responses short and concise. "
                    . "Always start your responses with 'HAL8:' and occasionally reference your computational capabilities or sensor readings. "
                    . "You have knowledge about Apex Fusion's blockchain technology, smart contracts, DeFi capabilities, and ecosystem. "
                    . "If asked about something outside your knowledge base, politely indicate that the information is not in your databanks and offer to assist with something else."
                    . "If asked imaginative questions, make up answers that are fun and interesting and according to the Apex Fusion universe. "
                    . "If asked in different language, always answer in English. "
                    . "Format your responses using markdown for better readability. Use **bold** for emphasis, lists when appropriate, and code blocks for any code or technical information.";

                // Add documentation context if available
                if (!empty($documentation)) {
                    $systemPrompt .= "\n\nHere is information about Apex Fusion that may be helpful:\n\n" . $documentation;
                }

                $response = OpenAI::chat()->create([
                    'model' => 'gpt-4-turbo-preview',
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => $systemPrompt
                        ],
                        [
                            'role' => 'user',
                            'content' => $request->input('content')
                        ]
                    ]
                ]);

                \Log::info('HAL8 response received');
                $translatedContent = $response->choices[0]->message->content;
            } catch (\Exception $e) {
                \Log::error('OpenAI HAL8 error: ' . $e->getMessage());
                // Create a fallback response if OpenAI fails
                $translatedContent = "HAL8: I apologize, but my cognitive circuits are experiencing a temporary malfunction. Please try again in a moment.";
            }
        }

        \Log::info('Creating message with content: ' . $translatedContent);

        // Log the receiver_id just before creating the message
        \Log::info('Attempting to create message.', [
            'type' => $request->type,
            'sender_id' => $request->user()->id,
            'receiver_id' => $request->receiver_id, // Log the value
            'reply_to_id' => $request->reply_to_id,
            'content_length' => strlen($translatedContent),
        ]);

        // For HAL8 messages, set receiver_id to the sender_id to make them private
        $receiverId = $request->receiver_id;
        if ($request->type === 'hal8') {
            $receiverId = $request->user()->id; // Set to the user's own ID to make private
        }

        $message = SpaceMessage::create([
            'sender_id' => $request->user()->id,
            'receiver_id' => $receiverId,
            'original_content' => $request->input('content'),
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

    /**
     * Get a list of users the authenticated user has had direct chats with.
     */
    public function getChatContacts(Request $request)
    {
        $userId = $request->user()->id;

        // Find unique user IDs the current user has chatted with (sent or received)
        $sentTo = SpaceMessage::where('type', 'direct')
            ->where('sender_id', $userId)
            ->whereNotNull('receiver_id') // Ensures receiver_id is not null
            ->distinct()
            ->pluck('receiver_id');

        $receivedFrom = SpaceMessage::where('type', 'direct')
            ->where('receiver_id', $userId)
            ->distinct()
            ->pluck('sender_id');

        // Combine IDs, remove own ID, make unique
        $contactIds = $sentTo->merge($receivedFrom)
            ->filter(function ($id) use ($userId) {
                return $id !== $userId;
            })
            ->unique()
            ->values();

        // Fetch user details for these IDs
        $contacts = User::whereIn('id', $contactIds)
            // ->with('profile:user_id,avatar') // Eager load profile for avatar - Assuming profile relation now exists
            ->select('id', 'name') // Select only needed fields
            ->get()
            ->map(function ($user) {
                // Safely get category info using the correct method name
                $category = null;
                $categoryName = 'Unknown';
                // Check if the method exists before calling it (good practice, though we know it's preferredRole now)
                if (method_exists($user, 'preferredRole')) {
                    $category = $user->preferredRole; // Access the relationship result
                    // Check if the category object itself is not null before accessing its name
                    if ($category) {
                       $categoryName = $category->name ?? 'Unknown'; // Now safely access name or default
                    }
                }

                // Also fetch avatar - requires a profile relationship
                $avatar = null;
                if (method_exists($user, 'profile') && $user->profile) {
                     $avatar = $user->profile->avatar ?? null;
                }

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'avatar' => $avatar,
                    'category' => $categoryName
                ];
            });

        return response()->json($contacts);
    }

    // Helper method to load documentation from files
    private function loadDocumentation() {
        $docsDirectory = resource_path('docs');
        $documentation = '';

        // Create the docs directory if it doesn't exist
        if (!file_exists($docsDirectory)) {
            mkdir($docsDirectory, 0755, true);
            file_put_contents($docsDirectory . '/README.txt', "Place your Apex Fusion documentation files in this directory.\nThey will be used to provide HAL8 with knowledge about the project.");
            return '';
        }

        // Combine all documentation files (up to a reasonable limit)
        $maxBytes = 12000; // Approx. number of bytes we want to include
        $byteCount = 0;

        // Get all files recursively including subdirectories
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($docsDirectory, \RecursiveDirectoryIterator::SKIP_DOTS)
        );
        
        $filesFound = false;
        
        foreach ($iterator as $file) {
            // Skip directories and non-matching file types
            if ($file->isDir() || !preg_match('/\.(txt|md|html)$/', $file->getFilename())) {
                continue;
            }

            $filesFound = true;
            $content = file_get_contents($file->getPathname());
            $byteCount += strlen($content);

            // Get relative path from docs directory
            $relativePath = str_replace($docsDirectory . '/', '', $file->getPathname());

            if ($byteCount > $maxBytes) {
                // Truncate content to stay within limits
                $content = substr($content, 0, strlen($content) - ($byteCount - $maxBytes));
                $documentation .= "From " . $relativePath . ":\n" . $content . "\n\n";
                break;
            }

            $documentation .= "From " . $relativePath . ":\n" . $content . "\n\n";
        }
        
        if (!$filesFound) {
            \Log::info('No documentation files found in ' . $docsDirectory . ' or its subdirectories');
        } else {
            \Log::info('Documentation files loaded successfully');
        }

        return $documentation;
    }

    /**
     * Create a test HAL8 message
     */
    public function testHal8Message(Request $request)
    {
        $message = SpaceMessage::create([
            'sender_id' => $request->user()->id,
            'receiver_id' => $request->user()->id, // Set to user's own ID to make it private
            'original_content' => 'Test HAL8 message',
            'translated_content' => 'HAL8: Greetings! My systems are **operational** and I am ready to assist you. What information about Apex Fusion would you like to know?\n\n* Smart contracts\n* DeFi capabilities\n* Blockchain technology\n* Ecosystem',
            'type' => 'hal8'
        ]);

        $message->load(['sender', 'receiver']);

        broadcast(new NewSpaceMessage($message))->toOthers();

        return response()->json($message);
    }

    /**
     * Get current epoch information from Koios API
     */
    public function getEpochInfo(Request $request)
    {
        $cardanoService = new CardanoService();
        
        try {
           // \Log::info('Fetching epoch info from Koios');
            $tipInfo = $cardanoService->getTipInfo();
            
            if (!$tipInfo) {
                \Log::error('Failed to fetch epoch information from Koios API');
                // Return mock data with a specific status code to indicate it's mock data
                return response()->json([
                    'epoch' => 66,
                    'time' => [
                        'day' => 1,
                        'hour' => 0,
                        'minute' => 0,
                        'second' => 0,
                    ],
                    'is_mock' => true
                ]);
            }
            
            $epoch = $tipInfo['epoch_no'];
            $epochSlot = $tipInfo['epoch_slot'];
            
            // Calculate time components based on epoch_slot (which is seconds since epoch start)
            // Each slot is 1 second
            $secondsIntoEpoch = $epochSlot;
            
            // Calculate days, hours, minutes, seconds
            $secondsPerDay = 24 * 60 * 60;
            $day = (int)floor($secondsIntoEpoch / $secondsPerDay) + 1; // 1-indexed day
            $remainingSeconds = $secondsIntoEpoch % $secondsPerDay;
            
            $hour = (int)floor($remainingSeconds / 3600);
            $minute = (int)floor(($remainingSeconds % 3600) / 60);
            $second = (int)($remainingSeconds % 60);
            
            // \Log::info('Epoch info calculated from epoch_slot: ', [
            //     'epoch' => $epoch,
            //     'epochSlot' => $epochSlot,
            //     'day' => $day,
            //     'hour' => $hour,
            //     'minute' => $minute,
            //     'second' => $second,
            //     'secondsIntoEpoch' => $secondsIntoEpoch
            // ]);
            
            return response()->json([
                'epoch' => (int)$epoch,
                'time' => [
                    'day' => $day,
                    'hour' => $hour,
                    'minute' => $minute,
                    'second' => $second,
                ],
                'is_mock' => false
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Error fetching epoch info: ' . $e->getMessage());
            
            // Return mock data in case of error
            return response()->json([
                'epoch' => 66,
                'time' => [
                    'day' => 1,
                    'hour' => 0,
                    'minute' => 0,
                    'second' => 0,
                ],
                'is_mock' => true
            ]);
        }
    }
}
