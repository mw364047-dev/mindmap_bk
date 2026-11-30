<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Mindmap;
use App\Models\Reflection;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SharedMindmapController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = $request->user();

        $sharedMindmaps = Mindmap::query()
            ->with(['topic', 'user.studentProfile.schoolClass'])
            ->where('status', 'final')
            ->where('dibagikan', true)
            ->whereHas('user.studentProfile.schoolClass', fn ($query) => $query->where('guru_id', $teacher->id))
            ->latest('updated_at')
            ->get();

        $sharedReflections = Reflection::query()
            ->with(['mindmap.topic', 'user.studentProfile.schoolClass'])
            ->where('dibagikan', true)
            ->whereHas('mindmap', fn ($query) => $query->where('status', 'final'))
            ->whereHas('user.studentProfile.schoolClass', fn ($query) => $query->where('guru_id', $teacher->id))
            ->latest('updated_at')
            ->get();

        return view('dashboards.guru', compact('sharedMindmaps', 'sharedReflections'));
    }

    public function showMindmap(Mindmap $mindmap): View
    {
        $this->authorize('view', $mindmap);

        $mindmap->loadMissing(['topic', 'user']);

        return view('guru.shared.mindmap', compact('mindmap'));
    }

    public function showReflection(Reflection $reflection): View
    {
        $this->authorize('view', $reflection);

        $reflection->loadMissing('user');

        return view('guru.shared.reflection', compact('reflection'));
    }
}
