<?php

namespace App\Http\Controllers\Manage;

use App\Helpers\Audit;
use App\Http\Controllers\Controller;
use App\Http\Requests\Officers\UpdateOfficerAssignmentsRequest;
use App\Models\LodgeOfficer;
use App\Models\PastMaster;
use App\Models\Person;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class OfficerAssignmentController extends Controller
{
    public function edit(): Response
    {
        $officers = LodgeOfficer::query()
            ->with('person.memberProfile')
            ->orderBy('display_order')
            ->get();

        $members = Person::query()
            ->select('people.*')
            ->join('member_profiles', 'member_profiles.person_id', '=', 'people.id')
            ->with('memberProfile')
            ->orderBy('people.last_name')
            ->orderBy('people.first_name')
            ->get();

        $pastMasters = PastMaster::query()
            ->with('person.memberProfile')
            ->orderByDesc('year')
            ->orderBy('name')
            ->get();

        $memberOptions = $members
            ->map(fn (Person $person) => [
                'id' => $person->id,
                'display_name' => $person->display_name,
                'member_number' => $person->memberProfile?->member_number,
                'is_deceased' => (bool) $person->is_deceased,
            ])
            ->values()
            ->all();

        return Inertia::render('Admin/MemberDirectory/Officers', [
            'officers' => $officers
                ->map(fn (LodgeOfficer $officer) => [
                    'id' => $officer->id,
                    'slot_key' => $officer->slot_key,
                    'title' => $officer->title,
                    'person_id' => $officer->person_id,
                    'photo_url' => $officer->photoUrl(),
                    'person' => $officer->person ? [
                        'id' => $officer->person->id,
                        'display_name' => $officer->person->display_name,
                        'member_number' => $officer->person->memberProfile?->member_number,
                    ] : null,
                ])
                ->values()
                ->all(),
            'memberOptions' => $memberOptions,
            'pastMasters' => $pastMasters
                ->map(fn (PastMaster $pastMaster) => [
                    'id' => $pastMaster->id,
                    'name' => $pastMaster->name,
                    'year' => $pastMaster->year,
                    'deceased' => (bool) $pastMaster->deceased,
                    'person_id' => $pastMaster->person_id,
                    'person' => $pastMaster->person ? [
                        'id' => $pastMaster->person->id,
                        'display_name' => $pastMaster->person->display_name,
                        'member_number' => $pastMaster->person->memberProfile?->member_number,
                        'is_deceased' => (bool) $pastMaster->person->is_deceased,
                    ] : null,
                    'is_deceased' => (bool) ($pastMaster->deceased || $pastMaster->person?->is_deceased),
                ])
                ->values()
                ->all(),
        ]);
    }

    public function update(UpdateOfficerAssignmentsRequest $request): RedirectResponse
    {
        $assignments = collect($request->validated('assignments'))
            ->keyBy('id');

        $officers = LodgeOfficer::query()
            ->with('person.memberProfile')
            ->whereIn('id', $assignments->keys())
            ->orderBy('display_order')
            ->get();

        $before = $this->snapshot($officers);

        $uploaded = [];
        $obsolete = [];
        try {
            DB::transaction(function () use ($officers, $assignments, &$uploaded, &$obsolete) {
                foreach ($officers as $officer) {
                    $assignment = $assignments[$officer->id];
                    $officer->person_id = $assignment['person_id'] ?? null;
                    $photo = $assignment['photo'] ?? null;
                    if ($photo || ! $officer->person_id || $officer->isDirty('person_id') || ($assignment['remove_photo'] ?? false)) {
                        if ($officer->photo_path) {
                            $obsolete[] = $officer->photo_path;
                        }
                        $officer->photo_path = null;
                        if ($photo && $officer->person_id) {
                            $path = $photo->store('officers', 'public');
                            if (! $path) {
                                throw new \RuntimeException('Unable to store officer photo.');
                            }
                            $uploaded[] = $path;
                            $officer->photo_path = $path;
                        }
                    }
                    $officer->save();
                }
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($uploaded);
            throw $exception;
        }
        Storage::disk('public')->delete($obsolete);

        $after = $this->snapshot(
            LodgeOfficer::query()
                ->with('person.memberProfile')
                ->whereIn('id', $assignments->keys())
                ->orderBy('display_order')
                ->get()
        );

        if ($before !== $after) {
            Audit::log(
                $request,
                'lodge_officers.updated',
                changes: [
                    'before' => $before,
                    'after' => $after,
                ],
            );
        }

        return back()->with('success', 'Officer assignments updated.');
    }

    protected function snapshot(iterable $officers): array
    {
        return collect($officers)
            ->map(fn (LodgeOfficer $officer) => [
                'id' => $officer->id,
                'slot_key' => $officer->slot_key,
                'title' => $officer->title,
                'person_id' => $officer->person_id,
                'person_name' => $officer->person?->display_name,
                'photo_path' => $officer->photo_path,
                'member_number' => $officer->person?->memberProfile?->member_number,
            ])
            ->values()
            ->all();
    }
}
