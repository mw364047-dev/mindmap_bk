<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\FeedbackTemplate;
use App\Models\Material;
use App\Models\Mindmap;
use App\Models\PracticeQuestion;
use App\Models\PracticeTopic;
use App\Models\Reflection;
use App\Models\RevisionLog;
use App\Models\SchoolClass;
use App\Models\User;
use App\Models\TeacherComment;
use App\Policies\ActivityLogPolicy;
use App\Policies\DataMaintenancePolicy;
use App\Policies\FeedbackTemplatePolicy;
use App\Policies\MaterialPolicy;
use App\Policies\MindmapPolicy;
use App\Policies\PracticeQuestionPolicy;
use App\Policies\PracticeTopicPolicy;
use App\Policies\ReflectionPolicy;
use App\Policies\RevisionLogPolicy;
use App\Policies\SchoolClassPolicy;
use App\Policies\UserPolicy;
use App\Policies\TeacherCommentPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        User::class => UserPolicy::class,
        SchoolClass::class => SchoolClassPolicy::class,
        Material::class => MaterialPolicy::class,
        FeedbackTemplate::class => FeedbackTemplatePolicy::class,
        RevisionLog::class => RevisionLogPolicy::class,
        ActivityLog::class => ActivityLogPolicy::class,
        Mindmap::class => MindmapPolicy::class,
        Reflection::class => ReflectionPolicy::class,
        TeacherComment::class => TeacherCommentPolicy::class,
        PracticeTopic::class => PracticeTopicPolicy::class,
        PracticeQuestion::class => PracticeQuestionPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();
        Gate::define('admin-data-maintenance-view', fn (User $user) => app(DataMaintenancePolicy::class)->view($user));
        Gate::define('admin-data-maintenance-clear', fn (User $user) => app(DataMaintenancePolicy::class)->clear($user));
    }
}
