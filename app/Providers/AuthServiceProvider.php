use App\Models\QuestStepCompletion;
use App\Policies\QuestStepCompletionPolicy;

// ... existing code ...

protected $policies = [
    QuestStepCompletion::class => QuestStepCompletionPolicy::class,
    // ... other policies ...
]; 