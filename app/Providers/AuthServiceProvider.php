use App\Models\QuestStepCompletion;
use App\Policies\QuestStepCompletionPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Laravel\Passport\Passport;

// ... existing code ...

protected $policies = [
    QuestStepCompletion::class => QuestStepCompletionPolicy::class,
    // ... other policies ...
];

public function boot(): void
{
    $this->registerPolicies();

    Passport::routes();

    //
}