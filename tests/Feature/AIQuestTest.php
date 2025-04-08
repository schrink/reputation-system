<?php

namespace Tests\Feature;

use App\Models\Quest;
use App\Models\QuestStep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AIQuestTest extends TestCase
{
    use RefreshDatabase;
    
    /**
     * Test the quest testing functionality.
     */
    public function test_can_test_a_quest_without_affecting_database()
    {
        // Create a user with the manage-quests ability
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['manage-quests']);
        
        // Get the initial quest count
        $initialQuestCount = Quest::count();
        
        // Send a request to test a quest
        $response = $this->postJson('/api/ai/test-quest', [
            'quest_data' => [
                'name' => 'Test Quest',
                'description' => 'A quest created for testing purposes',
                'score' => 100,
                'quest_type_id' => 1,
                'badge_name' => 'Test Badge',
                'badge_description' => 'For testing only',
                'steps' => [
                    [
                        'name' => 'Test Step',
                        'description' => 'A step for testing',
                        'validation_type' => 'manual',
                        'script_params' => []
                    ]
                ]
            ]
        ]);
        
        // Assert the response is successful
        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        
        // Verify the response contains test results
        $response->assertJsonStructure([
            'success',
            'message',
            'test_results' => [
                'quest_id',
                'quest_name',
                'steps_results'
            ]
        ]);
        
        // Verify that no quests were added to the database
        $this->assertEquals($initialQuestCount, Quest::count(),
            'Testing a quest should not create permanent database records');
    }
    
    /**
     * Test the ability to test a single quest step.
     */
    public function test_can_test_a_single_step_without_affecting_database()
    {
        // Create a user with the manage-quests ability
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['manage-quests']);
        
        // Get the initial step count
        $initialStepCount = QuestStep::count();
        
        // Send a request to test a step
        $response = $this->postJson('/api/ai/test-quest', [
            'step_data' => [
                'name' => 'Display Text Step',
                'description' => 'A step with display text',
                'validation_type' => 'script',
                'script_path' => 'display_text',
                'script_params' => [
                    [
                        'layout' => 'display_text',
                        'attributes' => [
                            'description' => 'This is a test description',
                            'info' => 'Additional info for testing'
                        ]
                    ]
                ]
            ]
        ]);
        
        // Assert the response is successful
        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        
        // Verify the response contains test results for the step
        $response->assertJsonStructure([
            'success',
            'message',
            'test_results' => [
                'success',
                'status',
                'script_path',
                'validation_type',
                'inputs_used',
                'handler_used',
                'response'
            ]
        ]);
        
        // Verify that no steps were added to the database
        $this->assertEquals($initialStepCount, QuestStep::count(),
            'Testing a step should not create permanent database records');
    }
    
    /**
     * Test with custom test inputs.
     */
    public function test_can_provide_custom_test_inputs()
    {
        // Create a user with the manage-quests ability
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['manage-quests']);
        
        // Send a request to test a step with custom inputs
        $response = $this->postJson('/api/ai/test-quest', [
            'step_data' => [
                'name' => 'Input Fields Step',
                'description' => 'A step with input fields',
                'validation_type' => 'script',
                'script_path' => 'wallet_verification',
                'script_params' => [
                    [
                        'layout' => 'input_fields',
                        'attributes' => [
                            'description' => 'Enter wallet details',
                            'screens' => [
                                [
                                    'layout' => 'screen',
                                    'attributes' => [
                                        'description' => 'Enter details',
                                        'fields' => [
                                            [
                                                'layout' => 'field',
                                                'attributes' => [
                                                    'key' => 'wallet_address',
                                                    'label' => 'Wallet Address',
                                                    'type' => 'text'
                                                ]
                                            ]
                                        ]
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ],
            'test_inputs' => [
                'wallet_address' => '0x1234567890abcdef1234567890abcdef12345678'
            ]
        ]);
        
        // Assert the response is successful
        $response->assertStatus(200);
        
        // Verify the inputs were used in the test
        $response->assertJson([
            'test_results' => [
                'inputs_used' => [
                    'wallet_address' => '0x1234567890abcdef1234567890abcdef12345678'
                ]
            ]
        ]);
    }
} 