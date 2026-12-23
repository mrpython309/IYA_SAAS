<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BranchRequest;
use App\Models\Branch;
use App\Models\ScreenAssignment;
use App\Models\Zone;
use App\Support\ActivityLogger;
use App\Support\SearchTerm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BranchController extends Controller
{
    public function index(Request $request)
    {
        $term = SearchTerm::like($request->string('q'));
        $branches = Branch::query()
            ->with('zone')
            ->withCount(['locations', 'screens'])
            ->when($request->filled('zone_id'), fn ($query) => $query->where('zone_id', $request->integer('zone_id')))
            ->when($term, function ($query) use ($term) {
                $query->where(function ($query) use ($term) {
                    $query->where('branch_code', 'like', $term)
                        ->orWhere('branch_name', 'like', $term)
                        ->orWhere('city', 'like', $term);
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->orderBy('branch_name')
            ->paginate(15)
            ->withQueryString();

        $zones = Zone::query()->orderBy('zone_name')->get();

        return view('admin.branches.index', compact('branches', 'zones'));
    }

    public function create()
    {
        $zones = Zone::query()->active()->orderBy('zone_name')->get();

        return view('admin.branches.form', [
            'branch' => new Branch,
            'zones' => $zones,
        ]);
    }

    public function store(BranchRequest $request)
    {
        $branch = Branch::query()->create($request->validated());
        ActivityLogger::log('branch.created', 'Created branch '.$branch->branch_name.'.', $branch);

        return redirect()->route('branches.show', $branch)->with('success', 'Branch created.');
    }

    public function show(Branch $branch)
    {
        $branch->load([
            'zone',
            'locations' => fn ($query) => $query->withCount('screens')->orderBy('location_name'),
        ]);

        return view('admin.branches.show', compact('branch'));
    }

    public function edit(Branch $branch)
    {
        $zones = Zone::query()->active()->orderBy('zone_name')->get();

        return view('admin.branches.form', compact('branch', 'zones'));
    }

    public function update(BranchRequest $request, Branch $branch)
    {
        $branch->update($request->validated());
        ActivityLogger::log('branch.updated', 'Updated branch '.$branch->branch_name.'.', $branch);

        return redirect()->route('branches.show', $branch)->with('success', 'Branch updated.');
    }

    public function toggle(Branch $branch)
    {
        $branch->update([
            'status' => $branch->isActive() ? Branch::INACTIVE : Branch::ACTIVE,
        ]);
        ActivityLogger::log(
            'branch.updated',
            ($branch->isActive() ? 'Activated' : 'Deactivated').' branch '.$branch->branch_name.'.',
            $branch
        );

        return back()->with('success', 'Branch status updated.');
    }

    public function destroy(Branch $branch)
    {
        DB::transaction(function () use ($branch) {
            // 1. Remove branch-scoped assignments
            ScreenAssignment::where('branch_id', $branch->id)->delete();

            // 2. Remove location-scoped assignments for this branch's locations
            $locationIds = $branch->locations()->pluck('id');
            if ($locationIds->isNotEmpty()) {
                ScreenAssignment::whereIn('location_id', $locationIds)->delete();
            }

            // 3. Remove screens belonging to this branch and their assignments/heartbeats
            foreach ($branch->screens as $screen) {
                $screen->assignments()->delete();
                DB::table('screen_heartbeats')->where('screen_id', $screen->id)->delete();
                DB::table('screen_playback_daily')->where('screen_id', $screen->id)->delete();
                $screen->delete();
            }

            // 4. Remove associated locations
            $branch->locations()->delete();

            // 5. Log activity and delete the branch
            ActivityLogger::log('branch.deleted', 'Deleted branch '.$branch->branch_name.'.');
            $branch->delete();
        });

        return redirect()->route('branches.index')->with('success', 'Branch deleted successfully.');
    }

    public function duplicate(Branch $branch)
    {
        $clone = $branch->replicate(['id', 'created_at', 'updated_at']);
        $clone->branch_name = $branch->branch_name . ' (Copy)';
        $clone->branch_code = $branch->branch_code . '_CPY_' . rand(10, 99);
        $clone->save();
        ActivityLogger::log('branch.duplicated', 'Duplicated branch '.$branch->branch_name.' as '.$clone->branch_name.'.', $clone);

        return redirect()->route('branches.index')->with('success', "Branch cloned as \"{$clone->branch_name}\".");
    }
}
